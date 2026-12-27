@extends('layouts.app')

@section('title', 'Daily Sheet ' . $sheet->sheet_date->format('d M Y') . ' - Liquor Management System')
@section('page-title', 'Daily Sheet — ' . $sheet->sheet_date->format('l, d M Y'))
@section('page-subtitle', 'Attendant: ' . ($sheet->attendant->name ?? '—') . ($sheet->isClosed() ? ' · Closed ' . $sheet->closed_at->format('d M H:i') . ' by ' . ($sheet->closer->name ?? '—') : ' · Open'))

@section('content')
@php
    $seeProfit = in_array(auth()->user()->role, ['admin', 'manager']);
    $open = $sheet->isOpen();
    $card = 'bg-white dark:bg-gray-900 rounded-2xl shadow-sm ring-1 ring-gray-200/70 dark:ring-gray-800';
    $input = 'w-full rounded-lg border-gray-300 dark:border-gray-600 dark:bg-gray-700 dark:text-white shadow-sm focus:border-brand-500 focus:ring-brand-500 text-sm';
    $money = fn ($v) => 'KSh ' . number_format((float) $v, 0);
@endphp

<div class="mb-4">
    @if($seeProfit)<a href="{{ route('daily-sheets.index') }}" class="text-sm text-brand-600 hover:underline"><i class="fas fa-arrow-left mr-1"></i>All days</a>@endif
</div>

@if($errors->any())
    <div class="mb-6 p-4 bg-red-100 border border-red-300 text-red-700 rounded-lg">
        <ul class="list-disc ml-5">@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul>
    </div>
@endif

@if($open && count($problems))
    <div class="mb-6 p-4 bg-yellow-50 border border-yellow-300 text-yellow-800 rounded-lg">
        <p class="font-semibold mb-1"><i class="fas fa-list-check mr-2"></i>Before completing this day:</p>
        <ul class="list-disc ml-5 text-sm">@foreach($problems as $p)<li>{{ $p }}</li>@endforeach</ul>
    </div>
@endif

{{-- Day totals --}}
<div class="grid grid-cols-2 md:grid-cols-5 gap-4 mb-6">
    @foreach(array_filter([
        ['Sales', $sheet->total_sales, ''],
        ['Gross profit', $sheet->gross_profit, ''],
        ['Expenses', $sheet->expenses_total, ''],
        ['Net profit', $sheet->net_profit, 'text-green-700 dark:text-green-400'],
        ...((float) $sheet->missing_value > 0 ? [['Missing stock (profit check)', $sheet->missing_value, 'text-red-600']] : []),
        ($sheet->till_amount === null && $sheet->cash_amount === null)
            ? ['Expected money', $sheet->expected_money, 'text-gray-800 dark:text-white']
            : [$sheet->shortage > 0 ? 'Money short' : ($sheet->shortage < 0 ? 'Money over' : 'Cash-up balanced'), abs($sheet->shortage), $sheet->shortage > 0 ? 'text-red-600' : ($sheet->shortage < 0 ? 'text-sky-600' : 'text-green-600')],
    ], fn ($c) => $seeProfit || ! str_contains($c[0], 'profit')) as [$label, $value, $class])
        <div class="{{ $card }} p-4">
            <p class="text-sm text-gray-500 dark:text-gray-400">{{ $label }}</p>
            <p class="text-xl font-bold text-gray-800 dark:text-white {{ $class }}">{{ $money($value) }}</p>
        </div>
    @endforeach
</div>

{{-- Stock sheet --}}
@php
    $countDay = (bool) $sheet->is_count_day;
@endphp
@if($countDay)
    <div class="mb-4 p-4 rounded-xl border border-purple-300 bg-purple-50 text-purple-900 dark:bg-purple-900/30 dark:text-purple-100 dark:border-purple-700">
        <p class="font-semibold"><i class="fas fa-clipboard-check mr-2"></i>Weekly stock count day</p>
        <p class="text-sm">Today, count the bottles on the shelf and type them in <b>Shelf count</b>. The system shows anything missing.</p>
    </div>
