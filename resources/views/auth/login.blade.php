<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Sign in - {{ App\Models\Setting::shop() }}</title>
    <link rel="icon" href="{{ asset('favicon.svg') }}" type="image/svg+xml">
    <link rel="stylesheet" href="{{ asset('assets/css/fontawesome.min.css') }}">
    <link rel="stylesheet" href="{{ asset('assets/app.css') }}">
</head>
<body class="font-sans antialiased bg-brand-950">
    <div class="min-h-screen grid lg:grid-cols-2">
        {{-- Brand panel --}}
        <div class="relative hidden lg:flex flex-col justify-between p-12 overflow-hidden bg-gradient-to-br from-brand-700 via-brand-900 to-brand-950 text-white">
            <div class="absolute -top-24 -right-24 w-96 h-96 rounded-full bg-gold-500/20 blur-3xl"></div>
            <div class="absolute bottom-0 -left-24 w-96 h-96 rounded-full bg-brand-400/20 blur-3xl"></div>

            <div class="relative flex items-center gap-3">
                <span class="w-12 h-12 rounded-2xl bg-white/10 ring-1 ring-white/20 flex items-center justify-center">
                    <i class="fas fa-champagne-glasses text-2xl text-gold-400"></i>
                </span>
                <div>
                    <p class="text-2xl font-extrabold tracking-tight">{{ App\Models\Setting::shop() }}</p>
                    <p class="text-sm text-brand-200">Wines &amp; Spirits</p>
                </div>
            </div>

            <div class="relative">
                <h1 class="text-4xl xl:text-5xl font-extrabold leading-tight">Every bottle counted.<br><span class="text-gold-400">Every shilling accounted.</span></h1>
                <p class="mt-5 text-brand-100/80 max-w-md">Daily stock sheet, cash-up, delivery receipts and owner reports in one simple system that works even when the internet is down.</p>
                <div class="mt-8 grid grid-cols-3 gap-4 max-w-md">
                    <div class="rounded-xl bg-white/5 ring-1 ring-white/10 p-4">
                        <i class="fas fa-clipboard-check text-gold-400"></i>
                        <p class="mt-2 text-sm font-semibold">Daily sheet</p>
                    </div>
                    <div class="rounded-xl bg-white/5 ring-1 ring-white/10 p-4">
                        <i class="fas fa-scale-balanced text-gold-400"></i>
                        <p class="mt-2 text-sm font-semibold">Cash-up</p>
                    </div>
                    <div class="rounded-xl bg-white/5 ring-1 ring-white/10 p-4">
                        <i class="fas fa-chart-line text-gold-400"></i>
                        <p class="mt-2 text-sm font-semibold">Profit</p>
                    </div>
                </div>
            </div>

            <p class="relative text-xs text-brand-300">© {{ date('Y') }} {{ App\Models\Setting::shop() }}</p>
        </div>

        {{-- Sign-in form --}}
        <div class="flex items-center justify-center p-6 bg-slate-50">
            <div class="w-full max-w-sm">
                <div class="lg:hidden flex items-center gap-3 mb-8">
                    <span class="w-11 h-11 rounded-2xl bg-gradient-to-br from-brand-600 to-brand-900 flex items-center justify-center">
                        <i class="fas fa-champagne-glasses text-xl text-gold-400"></i>
                    </span>
                    <p class="text-2xl font-extrabold text-gray-900">{{ App\Models\Setting::shop() }}</p>
                </div>

                <h2 class="text-2xl font-bold text-gray-900">Welcome back</h2>
                <p class="text-gray-500 mt-1 mb-8">Sign in to open today's sheet.</p>

                @if($errors->any())
                    <div class="mb-5 rounded-lg bg-red-50 border border-red-200 text-red-700 px-4 py-3 text-sm">
                        <i class="fas fa-circle-exclamation mr-1"></i>{{ $errors->first() }}
                    </div>
                @endif
                @if(session('status'))
                    <div class="mb-5 rounded-lg bg-green-50 border border-green-200 text-green-700 px-4 py-3 text-sm">{{ session('status') }}</div>
                @endif

                <form method="POST" action="{{ route('login') }}" class="space-y-5">
                    @csrf
                    <div>
                        <label for="email" class="block text-sm font-medium text-gray-700 mb-1.5">Email</label>
                        <div class="relative">
                            <i class="fas fa-envelope absolute left-3 top-1/2 -translate-y-1/2 text-gray-400"></i>
                            <input type="email" name="email" id="email" value="{{ old('email') }}" autocomplete="username"
                                   class="w-full !pl-10 py-2.5 rounded-lg border border-gray-300 bg-white focus:outline-none focus:ring-2 focus:ring-brand-500 focus:border-brand-500" required autofocus>
                        </div>
                    </div>
                    <div>
                        <label for="password" class="block text-sm font-medium text-gray-700 mb-1.5">Password</label>
                        <div class="relative">
                            <i class="fas fa-lock absolute left-3 top-1/2 -translate-y-1/2 text-gray-400"></i>
                            <input type="password" name="password" id="password" autocomplete="current-password"
                                   class="w-full !pl-10 py-2.5 rounded-lg border border-gray-300 bg-white focus:outline-none focus:ring-2 focus:ring-brand-500 focus:border-brand-500" required>
                        </div>
                    </div>
                    <label class="flex items-center gap-2 text-sm text-gray-600">
                        <input type="checkbox" name="remember" class="rounded border-gray-300"> Keep me signed in on this computer
                    </label>
                    <button type="submit" class="w-full py-3 rounded-lg font-semibold text-white bg-gradient-to-r from-brand-600 to-brand-800 hover:from-brand-700 hover:to-brand-900 shadow-lg shadow-brand-900/20">
                        Sign in <i class="fas fa-arrow-right ml-1"></i>
                    </button>
                </form>
            </div>
        </div>
    </div>
</body>
</html>
