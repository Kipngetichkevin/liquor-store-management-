@extends('layouts.app')

@section('title', 'Dashboard - Liquor Management System')
@section('page-title', 'Good ' . (now()->hour < 12 ? 'morning' : (now()->hour < 17 ? 'afternoon' : 'evening')) . ', ' . explode(' ', auth()->user()->name)[0])
@section('page-subtitle', 'Here is how ' . App\Models\Setting::shop() . ' is doing in ' . $month->format('F Y') . '.')

@section('content')
@php
    $card = 'bg-white dark:bg-gray-900 rounded-2xl shadow-sm ring-1 ring-gray-200/70 dark:ring-gray-800';
    $ksh = fn ($v) => 'KSh ' . number_format((float) $v, 0);
    $maxSales = max(1, $chart->max('sales') ?? 1);
    $maxCat = max(1, $byCategory->max('revenue') ?? 1);
    $catColors = ['bg-brand-600', 'bg-gold-500', 'bg-brand-400', 'bg-amber-700', 'bg-rose-400', 'bg-fuchsia-700', 'bg-orange-400', 'bg-pink-300', 'bg-stone-400', 'bg-violet-500', 'bg-gray-400'];
@endphp

{{-- Month switcher --}}
<form method="GET" class="flex justify-end -mt-14 mb-6">
    <input type="month" name="month" value="{{ $month->format('Y-m') }}" onchange="this.form.submit()"
           class="rounded-lg border-gray-300 dark:border-gray-700 text-sm shadow-sm">
</form>

{{-- Today + KPIs --}}
<div class="grid grid-cols-1 xl:grid-cols-4 gap-5 mb-6">
    <div class="relative overflow-hidden rounded-2xl p-6 text-white bg-gradient-to-br from-brand-600 via-brand-800 to-brand-950 shadow-lg">
        <div class="absolute -right-10 -top-10 w-40 h-40 rounded-full bg-gold-400/20 blur-2xl"></div>
        <p class="text-sm text-brand-200">Current day</p>
        @if($openSheet)
            <p class="text-2xl font-bold mt-1">{{ $openSheet->sheet_date->format('l, d M') }}</p>
            <p class="text-sm text-brand-100 mt-1"><i class="fas fa-user mr-1"></i>{{ $openSheet->attendant->name ?? '—' }} · sales so far {{ $ksh($openSheet->total_sales) }}</p>
            <a href="{{ route('daily-sheets.show', $openSheet) }}" class="relative inline-flex items-center gap-2 mt-5 px-4 py-2 rounded-lg bg-gold-400 text-brand-950 font-semibold hover:bg-gold-300">
                Open sheet <i class="fas fa-arrow-right"></i>
            </a>
        @else
            <p class="text-2xl font-bold mt-1">No day open</p>
            <a href="{{ route('daily-sheets.index') }}" class="relative inline-flex items-center gap-2 mt-5 px-4 py-2 rounded-lg bg-gold-400 text-brand-950 font-semibold hover:bg-gold-300">
                Open today <i class="fas fa-arrow-right"></i>
            </a>
        @endif
    </div>

    @foreach([
        ['Sales', $kpis['sales'], 'fa-sack-dollar', 'text-brand-600 bg-brand-50 dark:bg-brand-900/40', $kpis['days'] . ' days · avg ' . $ksh($kpis['avg_day']) . '/day'],
        ['Gross profit', $kpis['gross_profit'], 'fa-arrow-trend-up', 'text-emerald-600 bg-emerald-50 dark:bg-emerald-900/30', $kpis['margin'] . '% margin on sales'],
        ['Net profit', $kpis['net_profit'], 'fa-wallet', 'text-gold-600 bg-amber-50 dark:bg-amber-900/30', 'after ' . $ksh($kpis['expenses']) . ' expenses'],
    ] as [$label, $value, $icon, $iconClass, $hint])
        <div class="{{ $card }} p-6">
            <div class="flex items-center justify-between">
                <p class="text-sm font-medium text-gray-500 dark:text-gray-400">{{ $label }}</p>
                <span class="w-10 h-10 rounded-xl flex items-center justify-center {{ $iconClass }}"><i class="fas {{ $icon }}"></i></span>
            </div>
            <p class="mt-3 text-3xl font-extrabold tracking-tight text-gray-900 dark:text-white">{{ $ksh($value) }}</p>
            <p class="mt-1 text-sm text-gray-500 dark:text-gray-400">{{ $hint }}</p>
        </div>
    @endforeach
</div>