@endif
<form method="POST" action="{{ route('daily-sheets.counts', $sheet) }}" class="{{ $card }} mb-6" id="stock-form">
    @csrf
    <div class="flex flex-wrap items-center justify-between gap-3 p-4 border-b border-gray-200 dark:border-gray-700">
        <div>
            <h3 class="text-lg font-semibold text-gray-800 dark:text-white">Today's sales</h3>
            <p class="text-xs text-gray-500">Sales made at the <b>Till</b> are counted here by themselves. Type only what you sold <b>without</b> the till. If stock was delivered, type it in <b>Added</b>. Closing stock and money are worked out for you.</p>
        </div>
        <div class="flex flex-wrap items-center gap-3">
            <label class="text-sm text-gray-600 dark:text-gray-300 flex items-center gap-1">
                <input type="checkbox" id="in-stock-only" checked class="rounded"> Only items in stock
            </label>
            <input type="search" id="filter" placeholder="Search product..." class="{{ $input }} !w-full sm:!w-56">
            @if($open)
                <button type="submit" class="bg-brand-600 hover:bg-brand-700 text-white font-medium py-2 px-4 rounded-lg shadow whitespace-nowrap"><i class="fas fa-save mr-2"></i>Save</button>
            @endif
        </div>
    </div>
    <div class="overflow-x-auto">
        <table class="w-full text-sm">
            <thead class="text-xs uppercase bg-gray-50 dark:bg-gray-700 text-gray-600 dark:text-gray-300">
                <tr>
                    <th class="px-3 py-2 text-left">Product</th>
                    <th class="px-3 py-2 text-right hidden md:table-cell">Opening</th>
                    <th class="px-3 py-2 text-right w-20">Added</th>
                    <th class="px-3 py-2 text-right w-24">Sold</th>
                    <th class="px-3 py-2 text-right">Closing</th>
                    @if($countDay)
                        <th class="px-3 py-2 text-right w-24">Shelf count</th>
                        <th class="px-3 py-2 text-right">Missing</th>
                    @endif
                    <th class="px-3 py-2 text-right hidden md:table-cell">Price</th>
                    <th class="px-3 py-2 text-right hidden sm:table-cell">Amount</th>
                    <th class="px-3 py-2 text-left w-40 hidden lg:table-cell">Note</th>
                </tr>
            </thead>
            <tbody>
                @foreach($items as $item)
                    <tr class="stock-row border-b border-gray-100 dark:border-gray-700" data-name="{{ strtolower($item->product->name ?? '') }}"
                        data-opening="{{ $item->opening_qty + $item->other_qty }}" data-price="{{ $item->selling_price }}" data-till="{{ $item->pos_qty }}" data-till-amount="{{ $item->pos_amount }}">
                        <td class="px-3 py-2 text-gray-800 dark:text-white">
                            {{ $item->product->name ?? 'Deleted product' }}
                            @if($seeProfit && (float) $item->cost_price <= 0)<span class="ml-1 text-xs text-red-600" title="No buying price set">no cost</span>@endif
                            <span class="block md:hidden text-xs text-gray-500">Opening {{ $item->opening_qty }} · KSh {{ number_format($item->selling_price, 0) }}</span>
                        </td>
                        <td class="px-3 py-2 text-right text-gray-600 dark:text-gray-300 hidden md:table-cell">{{ $item->opening_qty }}@if($item->other_qty)<span class="block text-xs text-sky-600 whitespace-nowrap" title="Changed on another page, for example a purchase order">{{ $item->other_qty > 0 ? '+' : '' }}{{ $item->other_qty }} other</span>@endif</td>
                        <td class="px-3 py-2">
                            <input type="number" min="0" inputmode="numeric" name="items[{{ $item->id }}][added_qty]" value="{{ $item->added_qty ?: '' }}" placeholder="0"
                                   class="added {{ $input }} text-right" {{ $open ? '' : 'disabled' }}>
                        </td>
                        <td class="px-3 py-2">
                            <input type="number" min="0" inputmode="numeric" name="items[{{ $item->id }}][sold_qty]" value="{{ $item->sold_qty - $item->pos_qty ?: '' }}" placeholder="0"
                                   class="sold-in {{ $input }} text-right font-semibold" {{ $open ? '' : 'disabled' }}>
                            @if($item->pos_qty)<span class="block text-xs text-right text-emerald-700 dark:text-emerald-400 whitespace-nowrap">+ {{ $item->pos_qty }} till</span>@endif
                        </td>
                        <td class="closing px-3 py-2 text-right font-semibold text-gray-800 dark:text-white">{{ $item->available_qty - $item->sold_qty }}</td>
                        @if($countDay)
                            <td class="px-3 py-2">
                                <input type="number" min="0" inputmode="numeric" name="items[{{ $item->id }}][counted_qty]" value="{{ $item->counted_qty }}"
                                       class="counted {{ $input }} text-right {{ $item->counted_qty === null ? 'bg-purple-50' : '' }}" {{ $open ? '' : 'disabled' }}>
                            </td>
                            <td class="variance px-3 py-2 text-right font-semibold {{ (int) $item->variance_qty < 0 ? 'text-red-600' : ((int) $item->variance_qty > 0 ? 'text-brand-600' : 'text-gray-400') }}">
                                {{ $item->variance_qty === null ? '—' : ($item->variance_qty < 0 ? $item->variance_qty : ($item->variance_qty > 0 ? '+' . $item->variance_qty : '0')) }}
                            </td>
                        @endif
                        <td class="px-3 py-2 text-right text-gray-600 dark:text-gray-300 hidden md:table-cell">{{ number_format($item->selling_price, 0) }}</td>
                        <td class="amount px-3 py-2 text-right hidden sm:table-cell">{{ $item->sold_qty ? number_format($item->amount, 0) : '' }}</td>
                        <td class="px-3 py-2 hidden lg:table-cell">
                            <input type="text" name="items[{{ $item->id }}][note]" value="{{ $item->note }}" maxlength="255" placeholder="e.g. broken"
                                   class="{{ $input }}" {{ $open ? '' : 'disabled' }}>
                        </td>
                    </tr>
                @endforeach
            </tbody>
            <tfoot class="bg-gray-50 dark:bg-gray-700 font-semibold">
                <tr>
                    <td class="px-3 py-3" colspan="20">
                        <div class="flex justify-between items-center">
                            <span>Total sales</span>
                            <span class="text-lg">KSh <span id="total-amount">{{ number_format($sheet->total_sales, 0) }}</span></span>
                        </div>
                    </td>
                </tr>
            </tfoot>
        </table>
    </div>
    @if($open)
        <div class="p-4 text-right">
            <button type="submit" class="bg-brand-600 hover:bg-brand-700 text-white font-medium py-2 px-4 rounded-lg shadow"><i class="fas fa-save mr-2"></i>Save sales</button>
        </div>
    @endif
