@extends('layouts.app')

@section('title', 'Customer Debts - Liquor Management System')
@section('page-title', 'Customer Debts')
@section('page-subtitle', 'Who owes money, from drinks taken on credit')

@section('content')
@php $card = 'bg-white dark:bg-gray-900 rounded-2xl shadow-sm ring-1 ring-gray-200/70 dark:ring-gray-800'; @endphp

<div class="grid grid-cols-1 md:grid-cols-3 gap-4 mb-6">
    <div class="{{ $card }} p-4">
        <p class="text-sm text-gray-500 dark:text-gray-400">Total owed to the bar</p>
        <p class="text-2xl font-bold text-red-600">KSh {{ number_format($totalOwed, 0) }}</p>
    </div>
    <div class="{{ $card }} p-4">
        <p class="text-sm text-gray-500 dark:text-gray-400">Customers who owe</p>
        <p class="text-2xl font-bold text-gray-800 dark:text-white">{{ $customers->where('balance', '>', 0)->count() }}</p>
    </div>
    <form method="GET" class="{{ $card }} p-4 flex items-center gap-2">
        <input type="text" name="search" value="{{ request('search') }}" placeholder="Search name..."
               class="flex-1 rounded-lg border-gray-300 dark:border-gray-600 dark:bg-gray-700 dark:text-white shadow-sm">
        <button class="bg-brand-600 hover:bg-brand-700 text-white py-2 px-4 rounded-lg">Search</button>
    </form>
</div>

<div class="{{ $card }} overflow-x-auto">
    <table class="w-full text-sm text-left">
        <thead class="text-xs uppercase bg-gray-50 dark:bg-gray-700 text-gray-600 dark:text-gray-300">
            <tr>
                <th class="px-4 py-3">Customer</th>
                <th class="px-4 py-3">Phone</th>
                <th class="px-4 py-3 text-right">Took on credit</th>
                <th class="px-4 py-3 text-right">Paid back</th>
                <th class="px-4 py-3 text-right">Still owes</th>
                <th class="px-4 py-3">Last activity</th>
                <th class="px-4 py-3"></th>
            </tr>
        </thead>
        <tbody>
            @forelse($customers as $c)
                <tr class="border-b border-gray-100 dark:border-gray-700">
                    <td class="px-4 py-3 font-medium text-gray-800 dark:text-white">{{ $c->name }}</td>
                    <td class="px-4 py-3 text-gray-600 dark:text-gray-300">{{ $c->phone ?? '—' }}</td>
                    <td class="px-4 py-3 text-right">{{ number_format($c->credit_total, 0) }}</td>
                    <td class="px-4 py-3 text-right">{{ number_format($c->paid_total, 0) }}</td>
                    <td class="px-4 py-3 text-right font-bold {{ $c->balance > 0 ? 'text-red-600' : 'text-green-600' }}">{{ number_format($c->balance, 0) }}</td>
                    <td class="px-4 py-3 text-gray-600 dark:text-gray-300">{{ $c->last_activity ? \Carbon\Carbon::parse($c->last_activity)->format('d M Y') : '—' }}</td>
                    <td class="px-4 py-3 text-right"><a href="{{ route('credit.show', $c) }}" class="text-brand-600 hover:underline">History</a></td>
                </tr>
            @empty
                <tr><td colspan="7" class="px-4 py-8 text-center text-gray-500">No debts recorded yet. Record credit from the daily sheet.</td></tr>
            @endforelse
        </tbody>
    </table>
</div>
@endsection
