@extends('layouts.app')

@section('title', 'Settings - Liquor Management System')
@section('page-title', 'Settings')
@section('page-subtitle', 'Your shop and its M-Pesa till')

@php
    $input = 'w-full px-3 py-2 rounded-lg border border-gray-300 dark:border-gray-600 dark:bg-gray-700 dark:text-white';
    $label = 'block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1';
    $hint = 'text-sm text-gray-500 dark:text-gray-400 mt-1';
    $card = 'bg-white dark:bg-gray-800 rounded-xl shadow-lg border border-gray-200 dark:border-gray-700 p-6 text-gray-800 dark:text-gray-100';
@endphp

@section('content')
<div class="max-w-3xl space-y-6">
    @if($errors->any())
        <div class="p-4 bg-red-100 border border-red-300 text-red-700 rounded-lg">{{ $errors->first() }}</div>
    @endif

    <a href="{{ route('settings.sheet') }}" class="{{ $card }} flex items-center justify-between hover:shadow-xl transition">
        <span><span class="block text-lg font-semibold">Google Sheet backup</span>
        <span class="{{ $hint }}">{{ $sheet ? 'Connected. Sales and stock are copied to your sheet.' : 'Keep your own copy of sales and stock in your Google account.' }}</span></span>
        <i class="fas fa-chevron-right text-green-700" aria-hidden="true"></i>
    </a>

    <form method="POST" action="{{ route('settings.update') }}" class="space-y-6" autocomplete="off">
        @csrf
        <section class="{{ $card }}">
            <h2 class="text-lg font-semibold mb-4">Shop</h2>
            <label for="shop_name" class="{{ $label }}">Shop name</label>
            <input id="shop_name" name="shop_name" value="{{ old('shop_name', $shopName) }}" required maxlength="60" class="{{ $input }}">
            <p class="{{ $hint }}">Printed at the top of every receipt.</p>

            <label for="till" class="{{ $label }} mt-4">M-Pesa till number (Buy Goods)</label>
            <input id="till" name="till" value="{{ old('till', $till) }}" inputmode="numeric" class="{{ $input }}">
            <p class="{{ $hint }}">Shown to the cashier. Customers pay this till, then the cashier types the code from the M-Pesa message. This works without the keys below.</p>
        </section>

        <section class="{{ $card }}">
            <h2 class="text-lg font-semibold">Payment requests on the customer's phone</h2>
            <p class="mb-4 mt-1 text-sm font-medium {{ $ready ? 'text-green-700 dark:text-green-400' : 'text-gray-600 dark:text-gray-300' }}">
                {{ $ready ? 'On. The till can send a payment request.' : 'Off. Fill in everything below to turn it on.' }}
            </p>
            <p class="{{ $hint }} mb-4">Safaricom gives these four to the owner of the till, on the Daraja website, after approving the till for the internet. Type them here yourself and don't send them to anyone. They are stored encrypted on this system.</p>

            <label for="store_number" class="{{ $label }}">Store number (also called head office number)</label>
            <input id="store_number" name="store_number" value="{{ old('store_number', $storeNumber) }}" inputmode="numeric" class="{{ $input }}">
            <p class="{{ $hint }}">This is not the till number.</p>

            @foreach(['consumer_key' => 'Consumer key', 'consumer_secret' => 'Consumer secret', 'passkey' => 'Passkey'] as $name => $text)
                <label for="{{ $name }}" class="{{ $label }} mt-4">{{ $text }}</label>
                <input type="password" id="{{ $name }}" name="{{ $name }}" autocomplete="new-password" class="{{ $input }}"
                       placeholder="{{ $saved[$name] ? 'Saved. Leave empty to keep it.' : '' }}">
            @endforeach

            <label for="mode" class="{{ $label }} mt-4">Mode</label>
            <select id="mode" name="mode" class="{{ $input }}">
                <option value="live" @selected(old('mode', $mode) === 'live')>Live: real money</option>
                <option value="sandbox" @selected(old('mode', $mode) === 'sandbox')>Test: Safaricom's practice system, no real money</option>
            </select>

            @if($saved->contains(true))
                <label class="flex items-center mt-4 text-sm"><input type="checkbox" name="remove_keys" value="1" class="mr-2"> Remove the saved keys</label>
            @endif
        </section>

        <button type="submit" class="px-5 py-2.5 bg-purple-800 hover:bg-purple-900 text-white font-medium rounded-lg transition">Save settings</button>
    </form>

    @if($ready)
        <form method="POST" action="{{ route('settings.mpesa-check') }}">
            @csrf
            <button type="submit" class="px-5 py-2.5 bg-green-700 hover:bg-green-800 text-white font-medium rounded-lg transition">Check the keys with Safaricom</button>
        </form>
    @endif

    @if($unused->isNotEmpty())
        <section class="{{ $card }}">
            <h2 class="text-lg font-semibold">Paid, but not on any sale</h2>
            <p class="{{ $hint }} mb-3">These customers paid but the sale was never completed. Finish the sale at the till, or refund the customer.</p>
            <ul class="space-y-2">
                @foreach($unused as $payment)
                    <li>KSh {{ number_format($payment->amount) }} from {{ $payment->phone }}, {{ $payment->created_at->format('d M Y H:i') }}, cashier {{ $payment->user->name ?? 'removed' }}{{ $payment->is_test ? ' (test)' : '' }}</li>
                @endforeach
            </ul>
        </section>
    @endif
</div>
@endsection