</form>

{{-- Delivery receipts --}}
<div class="{{ $card }} p-5 mb-6" id="receipts">
    <div class="flex flex-wrap items-start justify-between gap-3 mb-4">
        <div>
            <h3 class="text-lg font-semibold text-gray-800 dark:text-white"><i class="fas fa-receipt mr-2 text-amber-500"></i>Delivery receipts</h3>
            <p class="text-xs text-gray-500">When stock is delivered, take a photo of the supplier's receipt. The owner checks that <b>Added</b> matches the receipt.</p>
        </div>
        @php
            $addedToday = $items->sum('added_qty');
        @endphp
        @if($addedToday > 0)
            <span class="px-3 py-1 rounded-full text-xs font-semibold {{ $sheet->receipts->isEmpty() ? 'bg-red-100 text-red-700' : 'bg-green-100 text-green-700' }}">
                {{ $addedToday }} bottle(s) added · {{ $sheet->receipts->count() }} receipt(s)
            </span>
        @endif
    </div>

    @if($sheet->receipts->isNotEmpty())
        <div class="grid grid-cols-2 sm:grid-cols-3 md:grid-cols-4 lg:grid-cols-6 gap-3 mb-4">
            @foreach($sheet->receipts as $receipt)
                <div class="rounded-lg border border-gray-200 dark:border-gray-700 overflow-hidden bg-gray-50 dark:bg-gray-900">
                    <a href="{{ route('daily-sheets.receipts.show', [$sheet, $receipt]) }}" target="_blank" class="block aspect-[3/4] bg-gray-100 dark:bg-gray-800">
                        @if($receipt->isImage())
                            <img src="{{ route('daily-sheets.receipts.show', [$sheet, $receipt]) }}" alt="Receipt" class="w-full h-full object-cover" loading="lazy">
                        @else
                            <span class="flex h-full items-center justify-center text-gray-400"><i class="fas fa-file-pdf text-4xl"></i></span>
                        @endif
                    </a>
                    <div class="p-2 text-xs text-gray-600 dark:text-gray-300">
                        <p class="font-semibold truncate">{{ $receipt->supplier ?: 'Receipt' }}@if($receipt->amount) · {{ number_format($receipt->amount, 0) }}@endif</p>
                        @if($receipt->note)<p class="truncate">{{ $receipt->note }}</p>@endif
                        <p class="text-gray-400">{{ $receipt->uploader->name ?? '' }} · {{ $receipt->created_at->format('H:i') }}</p>
                        @if($open)
                            <form method="POST" action="{{ route('daily-sheets.receipts.destroy', [$sheet, $receipt]) }}" onsubmit="return confirm('Remove this receipt?')">
                                @csrf @method('DELETE')
                                <button class="text-red-500 hover:text-red-700 mt-1"><i class="fas fa-trash mr-1"></i>Remove</button>
                            </form>
                        @endif
                    </div>
                </div>
            @endforeach
        </div>
    @endif

    @if($open)
        <form method="POST" action="{{ route('daily-sheets.receipts.store', $sheet) }}" enctype="multipart/form-data" class="grid grid-cols-1 md:grid-cols-5 gap-2 items-end">
            @csrf
            <div class="md:col-span-2">
                <label class="text-xs text-gray-500">Photo of receipt</label>
                <input type="file" name="photo" accept="image/*,application/pdf" capture="environment" required
                       class="block w-full text-sm text-gray-700 dark:text-gray-200 file:mr-3 file:py-2 file:px-3 file:rounded-lg file:border-0 file:bg-amber-500 file:text-white hover:file:bg-amber-600">
            </div>
            <div>
                <label class="text-xs text-gray-500">Supplier</label>
                <input type="text" name="supplier" placeholder="e.g. Carrods" class="{{ $input }}">
            </div>
            <div>
                <label class="text-xs text-gray-500">Receipt total (KSh)</label>
                <input type="number" step="0.01" min="0" name="amount" placeholder="Optional" class="{{ $input }}">
            </div>
            <button class="bg-amber-500 hover:bg-amber-600 text-white font-medium py-2 px-4 rounded-lg shadow"><i class="fas fa-camera mr-2"></i>Upload receipt</button>
        </form>
    @elseif($sheet->receipts->isEmpty())
        <p class="text-sm text-gray-500">No receipts were uploaded for this day.</p>
    @endif
