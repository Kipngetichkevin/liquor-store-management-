@extends('layouts.app')

@section('title', $customer->name . ' - Debt History')
@section('page-title', $customer->name . ' — debt history')
@section('page-subtitle', ($customer->phone ? $customer->phone . ' · ' : '') . 'Still owes KSh ' . number_format($balance, 2))

@section('content')
<div class="mb-4"><a href="{{ route('credit.index') }}" class="text-sm text-brand-600 hover:underline"><i class="fas fa-arrow-left mr-1"></i>All debts</a></div>

<div class="bg-white dark:bg-gray-800 rounded-xl shadow border border-gray-200 dark:border-gray-700 overflow-x-auto">
    <table class="w-full text-sm text-left">
        <thead class="text-xs uppercase bg-gray-50 dark:bg-gray-700 text-gray-600 dark:text-gray-300">
            <tr>
                <th class="px-4 py-3">Date</th>
                <th class="px-4 py-3">Type</th>
                <th class="px-4 py-3 text-right">Amount</th>
                <th class="px-4 py-3">Note</th>
                <th class="px-4 py-3">Recorded by</th>
                <th class="px-4 py-3"></th>
            </tr>
        </thead>
        <tbody>
            @forelse($transactions as $t)
                <tr class="border-b border-gray-100 dark:border-gray-700">
                    <td class="px-4 py-3">{{ $t->transaction_date->format('d M Y') }}</td>
                    <td class="px-4 py-3">
                        <span class="px-2 py-1 text-xs rounded-full {{ $t->type === 'credit' ? 'bg-orange-100 text-orange-800' : 'bg-green-100 text-green-800' }}">
                            {{ $t->type === 'credit' ? 'Took on credit' : 'Paid back' }}
                        </span>
                    </td>
                    <td class="px-4 py-3 text-right font-medium">{{ number_format($t->amount, 0) }}</td>
                    <td class="px-4 py-3 text-gray-600 dark:text-gray-300">{{ $t->note ?? '—' }}</td>
                    <td class="px-4 py-3 text-gray-600 dark:text-gray-300">{{ $t->recorder->name ?? '—' }}</td>
                    <td class="px-4 py-3 text-right">
                        @if($t->sheet)<a href="{{ route('daily-sheets.show', $t->sheet) }}" class="text-brand-600 hover:underline">Day sheet</a>@endif
                    </td>
                </tr>
            @empty
                <tr><td colspan="6" class="px-4 py-8 text-center text-gray-500">No entries.</td></tr>
            @endforelse
        </tbody>
    </table>
</div>
@endsection
