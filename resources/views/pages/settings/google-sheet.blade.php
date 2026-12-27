@extends('layouts.app')

@section('title', 'Google Sheet - Liquor Management System')
@section('page-title', 'Google Sheet backup')
@section('page-subtitle', 'Your own copy of the sales and stock, in your Google account')

@php
    $card = 'bg-white dark:bg-gray-800 rounded-xl shadow-lg border border-gray-200 dark:border-gray-700 p-6 text-gray-800 dark:text-gray-100';
    $button = 'px-5 py-2.5 text-white font-medium rounded-lg transition';
@endphp

@section('content')
<div class="max-w-3xl space-y-6">
    @if($errors->any())
        <div class="p-4 bg-red-100 border border-red-300 text-red-700 rounded-lg">{{ $errors->first() }}</div>
    @endif

    @if($connected)
        <section class="{{ $card }}">
            <h2 class="text-lg font-semibold">{{ $problem ? 'The last try did not work' : 'Connected' }}</h2>
            @if($problem)<p class="mt-2 text-red-700 dark:text-red-400 font-medium">{{ $problem }}</p>@endif
            <p class="mt-2">Last sent: {{ $last ? $last->format('d M Y H:i') : 'not yet' }}. Waiting to be sent: {{ number_format($waiting) }}.</p>
            <p class="mt-2 text-sm text-gray-600 dark:text-gray-300">New sales are sent about once a minute. With no internet they wait here, and selling goes on as normal. Cashiers can't see this page.</p>
            <div class="mt-5 flex flex-wrap gap-3">
                <form method="POST" action="{{ route('settings.sheet.send') }}">@csrf
                    <button class="{{ $button }} bg-green-700 hover:bg-green-800">Send now</button></form>
                <form method="POST" action="{{ route('settings.sheet.send') }}">@csrf
                    <input type="hidden" name="everything" value="1">
                    <button class="{{ $button }} bg-purple-800 hover:bg-purple-900">Send everything again</button></form>
                <form method="POST" action="{{ route('settings.sheet.disconnect') }}" onsubmit="return confirm('Stop sending to this Google Sheet?')">@csrf
                    <button class="{{ $button }} bg-gray-600 hover:bg-gray-700">Disconnect</button></form>
            </div>
        </section>
    @else
        <section class="{{ $card }}">
            <h2 class="text-lg font-semibold">Before you start</h2>
            <p class="mt-2">If the seller uses this computer, open Google in a private window (Ctrl + Shift + N) and close it at the end. Then your Google account does not stay signed in here.</p>
        </section>

        <section class="{{ $card }}">
            <h2 class="text-lg font-semibold mb-3">1. Copy this code</h2>
            <textarea id="script" readonly rows="6" class="w-full p-3 rounded-lg border border-gray-300 bg-gray-50 text-gray-900 text-xs font-mono">{{ $script }}</textarea>
            <button type="button" id="copy" class="{{ $button }} bg-purple-800 hover:bg-purple-900 mt-2">Copy the code</button>
            <p class="mt-2 text-sm text-gray-600 dark:text-gray-300">It has your shop's secret word in it, so don't send it to anyone.</p>
        </section>

        <section class="{{ $card }}">
            <h2 class="text-lg font-semibold mb-3">2. Put it in your Google Sheet</h2>
            <ol class="list-decimal pl-5 space-y-2">
                <li>Open <strong>sheets.new</strong> and sign in with your own Google account. Give the sheet a name.</li>
                <li>Click <strong>Extensions</strong>, then <strong>Apps Script</strong>.</li>
                <li>Delete what is there, paste the code, and click the <strong>Save</strong> icon.</li>
                <li>Click <strong>Deploy</strong>, then <strong>New deployment</strong>. Click the gear icon and choose <strong>Web app</strong>.</li>
                <li>Set <strong>Execute as</strong> to <strong>Me</strong>, and <strong>Who has access</strong> to <strong>Anyone</strong>. Click <strong>Deploy</strong>.</li>
                <li>Click <strong>Authorize access</strong> and choose your account. If Google says it has not verified the app, click <strong>Advanced</strong>, then <strong>Go to</strong> your project, then <strong>Allow</strong>. The app is your own copy of this code.</li>
                <li>Copy the <strong>Web app URL</strong>.</li>
            </ol>
            <p class="mt-3 text-sm text-gray-600 dark:text-gray-300">"Anyone" lets this system send rows without your password. It does not let anyone open the sheet. Don't click Share on the sheet.</p>
        </section>

        <section class="{{ $card }}">
            <h2 class="text-lg font-semibold mb-3">3. Paste the Web app URL here</h2>
            <form method="POST" action="{{ route('settings.sheet.connect') }}" autocomplete="off">
                @csrf
                <label for="url" class="sr-only">Web app URL</label>
                <input id="url" name="url" value="{{ old('url') }}" required placeholder="https://script.google.com/macros/s/…/exec"
                       class="w-full px-3 py-2 rounded-lg border border-gray-300 dark:border-gray-600 dark:bg-gray-700 dark:text-white">
                <button class="{{ $button }} bg-green-700 hover:bg-green-800 mt-3">Connect</button>
            </form>
        </section>
    @endif
</div>
@endsection

@push('scripts')
<script>
    document.getElementById('copy')?.addEventListener('click', async function() {
        const code = document.getElementById('script');
        code.select();
        try { await navigator.clipboard.writeText(code.value); } catch (e) { document.execCommand('copy'); }
        this.textContent = 'Copied';
    });
</script>
@endpush
