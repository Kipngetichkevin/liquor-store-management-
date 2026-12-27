@extends('layouts.app')

@section('title', 'Daily Stock Sheets - Liquor Management System')
@section('page-title', 'Daily Stock Sheets')
@section('page-subtitle', 'Open the day, count stock at closing and cash up')

@section('content')
@php
    $seeProfit = in_array(auth()->user()->role, ['admin', 'manager']);
    $card = 'bg-white dark:bg-gray-900 rounded-2xl shadow-sm ring-1 ring-gray-200/70 dark:ring-gray-800';
    $input = 'rounded-lg border-gray-300 dark:border-gray-600 dark:bg-gray-700 dark:text-white shadow-sm focus:border-brand-500 focus:ring-brand-500';
@endphp

@if($errors->any())
    <div class="mb-6 p-4 bg-red-100 border border-red-300 text-red-700 rounded-lg">
        @foreach($errors->all() as $error)<p>{{ $error }}</p>@endforeach
    </div>
@endif

@if($seeProfit && $missingDates->isNotEmpty())
    <div class="mb-6 p-4 bg-yellow-50 border border-yellow-300 text-yellow-800 rounded-lg">
        <p class="font-semibold"><i class="fas fa-exclamation-triangle mr-2"></i>{{ $missingDates->count() }} day(s) have no stock sheet</p>
        <p class="text-sm mt-1">{{ $missingDates->map(fn ($d) => $d->format('D d M'))->implode(', ') }}</p>
    </div>
@endif

<div class="grid grid-cols-1 lg:grid-cols-3 gap-6 mb-6">
    <div class="{{ $card }} p-6">
        @if($openSheet)
            <h3 class="text-lg font-semibold text-gray-800 dark:text-white mb-2">Day in progress</h3>
            <p class="text-gray-600 dark:text-gray-300 mb-4">{{ $openSheet->sheet_date->format('l, d M Y') }} is still open.</p>
            <a href="{{ route('daily-sheets.show', $openSheet) }}" class="inline-block bg-brand-600 hover:bg-brand-700 text-white font-medium py-2 px-4 rounded-lg shadow">
                <i class="fas fa-clipboard-list mr-2"></i>Continue this day
            </a>
        @else
            <h3 class="text-lg font-semibold text-gray-800 dark:text-white mb-4">Open a new day</h3>
            <form method="POST" action="{{ route('daily-sheets.store') }}" class="space-y-3">
                @csrf
                <label class="block text-sm font-medium text-gray-700 dark:text-gray-300">Date</label>
                <input type="date" name="sheet_date" value="{{ now()->toDateString() }}" max="{{ now()->toDateString() }}" class="w-full {{ $input }}">
                <button type="submit" class="w-full bg-green-600 hover:bg-green-700 text-white font-medium py-2 px-4 rounded-lg shadow">
                    <i class="fas fa-door-open mr-2"></i>Open day
                </button>
            </form>
            <p class="text-xs text-gray-500 mt-3">Opening stock is filled in automatically from the last closed day.</p>
        @endif
    </div>

    @if($seeProfit)
    <div class="lg:col-span-2 grid grid-cols-2 md:grid-cols-3 gap-4">
        @foreach(array_filter([
            ['Sales', $summary['sales'], 'text-gray-800 dark:text-white'],
            ['Gross profit', $summary['gross_profit'], 'text-gray-800 dark:text-white'],
            ['Expenses', $summary['expenses'], 'text-gray-800 dark:text-white'],
            ['Net profit', $summary['net_profit'], 'text-green-700 dark:text-green-400'],
            ['Shortages', $summary['shortage'], $summary['shortage'] > 0 ? 'text-red-600' : 'text-gray-800 dark:text-white'],
            ['Days closed', null, 'text-gray-800 dark:text-white'],
        ], fn ($c) => $seeProfit || ! str_contains($c[0], 'profit')) as [$label, $value, $class])
            <div class="{{ $card }} p-4">
                <p class="text-sm text-gray-500 dark:text-gray-400">{{ $label }}</p>
                <p class="text-xl font-bold {{ $class }}">
                    {{ $value === null ? $summary['days'] : 'KSh ' . number_format($value, 0) }}
                </p>
            </div>
        @endforeach
    </div>
    @endif
</div>

@if($seeProfit)
<div class="{{ $card }}">
    <div class="flex items-center justify-between p-4 border-b border-gray-200 dark:border-gray-700">
        <h3 class="text-lg font-semibold text-gray-800 dark:text-white">{{ $month->format('F Y') }}</h3>
        <form method="GET" class="flex items-center gap-2">
            <input type="month" name="month" value="{{ $month->format('Y-m') }}" class="{{ $input }}">
            <button class="bg-gray-200 hover:bg-gray-300 dark:bg-gray-700 dark:text-white py-2 px-3 rounded-lg">Show</button>
        </form>
    </div>
    <div class="overflow-x-auto">
        <table class="w-full text-sm text-left">
            <thead class="text-xs uppercase bg-gray-50 dark:bg-gray-700 text-gray-600 dark:text-gray-300">
                <tr>
                    <th class="px-4 py-3">Date</th>
                    <th class="px-4 py-3">Attendant</th>
                    <th class="px-4 py-3 text-right">Sales</th>
                    @if($seeProfit)<th class="px-4 py-3 text-right">Profit</th>@endif
                    <th class="px-4 py-3 text-right">Expenses</th>
                    <th class="px-4 py-3 text-right">Short / over</th>
                    <th class="px-4 py-3">Status</th>
                    <th class="px-4 py-3"></th>
                </tr>
            </thead>
            <tbody>
                @forelse($sheets as $sheet)
                    <tr class="border-b border-gray-100 dark:border-gray-700">
                        <td class="px-4 py-3 font-medium text-gray-800 dark:text-white">{{ $sheet->sheet_date->format('D d M') }}</td>
                        <td class="px-4 py-3 text-gray-600 dark:text-gray-300">{{ $sheet->attendant->name ?? '—' }}</td>
                        <td class="px-4 py-3 text-right">{{ number_format($sheet->total_sales, 0) }}</td>
                        @if($seeProfit)<td class="px-4 py-3 text-right">{{ number_format($sheet->gross_profit, 0) }}</td>@endif
                        <td class="px-4 py-3 text-right">{{ number_format($sheet->expenses_total, 0) }}</td>
                        <td class="px-4 py-3 text-right font-semibold {{ $sheet->shortage > 0 ? 'text-red-600' : ($sheet->shortage < 0 ? 'text-brand-600' : 'text-green-600') }}">
                            @if($sheet->isClosed())
                                {{ $sheet->shortage > 0 ? 'Short ' : ($sheet->shortage < 0 ? 'Over ' : '') }}{{ number_format(abs($sheet->shortage), 0) }}
                            @else
                                —
                            @endif
                        </td>
                        <td class="px-4 py-3">
                            <span class="px-2 py-1 text-xs rounded-full {{ $sheet->isClosed() ? 'bg-green-100 text-green-800' : 'bg-yellow-100 text-yellow-800' }}">{{ ucfirst($sheet->status) }}</span>
                        </td>
                        <td class="px-4 py-3 text-right">
                            <a href="{{ route('daily-sheets.show', $sheet) }}" class="text-brand-600 hover:underline">View</a>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="8" class="px-4 py-8 text-center text-gray-500">No sheets for this month yet.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
@endif
@endsection
