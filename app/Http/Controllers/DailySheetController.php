<?php

namespace App\Http\Controllers;

use App\Models\CreditTransaction;
use App\Models\Customer;
use App\Models\DailySheet;
use App\Models\Expense;
use App\Models\StockReceipt;
use Illuminate\Support\Facades\Storage;
use App\Services\DailySheetService;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

class DailySheetController extends Controller
{
    public function __construct(private DailySheetService $service)
    {
    }

    /** List of days with sales, profit and shortages, plus missing days. */
    public function index(Request $request)
    {
        $this->allow(['admin', 'manager', 'cashier']);

        // The attendant always goes straight to the day she is working on.
        if (auth()->user()->role === 'cashier') {
            $current = DailySheet::where('status', DailySheet::STATUS_OPEN)->orderBy('sheet_date')->first();
            if ($current) {
                return redirect()->route('daily-sheets.show', $current);
            }
        }

        $month = $request->filled('month') ? Carbon::parse($request->month . '-01') : now()->startOfMonth();

        $sheets = DailySheet::with('attendant')
            ->whereYear('sheet_date', $month->year)
            ->whereMonth('sheet_date', $month->month)
            ->orderByDesc('sheet_date')
            ->get();

        $closed = $sheets->where('status', DailySheet::STATUS_CLOSED);
        $summary = [
            'sales' => $closed->sum('total_sales'),
            'gross_profit' => $closed->sum('gross_profit'),
            'expenses' => $closed->sum('expenses_total'),
            'net_profit' => $closed->sum('gross_profit') - $closed->sum('expenses_total'),
            'shortage' => $closed->sum('shortage'),
            'days' => $closed->count(),
        ];

        return view('pages.daily-sheets.index', [
            'sheets' => $sheets,
            'summary' => $summary,
            'month' => $month,
            'openSheet' => DailySheet::where('status', DailySheet::STATUS_OPEN)->first(),
            'missingDates' => $this->service->missingDates(),
        ]);
    }

    /** Open a new day. */
    public function store(Request $request)
    {
        $this->allow(['admin', 'manager', 'cashier']);

        $data = $request->validate([
            'sheet_date' => ['required', 'date', 'before_or_equal:today'],
        ]);

        $sheet = $this->service->open(Carbon::parse($data['sheet_date']), auth()->id());
        auth()->user()->logActivity('open', 'daily_sheet', 'Opened daily sheet for ' . $sheet->sheet_date->format('d M Y'));

        return redirect()->route('daily-sheets.show', $sheet)->with('success', 'Day opened. Opening stock was filled in from the last closed day.');
    }

    /** The stock sheet and cash-up for one day. */
    public function show(DailySheet $dailySheet)
    {
        $this->allow(['admin', 'manager', 'cashier']);

        // Attendants only see the day that is still open, not past days.
        if (auth()->user()->role === 'cashier' && ! $dailySheet->isOpen()) {
            return redirect()->route('daily-sheets.index')
                ->with('error', 'Past days can only be viewed by the manager.');
        }

        $this->service->syncTill($dailySheet);
        $dailySheet->load(['items.product.category', 'expenses.recorder', 'creditTransactions.customer', 'receipts.uploader', 'attendant', 'closer']);

        return view('pages.daily-sheets.show', [
            'sheet' => $dailySheet,
            'items' => $dailySheet->items->sortBy(fn ($i) => sprintf('%06d', $i->product->sort_order ?? 999999) . ($i->product->name ?? ''))->values(),
            'problems' => $dailySheet->isOpen() ? $this->service->closingProblems($dailySheet) : [],
            'customers' => Customer::orderBy('name')->get(['id', 'name', 'phone']),
            'expenseCategories' => Expense::CATEGORIES,
            'tillMoney' => $dailySheet->sales()->where('status', 'completed')->groupBy('payment_method')->selectRaw('payment_method, SUM(total_amount) as total')->pluck('total', 'payment_method'),
        ]);
    }