</div>

<div class="grid grid-cols-1 lg:grid-cols-3 gap-6 mb-6">
    {{-- Expenses --}}
    <div class="{{ $card }} p-5">
        <h3 class="text-lg font-semibold text-gray-800 dark:text-white mb-3">Expenses</h3>
        <ul class="divide-y divide-gray-100 dark:divide-gray-700 mb-4 text-sm">
            @forelse($sheet->expenses as $expense)
                <li class="py-2 flex items-center justify-between gap-2">
                    <span class="text-gray-700 dark:text-gray-300">
                        {{ $expense->category_label }}@if($expense->description) — {{ $expense->description }}@endif
                        @if($expense->paid_from === 'owner')<span class="text-xs text-gray-400">(paid by owner)</span>@endif
                    </span>
                    <span class="flex items-center gap-2 font-medium">{{ number_format($expense->amount, 0) }}
                        @if($open)
                            <form method="POST" action="{{ route('daily-sheets.expenses.destroy', [$sheet, $expense]) }}">@csrf @method('DELETE')
                                <button class="text-red-500 hover:text-red-700" title="Remove"><i class="fas fa-times"></i></button>
                            </form>
                        @endif
                    </span>
                </li>
            @empty
                <li class="py-2 text-gray-500">No expenses recorded.</li>
            @endforelse
        </ul>
        @if($open)
            <form method="POST" action="{{ route('daily-sheets.expenses.store', $sheet) }}" class="space-y-2">
                @csrf
                <select name="category" class="{{ $input }}" required>
                    @foreach($expenseCategories as $key => $label)<option value="{{ $key }}">{{ $label }}</option>@endforeach
                </select>
                <input type="text" name="description" placeholder="What for? (optional)" class="{{ $input }}">
                <div class="flex gap-2">
                    <input type="number" step="0.01" min="1" name="amount" placeholder="Amount" class="{{ $input }}" required>
                    <select name="paid_from" class="{{ $input }}">
                        <option value="takings">From today's money</option>
                        <option value="owner">Paid by owner</option>
                    </select>
                </div>
                <button class="w-full bg-gray-800 hover:bg-gray-900 text-white py-2 rounded-lg text-sm">Add expense</button>
            </form>
        @endif
    </div>

    {{-- Credit / debts --}}
    <div class="{{ $card }} p-5" id="credit-card">
        <h3 class="text-lg font-semibold text-gray-800 dark:text-white mb-3">Credit (debts)</h3>
        <ul class="divide-y divide-gray-100 dark:divide-gray-700 mb-4 text-sm">
            @forelse($sheet->creditTransactions as $credit)
                <li class="py-2 flex items-center justify-between gap-2">
                    <span class="text-gray-700 dark:text-gray-300">
                        <span class="px-1.5 py-0.5 text-xs rounded {{ $credit->type === 'credit' ? 'bg-orange-100 text-orange-800' : 'bg-green-100 text-green-800' }}">{{ $credit->type === 'credit' ? 'Took on credit' : 'Paid debt' }}</span>
                        {{ $credit->customer->name ?? '—' }}@if($credit->note) — {{ $credit->note }}@endif
                    </span>
                    <span class="flex items-center gap-2 font-medium">{{ number_format($credit->amount, 0) }}
                        @if($open && ! $credit->sale_id)
                            <form method="POST" action="{{ route('daily-sheets.credit.destroy', [$sheet, $credit]) }}">@csrf @method('DELETE')
                                <button class="text-red-500 hover:text-red-700" title="Remove"><i class="fas fa-times"></i></button>
                            </form>
                        @endif
                    </span>
                </li>
            @empty
                <li class="py-2 text-gray-500">No credit today.</li>
            @endforelse
        </ul>
        @if($open)
            <form method="POST" action="{{ route('daily-sheets.credit.store', $sheet) }}" class="space-y-2">
                @csrf
                <select name="type" class="{{ $input }}">
                    <option value="credit">Customer took drinks on credit</option>
                    <option value="payment">Customer paid an old debt</option>
                </select>
                <div id="existing-customer">
                    <select name="customer_id" class="{{ $input }}">
                        <option value="">Choose customer…</option>
                        @foreach($customers as $c)<option value="{{ $c->id }}">{{ $c->name }}{{ $c->phone ? ' (' . $c->phone . ')' : '' }}</option>@endforeach
                    </select>
                </div>
                <div id="new-customer" class="hidden">
                    <div class="flex gap-2">
                        <input type="text" name="new_customer_name" placeholder="New customer name" class="{{ $input }}">
                        <input type="text" name="new_customer_phone" placeholder="Phone" class="{{ $input }}">
                    </div>
                </div>
                <button type="button" id="toggle-customer" class="text-xs text-brand-600 hover:underline">+ New customer</button>
                <div class="flex gap-2">
                    <input type="number" step="0.01" min="1" name="amount" placeholder="Amount" class="{{ $input }}" required>
                    <input type="text" name="note" placeholder="Note (optional)" class="{{ $input }}">
                </div>
                <button class="w-full bg-gray-800 hover:bg-gray-900 text-white py-2 rounded-lg text-sm">Record</button>
            </form>
        @endif
    </div>

    {{-- Cash-up --}}
    <div class="{{ $card }} p-5">
        <h3 class="text-lg font-semibold text-gray-800 dark:text-white mb-3">Cash-up</h3>
        <dl class="text-sm space-y-1 mb-4">
            <div class="flex justify-between"><dt class="text-gray-600 dark:text-gray-300">Sales</dt><dd>{{ number_format($sheet->total_sales, 2) }}</dd></div>
            <div class="flex justify-between"><dt class="text-gray-600 dark:text-gray-300">+ Old debts paid today</dt><dd>{{ number_format($sheet->credit_received, 2) }}</dd></div>
            <div class="flex justify-between"><dt class="text-gray-600 dark:text-gray-300">− Drinks given on credit</dt><dd>{{ number_format($sheet->credit_given, 2) }}</dd></div>
            @if((float) $sheet->card_sales > 0)<div class="flex justify-between"><dt class="text-gray-600 dark:text-gray-300">− Paid by card</dt><dd>{{ number_format($sheet->card_sales, 2) }}</dd></div>@endif
            <div class="flex justify-between"><dt class="text-gray-600 dark:text-gray-300">− Expenses paid from takings</dt><dd>{{ number_format($sheet->expenses()->where('paid_from', 'takings')->sum('amount'), 2) }}</dd></div>
            <div class="flex justify-between font-semibold border-t border-gray-200 dark:border-gray-700 pt-1"><dt>Expected money</dt><dd>{{ number_format($sheet->expected_money, 2) }}</dd></div>
            <div class="flex justify-between"><dt class="text-gray-600 dark:text-gray-300">Counted (till + cash)</dt><dd>{{ number_format($sheet->counted_money, 2) }}</dd></div>
            @if($sheet->till_amount === null && $sheet->cash_amount === null)
                <div class="flex justify-between text-gray-400 italic"><dt>Short / over</dt><dd>enter till &amp; cash</dd></div>
            @else
                <div class="flex justify-between font-bold {{ $sheet->shortage > 0 ? 'text-red-600' : ($sheet->shortage < 0 ? 'text-sky-600' : 'text-green-600') }}">
                    <dt>{{ $sheet->shortage > 0 ? 'Short' : ($sheet->shortage < 0 ? 'Over' : 'Balanced') }}</dt><dd>{{ number_format(abs($sheet->shortage), 2) }}</dd>
                </div>
            @endif
        </dl>
        @if($tillMoney->isNotEmpty())
            <p class="mb-3 rounded-lg bg-emerald-50 text-emerald-900 dark:bg-emerald-900/30 dark:text-emerald-100 p-3 text-sm">Sold at the Till today: M-Pesa <b>{{ number_format($tillMoney['mobile_money'] ?? 0) }}</b>, cash <b>{{ number_format($tillMoney['cash'] ?? 0) }}</b>. Still count the real money.</p>
        @endif
        <form method="POST" action="{{ route('daily-sheets.cashup', $sheet) }}" class="space-y-2">
            @csrf
            <div class="flex gap-2">
                <div class="flex-1">
                    <label class="text-xs text-gray-500">Till (M-Pesa)</label>
                    <input type="number" step="0.01" min="0" name="till_amount" value="{{ $sheet->till_amount }}" class="{{ $input }}" {{ $open ? '' : 'disabled' }}>
                </div>
                <div class="flex-1">
                    <label class="text-xs text-gray-500">Cash</label>
                    <input type="number" step="0.01" min="0" name="cash_amount" value="{{ $sheet->cash_amount }}" class="{{ $input }}" {{ $open ? '' : 'disabled' }}>
                </div>
            </div>
            <textarea name="shortage_reason" rows="2" placeholder="Reason if money is short or over" class="{{ $input }}" {{ $open ? '' : 'disabled' }}>{{ $sheet->shortage_reason }}</textarea>
            <textarea name="notes" rows="2" placeholder="Other notes for the owner" class="{{ $input }}" {{ $open ? '' : 'disabled' }}>{{ $sheet->notes }}</textarea>
            @if($open)
                <button class="w-full bg-brand-600 hover:bg-brand-700 text-white py-2 rounded-lg text-sm">Save cash-up</button>
            @endif
        </form>
    </div>
