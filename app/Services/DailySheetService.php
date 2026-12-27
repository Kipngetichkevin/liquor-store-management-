<?php

namespace App\Services;

use App\Models\CreditTransaction;
use App\Models\DailySheet;
use App\Models\DailySheetItem;
use App\Models\Product;
use App\Models\Sale;
use App\Models\SaleItem;
use App\Models\StockMovement;
use Carbon\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class DailySheetService
{
    /** True while the till or this service changes stock, so it is not recorded twice. */
    private static bool $quiet = false;

    /** Changes stock without recording it as an outside change. */
    public static function quietly(callable $work): mixed
    {
        $before = self::$quiet;
        self::$quiet = true;
        try {
            return $work();
        } finally {
            self::$quiet = $before;
        }
    }

    /**
     * The day that sales belong to now. It is the open sheet, even after midnight, until someone
     * completes it. If none is open, today's sheet is opened.
     */
    public function current(int $userId): ?DailySheet
    {
        $sheet = DailySheet::where('status', DailySheet::STATUS_OPEN)->orderBy('sheet_date')->first();

        try {
            $sheet ??= $this->open(now()->startOfDay(), $userId);
        } catch (ValidationException) {
            return null; // today was completed and the next day already exists
        }

        $this->addNewProducts($sheet);

        return $sheet;
    }

    /** Brings the till's sales for this day into the sheet. Safe to run any number of times. */
    public function syncTill(DailySheet $sheet): DailySheet
    {
        if (! $sheet->isOpen()) {
            return $sheet;
        }

        $this->addNewProducts($sheet);

        // What was really paid: the customer discount is taken off each item.
        $till = SaleItem::join('sales', 'sales.id', '=', 'sale_items.sale_id')
            ->where('sales.daily_sheet_id', $sheet->id)
            ->where('sales.status', 'completed')
            ->groupBy('sale_items.product_id')
            ->selectRaw('sale_items.product_id, SUM(sale_items.quantity) as qty, SUM(CASE WHEN sales.total_amount + sales.discount_amount > 0
                THEN 1.0 * sale_items.total_price * sales.total_amount / (sales.total_amount + sales.discount_amount) ELSE 0 END) as amount')
            ->get()->keyBy('product_id');

        DB::transaction(function () use ($sheet, $till) {
            foreach ($sheet->items()->get() as $item) {
                $qty = (int) ($till[$item->product_id]->qty ?? 0);
                $amount = round((float) ($till[$item->product_id]->amount ?? 0), 2);
                if ($qty === (int) $item->pos_qty && $amount === (float) $item->pos_amount) {
                    continue;
                }
                $item->sold_qty += $qty - (int) $item->pos_qty;
                $item->pos_qty = $qty;
                $item->pos_amount = $amount;
                $this->calculateItem($item);
                $item->save();
            }

            $sheet->card_sales = Sale::where('daily_sheet_id', $sheet->id)->where('status', 'completed')
                ->where('payment_method', 'card')->sum('total_amount');
            $this->recalculate($sheet->load('items'));
        });

        return $sheet;
    }

    /** Stock was changed on another page (an order received, a correction): show it on the open sheet. */
    public static function stockChanged(Product $product, int $change): void
    {
        if (self::$quiet || $change === 0) {
            return;
        }

        $item = DailySheetItem::where('product_id', $product->id)
            ->whereHas('sheet', fn ($q) => $q->where('status', DailySheet::STATUS_OPEN))->first();
        if ($item) {
            $item->other_qty += $change;
            (new self)->calculateItem($item);
            $item->save();
        }
    }

    /** Products added after the day was opened. */
    private function addNewProducts(DailySheet $sheet): void
    {
        Product::active()->whereNotIn('id', $sheet->items()->select('product_id'))->get()
            ->each(fn (Product $product) => $this->addRow($sheet, $product, (int) $product->stock_quantity));
    }

    private function addRow(DailySheet $sheet, Product $product, int $opening): void
    {
        $opening = max(0, $opening);
        $item = $sheet->items()->make([
            'product_id' => $product->id,
            'opening_qty' => $opening,
            'added_qty' => 0,
            'sold_qty' => 0,
            // Anything that changed while no day was open is shown, not hidden.
            'other_qty' => max(0, (int) $product->stock_quantity) - $opening,
            'selling_price' => $product->price ?? 0,
            'cost_price' => $product->cost_price ?? 0,
        ]);
        $this->calculateItem($item);
        $item->save();
    }

    /**
     * Open the stock sheet for a date. Opening stock comes from the last closed
     * sheet's closing count, so stock cannot "disappear" between days.
     */
    public function open(Carbon $date, int $attendantId): DailySheet
    {
        if (DailySheet::whereDate('sheet_date', $date)->exists()) {
            throw ValidationException::withMessages(['sheet_date' => 'A sheet for ' . $date->format('d M Y') . ' already exists.']);
        }

        $stillOpen = DailySheet::where('status', DailySheet::STATUS_OPEN)->orderBy('sheet_date')->first();
        if ($stillOpen) {
            throw ValidationException::withMessages(['sheet_date' => 'Close the sheet for ' . $stillOpen->sheet_date->format('d M Y') . ' before opening a new day.']);
        }

        $previous = DailySheet::where('status', DailySheet::STATUS_CLOSED)
            ->whereDate('sheet_date', '<', $date)
            ->orderByDesc('sheet_date')
            ->with('items')
            ->first();

        $previousClosing = $previous
            ? $previous->items->pluck('closing_qty', 'product_id')
            : collect();

        return DB::transaction(function () use ($date, $attendantId, $previousClosing) {
            $sheet = DailySheet::create([
                'sheet_date' => $date->toDateString(),
                'attendant_id' => $attendantId,
                'status' => DailySheet::STATUS_OPEN,
                'is_count_day' => $this->isCountDay($date),
            ]);

            Product::active()->orderBy('sort_order')->orderBy('name')->get()->each(function (Product $product) use ($sheet, $previousClosing) {
                $opening = $previousClosing->has($product->id)
                    ? (int) $previousClosing->get($product->id)
                    : (int) $product->stock_quantity;

                $this->addRow($sheet, $product, $opening);
            });

            return $sheet;
        });
    }

    /**
     * Save what the attendant typed: deliveries (added), bottles sold outside the till and, on the
     * weekly count day, the bottles counted on the shelf. Everything else is worked out.
     *
     * @param  array<int, array{added_qty?: mixed, sold_qty?: mixed, counted_qty?: mixed, note?: mixed}>  $rows  keyed by item id
     */
    public function saveCounts(DailySheet $sheet, array $rows): void
    {
        $this->ensureOpen($sheet);

        $this->syncTill($sheet);
        $tooMany = [];

        DB::transaction(function () use ($sheet, $rows, &$tooMany) {
            foreach ($sheet->items()->with('product')->get() as $item) {
                if (! isset($rows[$item->id])) {
                    continue;
                }
                $row = $rows[$item->id];
                $before = (int) $item->closing_qty;

                $item->added_qty = max(0, (int) ($row['added_qty'] ?? 0));
                $item->sold_qty = (int) $item->pos_qty + max(0, (int) ($row['sold_qty'] ?? 0));

                if (array_key_exists('counted_qty', $row)) {
                    $counted = $row['counted_qty'];
                    $item->counted_qty = ($counted === null || $counted === '') ? null : max(0, (int) $counted);
                }
                $item->note = isset($row['note']) && $row['note'] !== '' ? mb_substr($row['note'], 0, 255) : null;

                if ($item->sold_qty > $item->available_qty) {
                    $tooMany[] = ($item->product->name ?? 'Product') . ' (has ' . $item->available_qty . ', sold ' . $item->sold_qty . ')';
                }

                $this->calculateItem($item);
                $item->save();

                // The till sees deliveries and sales at once, without waiting for the day to be completed.
                if ($item->product && $item->closing_qty !== $before) {
                    self::quietly(fn () => $item->product->update(['stock_quantity' => $item->product->stock_quantity + $item->closing_qty - $before]));
                }
            }

            $this->recalculate($sheet->fresh('items'));
        });

        if ($tooMany) {
            throw ValidationException::withMessages(['items' => 'Sold is more than the stock available for: ' . implode(', ', $tooMany) . '. Add the delivery in "Added" or correct the sold number.']);
        }
    }

    /**
     * Save the cash-up figures (till and cash counted).
     */
    public function saveCashUp(DailySheet $sheet, array $data): void
    {
        $this->ensureOpen($sheet);

        $sheet->fill([
            'till_amount' => $data['till_amount'] ?? null,
            'cash_amount' => $data['cash_amount'] ?? null,
            'shortage_reason' => $data['shortage_reason'] ?? null,
            'notes' => $data['notes'] ?? null,
        ])->save();

        $this->recalculate($sheet->fresh('items'));
    }

    /**
     * Work out closing stock, amount and profit for one product row.
     *
     * closing  = opening + added + other changes - sold
     * Till sales use the price that was paid; the rest use the price on the sheet.
     * On count day, if the shelf count is entered: missing (variance) = counted - closing,
     * and the counted number becomes the real closing stock.
     */
    public function calculateItem(DailySheetItem $item): void
    {
        $sold = (int) $item->sold_qty;
        $expected = $item->available_qty - $sold;

        if ($item->counted_qty !== null) {
            $item->variance_qty = (int) $item->counted_qty - $expected;
            $item->closing_qty = (int) $item->counted_qty;
        } else {
            $item->variance_qty = null;
            $item->closing_qty = $expected;
        }

        $item->amount = round(($sold - (int) $item->pos_qty) * (float) $item->selling_price + (float) $item->pos_amount, 2);
        $item->profit = round((float) $item->amount - $sold * (float) $item->cost_price, 2);
    }

    /**
     * Recalculate the day's totals and the expected money.
     *
     * Expected money = sales + old debts paid today - drinks given on credit - card payments - expenses paid from takings
     * Shortage       = expected money - (till + cash)        (positive means money is missing)
     */
    public function recalculate(DailySheet $sheet): DailySheet
    {
        $items = $sheet->items;

        $sales = round((float) $items->sum('amount'), 2);
        $profit = round((float) $items->sum('profit'), 2);
        $cost = round($sales - $profit, 2);

        $expensesFromTakings = round((float) $sheet->expenses()->where('paid_from', 'takings')->sum('amount'), 2);
        $expensesTotal = round((float) $sheet->expenses()->sum('amount'), 2);
        $creditGiven = round((float) $sheet->creditTransactions()->where('type', CreditTransaction::TYPE_CREDIT)->sum('amount'), 2);
        $creditReceived = round((float) $sheet->creditTransactions()->where('type', CreditTransaction::TYPE_PAYMENT)->sum('amount'), 2);

        $expected = round($sales + $creditReceived - $creditGiven - (float) $sheet->card_sales - $expensesFromTakings, 2);
        $missingValue = round((float) $items->filter(fn ($i) => (int) $i->variance_qty < 0)
            ->sum(fn ($i) => -$i->variance_qty * (float) $i->selling_price), 2);
        $counted = (float) $sheet->till_amount + (float) $sheet->cash_amount;

        $sheet->fill([
            'total_sales' => $sales,
            'total_cost' => $cost,
            'gross_profit' => $profit,
            'expenses_total' => $expensesTotal,
            'credit_given' => $creditGiven,
            'credit_received' => $creditReceived,
            'expected_money' => $expected,
            'shortage' => round($expected - $counted, 2),
            'missing_value' => $missingValue,
        ])->save();

        return $sheet;
    }

    /**
     * Problems that stop the day from being closed. Empty array = ready to close.
     *
     * @return array<int, string>
     */
    public function closingProblems(DailySheet $sheet): array
    {
        $problems = [];
        $items = $sheet->items()->with('product')->get();

        $oversold = $items->filter(fn ($i) => $i->sold_qty > $i->available_qty);
        if ($oversold->isNotEmpty()) {
            $problems[] = 'Sold is more than the stock available for: ' . $this->names($oversold) . '. Record the delivery in "Added".';
        }

        if ($sheet->is_count_day) {
            $notCounted = $items->filter(fn ($i) => $i->counted_qty === null && ($i->available_qty - $i->sold_qty) > 0);
            if ($notCounted->isNotEmpty()) {
                $problems[] = 'Weekly stock count: count the bottles on the shelf for ' . $notCounted->count() . ' product(s): ' . $this->names($notCounted) . '.';
            }
        }

        $noCost = $items->filter(fn ($i) => $i->sold_qty > 0 && (float) $i->cost_price <= 0);
        if ($noCost->isNotEmpty()) {
            $problems[] = 'These products were sold but have no buying price: ' . $this->names($noCost) . '. Set it on the product first.';
        }

        if (config('pos.require_delivery_receipt', true)
            && $items->sum('added_qty') > 0
            && ! $sheet->receipts()->exists()) {
            $problems[] = 'Stock was added today. Take a photo of the delivery receipt and upload it under "Delivery receipts".';
        }

        if ($sheet->till_amount === null || $sheet->cash_amount === null) {
            $problems[] = 'Enter the till (M-Pesa) and cash amounts in the cash-up.';
        }

        $tolerance = (float) config('pos.cashup_tolerance', 0);
        $cashedUp = $sheet->till_amount !== null || $sheet->cash_amount !== null;
        if ($cashedUp && abs((float) $sheet->shortage) > $tolerance && blank($sheet->shortage_reason)) {
            $word = $sheet->shortage > 0 ? 'short' : 'over';
            $problems[] = 'Money is ' . $word . ' by KSh ' . number_format(abs((float) $sheet->shortage), 2) . '. Write the reason before closing.';
        }

        return $problems;
    }

    /**
     * Close the day: lock the sheet, update product stock and log stock movements.
     */
    public function close(DailySheet $sheet, int $userId): ?DailySheet
    {
        $this->ensureOpen($sheet);
        $this->syncTill($sheet);

        // Pick up any buying price set on the product after the sheet was opened.
        foreach ($sheet->items()->with('product')->get() as $item) {
            if ((float) $item->cost_price <= 0 && $item->product && (float) $item->product->cost_price > 0) {
                $item->cost_price = $item->product->cost_price;
                $this->calculateItem($item);
                $item->save();
            }
        }
        $this->recalculate($sheet->fresh('items'));
        $sheet->refresh();

        $problems = $this->closingProblems($sheet);
        if ($problems) {
            throw ValidationException::withMessages(['close' => $problems]);
        }

        self::quietly(fn () => DB::transaction(function () use ($sheet, $userId) {
            $reference = 'Daily sheet ' . $sheet->sheet_date->format('d M Y');

            foreach ($sheet->items()->with('product')->get() as $item) {
                $product = $item->product;
                if (! $product) {
                    continue;
                }

                // Till sales and changes from other pages have their own stock records already.
                $running = (int) $item->opening_qty + (int) $item->other_qty - (int) $item->pos_qty;
                $typed = (int) $item->sold_qty - (int) $item->pos_qty;

                if ($item->added_qty > 0) {
                    $running += $item->added_qty;
                    StockMovement::create([
                        'product_id' => $product->id,
                        'user_id' => $userId,
                        'quantity_change' => $item->added_qty,
                        'new_quantity' => $running,
                        'type' => 'purchase',
                        'reference' => $reference,
                        'reason' => 'Delivery recorded on daily sheet',
                    ]);
                }

                if ($typed > 0) {
                    $running -= $typed;
                    StockMovement::create([
                        'product_id' => $product->id,
                        'user_id' => $userId,
                        'quantity_change' => -$typed,
                        'new_quantity' => $running,
                        'type' => 'sale',
                        'reference' => $reference,
                        'reason' => 'Sold (daily stock count)',
                    ]);
                }

                if ((int) $item->variance_qty !== 0) {
                    $running += (int) $item->variance_qty;
                    StockMovement::create([
                        'product_id' => $product->id,
                        'user_id' => $userId,
                        'quantity_change' => (int) $item->variance_qty,
                        'new_quantity' => $running,
                        'type' => 'adjustment',
                        'reference' => $reference,
                        'reason' => $item->variance_qty < 0 ? 'Missing at weekly stock count' : 'Extra found at weekly stock count',
                    ]);
                }

                $product->stock_quantity = (int) $item->closing_qty;
                $product->save();
            }

            $sheet->update([
                'status' => DailySheet::STATUS_CLOSED,
                'closed_at' => now(),
                'closed_by' => $userId,
            ]);
        }));

        // Prepare the next day straight away, so the attendant just continues.
        $nextDate = $sheet->sheet_date->copy()->addDay();
        if (DailySheet::whereDate('sheet_date', $nextDate)->exists()) {
            return null;
        }

        return $this->open($nextDate, $sheet->attendant_id ?? $userId);
    }

    /** Is this date the weekly stock count day? */
    public function isCountDay(Carbon $date): bool
    {
        return strcasecmp($date->format('l'), (string) config('pos.stock_count_day', 'Sunday')) === 0;
    }

    /**
     * Reopen a closed day (admin only) so a mistake can be corrected. The stock movements
     * written at closing are removed; closing again writes them afresh.
     */
    public function reopen(DailySheet $sheet): void
    {
        // The next day is created automatically when a day is completed. If nothing has been
        // entered on it yet, remove it so the previous day can be corrected.
        $later = DailySheet::whereDate('sheet_date', '>', $sheet->sheet_date)->get();
        if ($later->count() === 1 && $this->isUntouched($later->first())) {
            $later->first()->items()->delete();
            $later->first()->delete();
            $later = collect();
        }
        if ($later->isNotEmpty()) {
            throw ValidationException::withMessages(['reopen' => 'A later day already exists. Only the most recent day can be reopened.']);
        }

        DB::transaction(function () use ($sheet) {
            StockMovement::where('reference', 'Daily sheet ' . $sheet->sheet_date->format('d M Y'))->delete();
            $sheet->update(['status' => DailySheet::STATUS_OPEN, 'closed_at' => null, 'closed_by' => null]);
        });
    }

    /**
     * Dates between the first sheet and yesterday that have no sheet at all.
     *
     * @return Collection<int, Carbon>
     */
    public function missingDates(int $lookBackDays = 60): Collection
    {
        $first = DailySheet::min('sheet_date');
        if (! $first) {
            return collect();
        }

        $start = Carbon::parse($first)->max(now()->subDays($lookBackDays))->startOfDay();
        $end = now()->subDay()->startOfDay();
        $existing = DailySheet::whereDate('sheet_date', '>=', $start)
            ->pluck('sheet_date')
            ->map(fn ($d) => Carbon::parse($d)->toDateString())
            ->flip();

        $missing = collect();
        for ($d = $start->copy(); $d->lte($end); $d->addDay()) {
            if (! $existing->has($d->toDateString())) {
                $missing->push($d->copy());
            }
        }

        return $missing;
    }

    /** An open day where the attendant has not typed anything yet. */
    private function isUntouched(DailySheet $sheet): bool
    {
        return $sheet->isOpen()
            && $sheet->till_amount === null && $sheet->cash_amount === null
            && ! $sheet->expenses()->exists() && ! $sheet->creditTransactions()->exists()
            && ! $sheet->items()->where(fn ($q) => $q->where('sold_qty', '>', 0)->orWhere('added_qty', '>', 0)->orWhere('other_qty', '!=', 0)->orWhereNotNull('counted_qty'))->exists();
    }

    private function ensureOpen(DailySheet $sheet): void
    {
        if (! $sheet->isOpen()) {
            throw ValidationException::withMessages(['sheet' => 'This day is already closed and cannot be changed.']);
        }
    }

    private function names(Collection $items): string
    {
        $names = $items->map(fn ($i) => $i->product->name ?? ('#' . $i->product_id))->take(8)->implode(', ');

        return $items->count() > 8 ? $names . ' and ' . ($items->count() - 8) . ' more' : $names;
    }
}