    /** Save deliveries ("added") and closing counts. */
    public function updateCounts(Request $request, DailySheet $dailySheet)
    {
        $this->allow(['admin', 'manager', 'cashier']);

        $data = $request->validate([
            'items' => ['required', 'array'],
            'items.*.added_qty' => ['nullable', 'integer', 'min:0'],
            'items.*.sold_qty' => ['nullable', 'integer', 'min:0'],
            'items.*.counted_qty' => ['nullable', 'integer', 'min:0'],
            'items.*.note' => ['nullable', 'string', 'max:255'],
        ]);

        try {
            $this->service->saveCounts($dailySheet, $data['items']);
        } catch (ValidationException $e) {
            return back()->withErrors($e->errors())->with('error', 'Saved, but please check the items listed.');
        }

        return back()->with('success', 'Sales saved. Closing stock and totals are updated.');
    }

    /** Save till and cash counted. */
    public function updateCashUp(Request $request, DailySheet $dailySheet)
    {
        $this->allow(['admin', 'manager', 'cashier']);

        $data = $request->validate([
            'till_amount' => ['nullable', 'numeric', 'min:0'],
            'cash_amount' => ['nullable', 'numeric', 'min:0'],
            'shortage_reason' => ['nullable', 'string', 'max:1000'],
            'notes' => ['nullable', 'string', 'max:1000'],
        ]);

        $this->service->saveCashUp($dailySheet, $data);

        return back()->with('success', 'Cash-up saved.');
    }

    /** Add an expense paid during the day. */
    public function addExpense(Request $request, DailySheet $dailySheet)
    {
        $this->allow(['admin', 'manager', 'cashier']);
        $this->ensureOpen($dailySheet);

        $data = $request->validate([
            'category' => ['required', 'in:' . implode(',', array_keys(Expense::CATEGORIES))],
            'description' => ['nullable', 'string', 'max:255'],
            'amount' => ['required', 'numeric', 'min:1'],
            'paid_from' => ['required', 'in:takings,owner'],
        ]);

        $dailySheet->expenses()->create($data + [
            'expense_date' => $dailySheet->sheet_date,
            'recorded_by' => auth()->id(),
        ]);
        $this->service->recalculate($dailySheet->fresh('items'));

        return back()->with('success', 'Expense added.');
    }

    /** Record drinks taken on credit, or an old debt paid back. */
    public function addCredit(Request $request, DailySheet $dailySheet)
    {
        $this->allow(['admin', 'manager', 'cashier']);
        $this->ensureOpen($dailySheet);

        $data = $request->validate([
            'customer_id' => ['nullable', 'exists:customers,id'],
            'new_customer_name' => ['required_without:customer_id', 'nullable', 'string', 'max:255'],
            'new_customer_phone' => ['nullable', 'string', 'max:20'],
            'type' => ['required', 'in:credit,payment'],
            'amount' => ['required', 'numeric', 'min:1'],
            'note' => ['nullable', 'string', 'max:255'],
        ]);

        $customerId = $data['customer_id'] ?? null;
        if (! $customerId) {
            $customer = Customer::create([
                'customer_code' => Customer::generateCustomerCode(),
                'name' => $data['new_customer_name'],
                'phone' => $data['new_customer_phone'] ?? null,
                'created_by' => auth()->id(),
            ]);
            $customerId = $customer->id;
        }

        $dailySheet->creditTransactions()->create([
            'customer_id' => $customerId,
            'transaction_date' => $dailySheet->sheet_date,
            'type' => $data['type'],
            'amount' => $data['amount'],
            'note' => $data['note'] ?? null,
            'recorded_by' => auth()->id(),
        ]);
        $this->service->recalculate($dailySheet->fresh('items'));

        return back()->with('success', $data['type'] === 'credit' ? 'Credit recorded.' : 'Debt payment recorded.');
    }

    /** Upload a photo of a supplier's delivery receipt. */
    public function addReceipt(Request $request, DailySheet $dailySheet)
    {
        $this->allow(['admin', 'manager', 'cashier']);
        $this->ensureOpen($dailySheet);

        $data = $request->validate([
            'photo' => ['required', 'file', 'mimes:jpg,jpeg,png,webp,heic,heif,pdf', 'max:10240'],
            'supplier' => ['nullable', 'string', 'max:255'],
            'amount' => ['nullable', 'numeric', 'min:0'],
            'note' => ['nullable', 'string', 'max:255'],
        ], [
            'photo.required' => 'Choose or take a photo of the receipt.',
            'photo.max' => 'The photo is too big (max 10 MB).',
        ]);

        $file = $request->file('photo');
        $path = $file->store('receipts/' . $dailySheet->sheet_date->format('Y-m'), 'local');

        $dailySheet->receipts()->create([
            'path' => $path,
            'original_name' => $file->getClientOriginalName(),
            'mime_type' => $file->getMimeType(),
            'supplier' => $data['supplier'] ?? null,
            'amount' => $data['amount'] ?? null,
            'note' => $data['note'] ?? null,
            'uploaded_by' => auth()->id(),
        ]);

        return back()->with('success', 'Receipt uploaded.');
    }