{{-- Chart + categories --}}
<div class="grid grid-cols-1 xl:grid-cols-3 gap-5 mb-6">
    <div class="{{ $card }} p-6 xl:col-span-2">
        <div class="flex flex-wrap items-center justify-between gap-3 mb-6">
            <div>
                <h3 class="text-lg font-bold text-gray-900 dark:text-white">Daily sales &amp; profit</h3>
                <p class="text-sm text-gray-500">From the completed stock sheets</p>
            </div>
            <div class="flex items-center gap-4 text-xs text-gray-500">
                <span class="flex items-center gap-1.5"><span class="w-3 h-3 rounded-sm bg-brand-600"></span>Sales</span>
                <span class="flex items-center gap-1.5"><span class="w-3 h-3 rounded-sm bg-gold-400"></span>Profit</span>
                <span class="flex items-center gap-1.5"><span class="w-2 h-2 rounded-full bg-red-500"></span>Money short</span>
            </div>
        </div>
        @if($chart->isEmpty())
            <p class="text-gray-500 py-16 text-center">No completed days in {{ $month->format('F') }} yet.</p>
        @else
            <div class="flex items-end gap-1.5 h-64 border-b border-gray-200 dark:border-gray-800">
                @foreach($chart as $d)
                    <div class="group relative flex-1 h-full flex flex-col justify-end items-center">
                        <div class="absolute bottom-full mb-2 hidden group-hover:block z-10 whitespace-nowrap rounded-lg bg-gray-900 text-white text-xs px-3 py-2 shadow-lg">
                            <p class="font-semibold">{{ $d['date'] }}</p>
                            <p>Sales {{ $ksh($d['sales']) }}</p>
                            <p>Profit {{ $ksh($d['profit']) }}</p>
                            @if($d['shortage'] > 0)<p class="text-red-300">Short {{ $ksh($d['shortage']) }}</p>@endif
                        </div>
                        @if($d['shortage'] > 0)<span class="w-2 h-2 rounded-full bg-red-500 mb-1"></span>@endif
                        <div class="relative w-full rounded-t-md bg-brand-600 group-hover:bg-brand-500 transition" style="height: {{ max(2, $d['sales'] / $maxSales * 100) }}%">
                            <div class="absolute bottom-0 inset-x-0 rounded-t-md bg-gold-400" style="height: {{ $d['sales'] > 0 ? max(0, $d['profit'] / $d['sales'] * 100) : 0 }}%"></div>
                        </div>
                    </div>
                @endforeach
            </div>
            <div class="flex gap-1.5 mt-2">
                @foreach($chart as $d)
                    <span class="flex-1 text-center text-[10px] text-gray-400">{{ $d['label'] }}</span>
                @endforeach
            </div>
            @if($kpis['best_day'])
                <p class="mt-4 text-sm text-gray-500"><i class="fas fa-trophy text-gold-500 mr-1"></i>Best day: <b class="text-gray-800 dark:text-gray-200">{{ $kpis['best_day']->sheet_date->format('l d M') }}</b> with {{ $ksh($kpis['best_day']->total_sales) }}</p>
            @endif
        @endif
    </div>

    <div class="{{ $card }} p-6">
        <h3 class="text-lg font-bold text-gray-900 dark:text-white">Sales by category</h3>
        <p class="text-sm text-gray-500 mb-5">What customers buy most</p>
        <div class="space-y-3">
            @forelse($byCategory as $i => $c)
                <div>
                    <div class="flex justify-between text-sm mb-1">
                        <span class="font-medium text-gray-700 dark:text-gray-300">{{ $c->name }}</span>
                        <span class="text-gray-500">{{ $ksh($c->revenue) }}</span>
                    </div>
                    <div class="h-2.5 rounded-full bg-gray-100 dark:bg-gray-800 overflow-hidden">
                        <div class="h-full rounded-full {{ $catColors[$i % count($catColors)] }}" style="width: {{ $c->revenue / $maxCat * 100 }}%"></div>
                    </div>
                </div>
            @empty
                <p class="text-gray-500 text-sm">No sales yet.</p>
            @endforelse
        </div>
    </div>
</div>

{{-- Alerts strip --}}
<div class="grid grid-cols-2 lg:grid-cols-4 gap-5 mb-6">
    @foreach([
        ['Money short this month', $ksh($kpis['shortage']), $kpis['short_days'] . ' day(s) short', 'fa-triangle-exclamation', 'text-red-600 bg-red-50 dark:bg-red-900/30'],
        ['Customer debts', $ksh($debts), 'owed to the shop', 'fa-hand-holding-dollar', 'text-orange-600 bg-orange-50 dark:bg-orange-900/30'],
        ['Stock on shelf', $ksh($stockValue), 'at buying price', 'fa-boxes-stacked', 'text-sky-600 bg-sky-50 dark:bg-sky-900/30'],
        ['Days with no sheet', $missingDays, 'in the last 60 days', 'fa-calendar-xmark', 'text-gray-600 bg-gray-100 dark:bg-gray-800'],
    ] as [$label, $value, $hint, $icon, $iconClass])
        <div class="{{ $card }} p-5 flex items-center gap-4">
            <span class="w-12 h-12 shrink-0 rounded-xl flex items-center justify-center {{ $iconClass }}"><i class="fas {{ $icon }} text-lg"></i></span>
            <div class="min-w-0">
                <p class="text-xs text-gray-500">{{ $label }}</p>
                <p class="text-xl font-bold text-gray-900 dark:text-white">{{ $value }}</p>
                <p class="text-xs text-gray-400">{{ $hint }}</p>
            </div>
        </div>
    @endforeach
