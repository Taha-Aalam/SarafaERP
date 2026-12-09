<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Session expired - {{ $businessName ?? 'SarafaERP' }}</title>
    <link rel="icon" type="image/svg+xml" href="{{ asset('favicon.svg') }}">
    <link rel="icon" type="image/png" sizes="32x32" href="{{ asset('favicon-32x32.png') }}">
    <link rel="icon" type="image/png" sizes="16x16" href="{{ asset('favicon-16x16.png') }}">
    <link rel="apple-touch-icon" sizes="180x180" href="{{ asset('apple-touch-icon.png') }}">
    <meta name="theme-color" content="#0f172a">
    @fonts
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-[100dvh] bg-slate-950 flex items-center justify-center p-6">
<div class="w-full max-w-md bg-white rounded-xl border border-slate-200 overflow-hidden">
    <div class="bg-slate-900 px-6 py-6 text-center">
        <x-brand-mark variant="dark" :size="40" class="text-white mb-4" />
        <div class="text-base font-medium text-white">{{ $businessName ?? 'SarafaERP' }}</div>
        <div class="text-xs text-slate-400 mt-1">{{ $businessTagline ?? config('brand.tagline') }}</div>
    </div>

    <div class="p-6 text-center">
        <div class="font-mono text-xs text-amber-700">419</div>
        <h1 class="text-base font-medium text-slate-900 mt-2">Session expired</h1>
        <p class="text-sm text-slate-500 mt-2">Your session has expired. Go back and try again. Any unsaved entries on that page are lost.</p>
        <a href="{{ route('dashboard') }}" class="inline-flex items-center gap-2 bg-amber-700 hover:bg-amber-800 min-h-11 text-white px-4 py-2 rounded-lg text-sm font-medium mt-5"><x-icon name="arrow-right" class="rotate-180" /> Back to dashboard</a>
    </div>
</div>
</body>
</html>