</div>

{{-- Close / reopen --}}
<div class="{{ $card }} p-5 flex flex-wrap items-center justify-between gap-4">
    @if($open)
        <p class="text-sm text-gray-600 dark:text-gray-300">When sales and the cash-up are saved, click <b>Complete day</b>. The day is locked and {{ $sheet->sheet_date->copy()->addDay()->format('D d M') }} opens with today's closing stock.</p>
        <form method="POST" action="{{ route('daily-sheets.close', $sheet) }}" onsubmit="return confirm('Complete {{ $sheet->sheet_date->format('D d M Y') }}? It will be locked and the next day will open.')">
            @csrf
            <button class="bg-green-600 hover:bg-green-700 text-white font-medium py-3 px-6 rounded-lg shadow {{ count($problems) ? 'opacity-60' : '' }}">
                <i class="fas fa-check-circle mr-2"></i>Complete day
            </button>
        </form>
    @else
        <p class="text-sm text-gray-600 dark:text-gray-300"><i class="fas fa-lock mr-1"></i>This day is closed and locked.</p>
        @if(auth()->user()->role === 'admin')
            <form method="POST" action="{{ route('daily-sheets.reopen', $sheet) }}" onsubmit="return confirm('Reopen this day to correct it?')">
                @csrf
                <button class="bg-gray-200 hover:bg-gray-300 dark:bg-gray-700 dark:text-white py-2 px-4 rounded-lg text-sm">Reopen (admin)</button>
            </form>
        @endif
    @endif