    /** Show a receipt photo (only to signed-in staff). */
    public function showReceipt(DailySheet $dailySheet, StockReceipt $receipt)
    {
        $this->allow(['admin', 'manager', 'cashier']);
        abort_unless($receipt->daily_sheet_id === $dailySheet->id, 404);
        abort_unless(Storage::disk('local')->exists($receipt->path), 404);

        return response()->file(Storage::disk('local')->path($receipt->path));
    }

    public function deleteReceipt(DailySheet $dailySheet, StockReceipt $receipt)
    {
        $this->allow(['admin', 'manager', 'cashier']);
        $this->ensureOpen($dailySheet);
        abort_unless($receipt->daily_sheet_id === $dailySheet->id, 404);

        Storage::disk('local')->delete($receipt->path);
        $receipt->delete();

        return back()->with('success', 'Receipt removed.');
    }

    public function deleteExpense(DailySheet $dailySheet, Expense $expense)
    {
        $this->allow(['admin', 'manager', 'cashier']);
        $this->ensureOpen($dailySheet);
        abort_unless($expense->daily_sheet_id === $dailySheet->id, 404);

        $expense->delete();
        $this->service->recalculate($dailySheet->fresh('items'));

        return back()->with('success', 'Expense removed.');
    }

    public function deleteCredit(DailySheet $dailySheet, CreditTransaction $credit)
    {
        $this->allow(['admin', 'manager', 'cashier']);
        $this->ensureOpen($dailySheet);
        abort_unless($credit->daily_sheet_id === $dailySheet->id, 404);
        if ($credit->sale_id) {
            return back()->with('error', 'This credit came from a sale at the till. Ask the admin to void that sale instead.');
        }

        $credit->delete();
        $this->service->recalculate($dailySheet->fresh('items'));

        return back()->with('success', 'Entry removed.');
    }

    /** Close the day. */
    public function close(DailySheet $dailySheet)
    {
        $this->allow(['admin', 'manager', 'cashier']);

        try {
            $next = $this->service->close($dailySheet, auth()->id());
        } catch (ValidationException $e) {
            return back()->withErrors($e->errors())->with('error', 'The day cannot be completed yet. Fix the items listed.');
        }

        auth()->user()->logActivity('close', 'daily_sheet',
            'Closed daily sheet for ' . $dailySheet->sheet_date->format('d M Y') . ', shortage KSh ' . number_format((float) $dailySheet->fresh()->shortage, 2));

        if ($next) {
            return redirect()->route('daily-sheets.show', $next)
                ->with('success', $dailySheet->sheet_date->format('D d M') . ' completed. ' . $next->sheet_date->format('D d M') . ' is ready - opening stock carried over.');
        }

        return redirect()->route('daily-sheets.show', $dailySheet)->with('success', 'Day completed. Stock levels have been updated.');
    }

    /** Reopen the latest closed day to correct a mistake (admin only). */
    public function reopen(DailySheet $dailySheet)
    {
        $this->allow(['admin']);

        $this->service->reopen($dailySheet);
        auth()->user()->logActivity('reopen', 'daily_sheet', 'Reopened daily sheet for ' . $dailySheet->sheet_date->format('d M Y'));

        return back()->with('success', 'Day reopened for correction.');
    }

    private function allow(array $roles): void
    {
        abort_unless(in_array(auth()->user()->role, $roles, true), 403, 'You do not have access to this page.');
    }

    private function ensureOpen(DailySheet $sheet): void
    {
        if (! $sheet->isOpen()) {
            throw ValidationException::withMessages(['sheet' => 'This day is already closed and cannot be changed.']);
        }
    }
}
