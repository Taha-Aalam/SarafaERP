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
    <title>Sign in - {{ $businessName ?? 'SarafaERP' }}</title>
    @fonts
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-[100dvh] bg-slate-950 flex items-center justify-center p-6">
<div class="w-full max-w-md bg-white rounded-xl border border-slate-200 overflow-hidden">
    <div class="bg-slate-900 px-6 py-6 text-center">
        <x-brand-mark variant="dark" :size="44" class="text-white mb-4" />
        <h1 class="text-base font-medium text-white">{{ $businessName ?? 'SarafaERP' }}</h1>
        <p class="text-xs text-slate-400 mt-1">{{ $businessTagline ?? config('brand.tagline') }}</p>
    </div>

    <div class="p-6">
        @if(session('status'))
            <x-alert tone="success">{{ session('status') }}</x-alert>
        @endif

        @if($errors->any())
            <x-alert tone="error">{{ $errors->first() }}</x-alert>
        @endif

        <form action="{{ route('login.post') }}" method="POST" class="space-y-4">
            @csrf
            <x-field name="email" label="Email address" type="email" required autofocus autocomplete="email" placeholder="you@sarafaerp.in" />
            <x-field name="password" label="Password" type="password" required autocomplete="current-password" />
            <div class="flex items-center justify-between text-xs text-slate-600">
                <label class="flex items-center gap-2 cursor-pointer">
                    <input type="checkbox" name="remember" value="1" class="rounded-md border-slate-300 text-amber-700">
                    <span>Keep me signed in</span>
                </label>
                <a href="{{ route('password.request') }}" class="text-amber-800 hover:underline">Forgot password?</a>
            </div>
            <button type="submit" class="w-full bg-amber-700 hover:bg-amber-800 min-h-11 text-white font-medium py-3 rounded-lg text-sm transition-colors">Sign in</button>
        </form>

        @if(config('app.demo_login_enabled', false) && isset($demoUsers) && $demoUsers->isNotEmpty())
            <div class="mt-6 border-t border-slate-200 pt-5">
                <h2 class="text-sm font-medium text-slate-900">Explore the demo - one-click login</h2>
                <p class="text-xs text-slate-500 mt-1">No password needed. Pick an account to sign in instantly.</p>

                <div class="mt-3 max-h-[168px] overflow-y-auto space-y-2 pr-1">
                    @foreach($demoUsers as $demoUser)
                        <form action="{{ route('demo.login', $demoUser) }}" method="POST">
                            @csrf
                            <button type="submit" aria-label="Sign in as {{ $demoUser->name }} ({{ ucfirst($demoUser->role) }})" class="w-full flex items-center gap-3 rounded-lg border border-slate-200 px-3 py-2 text-left transition-colors hover:border-amber-700 hover:bg-amber-50">
                                <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-full bg-amber-700 text-sm font-medium text-white" aria-hidden="true">{{ strtoupper(substr($demoUser->name, 0, 1)) }}</span>
                                <span class="min-w-0 flex-1">
                                    <span class="block truncate text-sm font-medium text-slate-900">{{ $demoUser->name }}</span>
                                    <span class="block truncate text-xs text-slate-500">
                                        @if($demoUser->branch){{ $demoUser->branch->code }} · {{ $demoUser->branch->name }}@else{{ $demoUser->email }}@endif
                                    </span>
                                </span>
                                <span class="shrink-0 rounded-full bg-slate-100 px-2 py-0.5 text-xs font-medium text-slate-700">{{ ucfirst($demoUser->role) }}</span>
                            </button>
                        </form>
                    @endforeach
                </div>
            </div>
        @endif
    </div>
</div>
</body>
</html>
