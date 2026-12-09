<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Sign in — {{ $businessName ?? 'SarafaERP' }}</title>
    @fonts
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-screen bg-slate-950 flex items-center justify-center p-6">
<div class="w-full max-w-md bg-white rounded-xl shadow-lg overflow-hidden">
    <div class="bg-slate-900 px-6 py-6 text-center">
        <div class="inline-flex w-10 h-10 rounded-lg bg-amber-400/10 items-center justify-center text-amber-400 mb-4">
            <x-icon name="mark" :size="20" />
        </div>
        <h1 class="text-lg font-medium text-white">{{ $businessName ?? 'SarafaERP' }}</h1>
        <p class="text-xs text-slate-400 mt-1">{{ $businessTagline ?? 'Jewellery suite' }}</p>
    </div>

    <div class="p-6">
        @if(session('status'))
            <div class="mb-4 bg-emerald-50 border border-emerald-200 text-emerald-800 text-sm px-4 py-2 rounded-lg">
                {{ session('status') }}
            </div>
        @endif

        @if($errors->any())
            <div class="mb-4 bg-rose-50 border border-rose-200 text-rose-800 text-sm px-4 py-2 rounded-lg">
                {{ $errors->first() }}
            </div>
        @endif

        <form action="{{ route('login.post') }}" method="POST" class="space-y-4">
            @csrf
            <div>
                <label for="email" class="block text-xs font-medium text-slate-600 mb-2">Email address</label>
                <input id="email" type="email" name="email" value="{{ old('email') }}" required autofocus autocomplete="email" placeholder="you@sarafaerp.in" class="w-full border border-slate-300 rounded-lg px-3 py-2 text-sm text-slate-900 focus:border-amber-700 focus:outline-none">
            </div>
            <div>
                <label for="password" class="block text-xs font-medium text-slate-600 mb-2">Password</label>
                <input id="password" type="password" name="password" required autocomplete="current-password" class="w-full border border-slate-300 rounded-lg px-3 py-2 text-sm text-slate-900 focus:border-amber-700 focus:outline-none">
            </div>
            <div class="flex items-center justify-between text-xs text-slate-600">
                <label class="flex items-center gap-2 cursor-pointer">
                    <input type="checkbox" name="remember" value="1" class="rounded border-slate-300 text-amber-700 focus:ring-amber-700">
                    <span>Keep me signed in</span>
                </label>
            </div>
            <button type="submit" class="w-full bg-amber-700 hover:bg-amber-800 text-white font-medium py-3 rounded-lg text-sm transition-colors">Sign in</button>
        </form>
    </div>
</div>
</body>
</html>