</div>

<div class="grid grid-cols-1 xl:grid-cols-3 gap-5">
    {{-- Top products --}}
    <div class="{{ $card }} xl:col-span-2 overflow-hidden">
        <div class="p-6 pb-3">
            <h3 class="text-lg font-bold text-gray-900 dark:text-white">Top sellers</h3>
            <p class="text-sm text-gray-500">{{ $month->format('F Y') }}</p>
        </div>
        <table class="w-full text-sm">
            <thead class="text-xs uppercase text-gray-500 bg-gray-50 dark:bg-gray-800/50">
                <tr>
                    <th class="px-6 py-2 text-left">Product</th>
                    <th class="px-6 py-2 text-right">Sold</th>
                    <th class="px-6 py-2 text-right">Sales</th>
                    <th class="px-6 py-2 text-right">Profit</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-100 dark:divide-gray-800">
                @forelse($topProducts as $i => $p)
                    <tr>
                        <td class="px-6 py-3">
                            <span class="inline-flex w-6 h-6 mr-2 items-center justify-center rounded-full text-xs font-bold {{ $i < 3 ? 'bg-gold-400 text-brand-950' : 'bg-gray-100 text-gray-500 dark:bg-gray-800' }}">{{ $i + 1 }}</span>
                            <span class="font-medium text-gray-800 dark:text-gray-200">{{ $p->name }}</span>
                        </td>
                        <td class="px-6 py-3 text-right">{{ number_format($p->qty) }}</td>
                        <td class="px-6 py-3 text-right font-semibold">{{ $ksh($p->revenue) }}</td>
                        <td class="px-6 py-3 text-right text-emerald-600">{{ $ksh($p->profit) }}</td>
                    </tr>
                @empty
                    <tr><td colspan="4" class="px-6 py-8 text-center text-gray-500">No sales yet.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <div class="space-y-5">
        {{-- Low stock --}}
        <div class="{{ $card }} p-6">
            <h3 class="text-lg font-bold text-gray-900 dark:text-white mb-1">Running low</h3>
            <p class="text-sm text-gray-500 mb-4">Selling items with 2 or fewer left</p>
            <ul class="space-y-2">
                @forelse($lowStock as $p)
                    <li class="flex items-center justify-between text-sm">
                        <span class="text-gray-700 dark:text-gray-300 truncate">{{ $p->name }}</span>
                        <span class="ml-2 px-2 py-0.5 rounded-full text-xs font-semibold {{ $p->stock_quantity <= 0 ? 'bg-red-100 text-red-700' : 'bg-amber-100 text-amber-800' }}">{{ $p->stock_quantity <= 0 ? 'Out' : $p->stock_quantity . ' left' }}</span>
                    </li>
                @empty
                    <li class="text-sm text-gray-500">All selling items are well stocked.</li>
                @endforelse
            </ul>
        </div>

        {{-- Recent days --}}
        <div class="{{ $card }} p-6">
            <div class="flex items-center justify-between mb-4">
                <h3 class="text-lg font-bold text-gray-900 dark:text-white">Recent days</h3>
                <a href="{{ route('daily-sheets.index') }}" class="text-sm text-brand-600 hover:underline">All days</a>
            </div>
            <ul class="space-y-3">
                @foreach($recentDays as $d)
                    <li>
                        <a href="{{ route('daily-sheets.show', $d) }}" class="flex items-center justify-between text-sm hover:bg-gray-50 dark:hover:bg-gray-800 -mx-2 px-2 py-1 rounded-lg">
                            <span>
                                <span class="font-medium text-gray-800 dark:text-gray-200">{{ $d->sheet_date->format('D d M') }}</span>
                                <span class="block text-xs text-gray-500">{{ $ksh($d->total_sales) }}</span>
                            </span>
                            @if($d->shortage > 0)
                                <span class="px-2 py-0.5 rounded-full text-xs font-semibold bg-red-100 text-red-700">Short {{ number_format($d->shortage) }}</span>
                            @elseif($d->shortage < 0)
                                <span class="px-2 py-0.5 rounded-full text-xs font-semibold bg-sky-100 text-sky-700">Over {{ number_format(abs($d->shortage)) }}</span>
                            @else
                                <span class="px-2 py-0.5 rounded-full text-xs font-semibold bg-emerald-100 text-emerald-700">Balanced</span>
                            @endif
                        </a>
                    </li>
                @endforeach
            </ul>
        </div>
    </div>
</div>
@endsection
