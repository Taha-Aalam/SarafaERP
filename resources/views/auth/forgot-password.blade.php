<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="icon" type="image/svg+xml" href="{{ asset('favicon.svg') }}">
    <link rel="icon" type="image/png" sizes="32x32" href="{{ asset('favicon-32x32.png') }}">
    <link rel="icon" type="image/png" sizes="16x16" href="{{ asset('favicon-16x16.png') }}">
    <link rel="apple-touch-icon" sizes="180x180" href="{{ asset('apple-touch-icon.png') }}">
    <meta name="theme-color" content="#0f172a">
    <title>Forgot password - {{ $businessName ?? 'SarafaERP' }}</title>
    @fonts
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-[100dvh] bg-slate-950 flex items-center justify-center p-6">
<div class="w-full max-w-md bg-white rounded-xl border border-slate-200 overflow-hidden">
    <div class="bg-slate-900 px-6 py-6 text-center">
        <x-brand-mark variant="dark" :size="44" class="text-white mb-4" />
        <h1 class="text-base font-medium text-white">{{ $businessName ?? 'SarafaERP' }}</h1>
        <p class="text-xs text-slate-400 mt-1">Reset your password</p>
    </div>

    <div class="p-6">
        @if(session('status'))
            <x-alert tone="success">{{ session('status') }}</x-alert>
        @endif

        @if($errors->any())
            <x-alert tone="error">{{ $errors->first() }}</x-alert>
        @endif

        <p class="text-sm text-slate-600 mb-4">Enter the email on your staff account and we will email you a password reset link.</p>

        <form action="{{ route('password.email') }}" method="POST" class="space-y-4">
            @csrf
            <x-field name="email" label="Email address" type="email" required autofocus autocomplete="email" placeholder="you@sarafaerp.in" />
            <button type="submit" class="w-full bg-amber-700 hover:bg-amber-800 min-h-11 text-white font-medium py-3 rounded-lg text-sm transition-colors">Email me a reset link</button>
        </form>

        <p class="text-xs text-slate-500 mt-4 text-center">
            <a href="{{ route('login') }}" class="text-amber-800 hover:underline">Back to sign in</a>
        </p>
    </div>
</div>
</body>
</html>