</div>
@endsection

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', function () {
    const rows = Array.from(document.querySelectorAll('.stock-row'));
    const fmt = n => n.toLocaleString('en-KE', { maximumFractionDigits: 0 });
    const val = el => el ? (parseInt(el.value) || 0) : 0;

    function recalc() {
        let total = 0;
        rows.forEach(row => {
            const opening = parseInt(row.dataset.opening) || 0;
            const price = parseFloat(row.dataset.price) || 0;
            const added = val(row.querySelector('.added'));
            const soldIn = row.querySelector('.sold-in');
            const typed = val(soldIn);
            const sold = typed + (parseInt(row.dataset.till) || 0);
            const money = typed * price + (parseFloat(row.dataset.tillAmount) || 0);
            const closing = opening + added - sold;

            const closingCell = row.querySelector('.closing');
            closingCell.textContent = closing;
            closingCell.classList.toggle('text-red-600', closing < 0);
            soldIn.classList.toggle('border-red-500', closing < 0);

            const counted = row.querySelector('.counted');
            const variance = row.querySelector('.variance');
            if (counted && variance) {
                if (counted.value === '') {
                    variance.textContent = '—';
                    variance.className = 'variance px-3 py-2 text-right font-semibold text-gray-400';
                } else {
                    const v = (parseInt(counted.value) || 0) - closing;
                    variance.textContent = v > 0 ? '+' + v : v;
                    variance.className = 'variance px-3 py-2 text-right font-semibold ' + (v < 0 ? 'text-red-600' : (v > 0 ? 'text-brand-600' : 'text-green-600'));
                }
            }

            row.querySelector('.amount').textContent = sold ? fmt(money) : '';
            total += money;
        });
        const totalCell = document.getElementById('total-amount');
        if (totalCell) totalCell.textContent = fmt(total);
    }

    const filter = document.getElementById('filter');
    const inStock = document.getElementById('in-stock-only');
    function applyFilter() {
        const q = (filter?.value || '').toLowerCase();
        rows.forEach(r => {
            const opening = parseInt(r.dataset.opening) || 0;
            const busy = opening > 0 || val(r.querySelector('.added')) > 0 || val(r.querySelector('.sold-in')) > 0;
            const show = r.dataset.name.includes(q) && (!inStock?.checked || busy || q.length > 0);
            r.style.display = show ? '' : 'none';
        });
    }

    document.querySelectorAll('.added, .sold-in, .counted').forEach(i => i.addEventListener('input', recalc));
    filter?.addEventListener('input', applyFilter);
    inStock?.addEventListener('change', applyFilter);
    recalc();
    applyFilter();

    // Credit: switch between an existing customer and a new one (works without internet)
    const toggleBtn = document.getElementById('toggle-customer');
    toggleBtn?.addEventListener('click', () => {
        const existing = document.getElementById('existing-customer');
        const fresh = document.getElementById('new-customer');
        const showNew = fresh.classList.contains('hidden');
        fresh.classList.toggle('hidden', !showNew);
        existing.classList.toggle('hidden', showNew);
        existing.querySelectorAll('select').forEach(s => s.disabled = showNew);
        fresh.querySelectorAll('input').forEach(i => i.disabled = !showNew);
        toggleBtn.textContent = showNew ? 'Pick an existing customer' : '+ New customer';
    });
    document.querySelectorAll('#new-customer input').forEach(i => i.disabled = true);

    // Shrink phone photos before upload (keeps them under PHP's upload limit and saves space).
    const photo = document.querySelector('input[name="photo"]');
    photo?.addEventListener('change', async () => {
        const file = photo.files[0];
        if (!file || !file.type.startsWith('image/') || file.size < 900 * 1024) return;
        try {
            const img = await createImageBitmap(file);
            const scale = Math.min(1, 1600 / Math.max(img.width, img.height));
            const canvas = document.createElement('canvas');
            canvas.width = Math.round(img.width * scale);
            canvas.height = Math.round(img.height * scale);
            canvas.getContext('2d').drawImage(img, 0, 0, canvas.width, canvas.height);
            const blob = await new Promise(r => canvas.toBlob(r, 'image/jpeg', 0.8));
            const dt = new DataTransfer();
            dt.items.add(new File([blob], (file.name.replace(/\.[^.]+$/, '') || 'receipt') + '.jpg', { type: 'image/jpeg' }));
            photo.files = dt.files;
        } catch (e) { /* keep the original file */ }
    });
});
</script>
@endpush
