<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Set up your shop</title>
    <link rel="stylesheet" href="{{ asset('assets/app.css') }}">
</head>
<body style="background: linear-gradient(120deg, #7a1f4d, #b0306a 45%, #f08a3c)">
    <div class="min-h-screen flex items-center justify-center p-4">
        <div class="bg-white text-gray-900 rounded-xl shadow-lg p-8 w-full max-w-lg">
            <div class="w-16 h-16 mb-4 rounded-2xl flex items-center justify-center text-3xl" style="background:#f5a524">🍷</div>
            <h1 class="text-3xl font-bold">Set up your shop</h1>
            <p class="text-gray-600 mt-2 mb-6">You do this once. You will be the administrator, and you can add cashiers later.</p>

            @if($errors->any())
                <div class="bg-red-100 border border-red-400 text-red-700 px-4 py-3 rounded mb-4">{{ $errors->first() }}</div>
            @endif

            <form method="POST" action="{{ route('setup.store') }}" class="space-y-4">
                @csrf
                @foreach([
                    ['shop_name', 'Shop name', 'text', '', 'organization'],
                    ['till', 'M-Pesa till number (can be added later)', 'text', $till, 'off'],
                    ['name', 'Your full name', 'text', '', 'name'],
                    ['email', 'Your email (you sign in with it)', 'email', '', 'username'],
                    ['password', 'Password (at least 8 characters)', 'password', '', 'new-password'],
                    ['password_confirmation', 'Repeat the password', 'password', '', 'new-password'],
                ] as [$name, $text, $type, $value, $fill])
                    <div>
                        <label for="{{ $name }}" class="block text-sm font-medium text-gray-700 mb-1">{{ $text }}</label>
                        <input type="{{ $type }}" id="{{ $name }}" name="{{ $name }}" autocomplete="{{ $fill }}"
                               value="{{ $type === 'password' ? '' : old($name, $value) }}" @required($name !== 'till')
                               class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-purple-600">
                    </div>
                @endforeach
                <p class="text-sm text-gray-600">Write the password down and keep it safe. It can't be sent to you by email if you forget it.</p>
                <button type="submit" class="w-full bg-purple-800 hover:bg-purple-900 text-white font-medium py-2.5 rounded-lg transition">Open my shop</button>
            </form>
        </div>
    </div>
</body>
</html>
