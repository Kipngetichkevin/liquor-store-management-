<?php

namespace App\Services;

use App\Models\Product;
use App\Models\Sale;
use App\Models\Setting;
use App\Models\StockMovement;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;

/**
 * Copies sales and stock to the owner's Google Sheet, one way only.
 *
 * The owner puts a small script (resources/google-sheet.js) in their own sheet. It can add and
 * update rows but never reads anything back, so this computer cannot open or show the sheet.
 */
class GoogleSheet
{
    private const BATCH = 200;

    public static function connected(): bool
    {
        return filled(Setting::read('sheet_url'));
    }

    /** The secret word that the owner's script checks. */
    public static function secret(): string
    {
        if (! $secret = Setting::read('sheet_secret')) {
            Setting::store('sheet_secret', $secret = Str::random(40));
        }

        return $secret;
    }

    public static function script(): string
    {
        return str_replace('__SECRET__', self::secret(), file_get_contents(resource_path('google-sheet.js')));
    }

    /** Remembers that something changed. Runs inside the sale's own transaction, so nothing is missed. */
    public static function changed(string $type, int $id): void
    {
        if (self::connected()) {
            DB::table('sheet_changes')->upsert(
                ['type' => $type, 'record_id' => $id, 'version' => 1, 'created_at' => now()],
                ['type', 'record_id'],
                ['version' => DB::raw('version + 1')],
            );
        }
    }

    /** Queues all sales and stock again, for a new or emptied sheet. */
    public static function everythingChanged(): void
    {
        DB::transaction(function () {
            DB::table('sheet_changes')->delete();
            foreach (['sale' => 'sales', 'movement' => 'stock_movements'] as $type => $table) {
                DB::table('sheet_changes')->insertUsing(
                    ['type', 'record_id', 'version', 'created_at'],
                    DB::table($table)->select(DB::raw("'$type'"), 'id', DB::raw('1'), DB::raw(DB::getPdo()->quote(now()->toDateTimeString())))->orderBy('id'),
                );
            }
        });
        self::changed('stock', 0);
    }

    /** Sends what is waiting. Returns how many changes were saved. */
    public function sync(int $batches = 20): int
    {
        if (! self::connected() || DB::table('sheet_changes')->doesntExist()) {
            return 0;
        }

        $lock = Cache::lock('google-sheet', 300);
        if (! $lock->get()) {
            return 0; // already being sent
        }

        try {
            for ($sent = 0; $batches-- > 0 && ($changes = DB::table('sheet_changes')->orderBy('id')->limit(self::BATCH)->get())->isNotEmpty(); $sent += $changes->count()) {
                $this->send($this->tabs($changes));
                foreach ($changes as $change) {
                    // Changed again while it was being sent? Then it stays for the next round.
                    DB::table('sheet_changes')->where('id', $change->id)->where('version', $change->version)->delete();
                }
                Setting::store('sheet_last_sent', now()->toDateTimeString());
            }
            Setting::store('sheet_problem', null);

            return $sent;
        } catch (SheetException $e) {
            Setting::store('sheet_problem', $e->getMessage());
            throw $e;
        } finally {
            $lock->release();
        }
    }

    /** With no tabs it only checks the connection. */
    public function send(array $tabs = []): void
    {
        try {
            $reply = Http::connectTimeout(10)->timeout(90)->post(Setting::read('sheet_url'), ['secret' => self::secret(), 'tabs' => $tabs]);
        } catch (ConnectionException) {
            throw new SheetException('No internet. Everything is kept and will be sent later.');
        }

        if ($reply->json('ok') === true) {
            return;
        }

        throw new SheetException(match (true) {
            $reply->json('error') === 'secret' => 'The code in your sheet is not the one shown here. Copy it again, then deploy a new version.',
            is_string($reply->json('error')) => 'Google could not save the rows: '.Str::limit($reply->json('error'), 150),
            $reply->status() === 404 => 'Google does not know this link. Copy the Web app URL again.',
            in_array($reply->status(), [200, 401, 403]) => 'Google asked for a sign-in. Deploy again with "Who has access" set to "Anyone".',
            default => "Google is not answering properly now (error {$reply->status()}). It will be tried again.",
        });
    }

    private function tabs(Collection $changes): array
    {
        $ids = fn (string $type) => $changes->where('type', $type)->pluck('record_id');
        $product = fn ($query) => $query->withTrashed();
        $tabs = [];

        $sales = Sale::with(['user' => fn ($q) => $q->withTrashed(), 'items.product' => $product])->findMany($ids('sale'));
        if ($sales->isNotEmpty()) {
            $tabs[] = $this->daily($sales->map(fn ($sale) => $sale->created_at->toDateString())->unique());
            $tabs[] = $this->tab('Sales', ['Invoice', 'Date', 'Cashier', 'Items', 'Discount', 'Tax', 'Total', 'Paid by', 'M-Pesa code', 'Status', 'Notes'],
                $sales->map(fn ($sale) => [
                    $sale->invoice_number, $sale->created_at->format('Y-m-d H:i'), $sale->user->name ?? '',
                    $sale->items->map(fn ($item) => $item->quantity.' x '.($item->product->name ?? 'Removed product'))->join(', '),
                    (float) $sale->discount_amount, (float) $sale->tax_amount, (float) $sale->total_amount,
                    $sale->payment_label, (string) $sale->mpesa_receipt, ucfirst($sale->status), (string) $sale->notes,
                ]));
            $tabs[] = $this->tab('Items sold', ['No.', 'Date', 'Invoice', 'Product', 'Quantity', 'Total', 'Status'],
                $sales->flatMap(fn ($sale) => $sale->items->map(fn ($item) => [
                    (string) $item->id, $sale->created_at->format('Y-m-d H:i'), $sale->invoice_number, $item->product->name ?? 'Removed product',
                    (int) $item->quantity, (float) $item->total_price, ucfirst($sale->status),
                ])));
        }

        $movements = StockMovement::with(['user' => fn ($q) => $q->withTrashed(), 'product' => $product])->findMany($ids('movement'));
        if ($movements->isNotEmpty()) {
            $tabs[] = $this->tab('Stock changes', ['No.', 'Date', 'Product', 'Change', 'Left in stock', 'Type', 'Reference', 'Reason', 'By'],
                $movements->map(fn ($move) => [
                    (string) $move->id, $move->created_at->format('Y-m-d H:i'), $move->product->name ?? 'Removed product', $move->quantity_change,
                    $move->new_quantity, ucfirst($move->type), (string) $move->reference, (string) $move->reason, $move->user->name ?? '',
                ]));
        }

        if ($ids('stock')->isNotEmpty()) {
            // Always the whole list, so removed products leave the sheet too.
            $tabs[] = $this->tab('Stock now', ['No.', 'Product', 'SKU', 'Category', 'In stock', 'Low stock level', 'Selling price', 'Cost price', 'Status'],
                Product::with('category')->orderBy('name')->get()->map(fn ($product) => [
                    (string) $product->id, $product->name, (string) $product->sku, $product->category->name ?? '', $product->stock_quantity,
                    $product->min_stock_level, (float) $product->price, (float) $product->cost_price, ucfirst($product->status),
                ])) + ['replace' => true];
        }

        return $tabs;
    }

    private function daily(Collection $days): array
    {
        return $this->tab('Daily totals', ['Day', 'Sales', 'Total', 'Cash', 'M-Pesa', 'Card', 'Credit', 'Tax', 'Profit'], $days->map(function ($day) {
            $row = Sale::withCost()->where('sales.status', 'completed')
                ->whereBetween('sales.created_at', [$day, Carbon::parse($day)->endOfDay()])
                ->selectRaw('COUNT(*) as n, SUM(total_amount) as total, SUM(tax_amount) as tax, '.Sale::PROFIT_SQL.' as profit, '
                    .collect(['cash', 'mobile_money', 'card', 'credit'])->map(fn ($way) => "SUM(CASE WHEN payment_method = '$way' THEN total_amount ELSE 0 END) as $way")->join(', '))
                ->first();

            return [$day, (int) $row->n, ...array_map(fn ($name) => round((float) $row->$name, 2), ['total', 'cash', 'mobile_money', 'card', 'credit', 'tax', 'profit'])];
        }));
    }

    private function tab(string $name, array $headers, Collection $rows): array
    {
        return ['name' => $name, 'headers' => $headers, 'rows' => $rows->values()->all()];
    }
}
