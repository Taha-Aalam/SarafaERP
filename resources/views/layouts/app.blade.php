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
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', config('brand.name') . ' - Jewellery shop management')</title>
    @fonts
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-[100dvh] bg-slate-50 text-slate-800 antialiased">
<a href="#main-content" class="sr-only focus:not-sr-only focus:absolute focus:top-2 focus:left-2 focus:z-10 focus:bg-amber-700 min-h-11 focus:text-white focus:px-4 focus:py-2 focus:rounded-lg">Skip to main content</a>
@php($navCurrent = fn(...$patterns) => request()->routeIs(...$patterns) ? 'aria-current="page"' : '')
<div class="min-h-[100dvh] w-full flex" x-data="{ sidebarOpen: false }" @keydown.escape.window="sidebarOpen = false">
    <div x-show="sidebarOpen" @click="sidebarOpen = false" class="fixed inset-0 z-30 bg-slate-950/50 lg:hidden" aria-hidden="true"></div>
    <!-- Sidebar -->
    <aside x-show="sidebarOpen" class="no-print fixed inset-y-0 left-0 z-40 w-64 bg-slate-900 text-slate-300 shrink-0 flex flex-col border-r border-slate-800 lg:sticky lg:top-0 lg:h-[100dvh] lg:!flex">
        <div class="px-5 py-4 border-b border-slate-800 flex items-center gap-3">
            <x-brand-mark variant="dark" :size="36" class="text-white" />
            <div class="min-w-0 flex-1">
                <div class="font-medium text-white truncate" title="{{ $businessName }}">{{ $businessName }}</div>
                <div class="text-xs text-slate-400" title="{{ $businessTagline }}">{{ $businessTagline }}</div>
            </div>
        </div>

        <nav class="flex-1 overflow-y-auto px-3 py-4 space-y-6 text-sm">
            <div>
                <div class="px-3 mb-2 text-xs font-medium text-slate-400">Overview</div>
                @if(auth()->user()->hasPermission('dashboard.read'))
                <a href="{{ route('dashboard') }}" {!! $navCurrent('dashboard') !!} class="flex items-center gap-2 px-3 py-2 min-h-11 rounded-lg {{ request()->routeIs('dashboard') ? 'bg-amber-400/10 text-amber-200' : 'text-slate-300 hover:bg-slate-800 hover:text-white' }}">
                @endif
                    <x-icon name="dashboard" :size="20" /> <span>Dashboard &amp; analytics</span>
                </a>
                @if(auth()->user()->hasPermission('rates.read'))
                <a href="{{ route('rates.index') }}" {!! $navCurrent('rates.*') !!} class="flex items-center gap-2 px-3 py-2 min-h-11 rounded-lg {{ request()->routeIs('rates.*') ? 'bg-amber-400/10 text-amber-200' : 'text-slate-300 hover:bg-slate-800 hover:text-white' }}">
                @endif
                    <x-icon name="rates" :size="20" /> <span>Metal rates</span>
                </a>
            </div>

            <div>
                <div class="px-3 mb-2 text-xs font-medium text-slate-400">Billing &amp; exchange</div>
                @if(auth()->user()->hasPermission('pos.read'))
                <a href="{{ route('pos.index') }}" {!! $navCurrent('pos.index') !!} class="flex items-center gap-2 px-3 py-2 min-h-11 rounded-lg {{ request()->routeIs('pos.index') ? 'bg-amber-400/10 text-amber-200' : 'text-slate-300 hover:bg-slate-800 hover:text-white' }}">
                @endif
                    <x-icon name="pos" :size="20" /> <span>Jewellery POS</span>
                </a>
                @if(auth()->user()->hasPermission('pos.read'))
                <a href="{{ route('pos.invoices') }}" {!! $navCurrent('pos.invoices', 'pos.invoice') !!} class="flex items-center gap-2 px-3 py-2 min-h-11 rounded-lg {{ request()->routeIs('pos.invoices', 'pos.invoice') ? 'bg-amber-400/10 text-amber-200' : 'text-slate-300 hover:bg-slate-800 hover:text-white' }}">
                @endif
                    <x-icon name="invoices" :size="20" /> <span>Invoices &amp; returns</span>
                </a>
                @if(auth()->user()->hasPermission('oldgold.read'))
                <a href="{{ route('old_gold.index') }}" {!! $navCurrent('old_gold.*') !!} class="flex items-center gap-2 px-3 py-2 min-h-11 rounded-lg {{ request()->routeIs('old_gold.*') ? 'bg-amber-400/10 text-amber-200' : 'text-slate-300 hover:bg-slate-800 hover:text-white' }}">
                @endif
                    <x-icon name="old-gold" :size="20" /> <span>Old gold exchange</span>
                </a>
            </div>

            <div>
                <div class="px-3 mb-2 text-xs font-medium text-slate-400">Catalog &amp; vault</div>
                @if(auth()->user()->hasPermission('products.read'))
                <a href="{{ route('products.index') }}" {!! $navCurrent('products.*') !!} class="flex items-center gap-2 px-3 py-2 min-h-11 rounded-lg {{ request()->routeIs('products.*') ? 'bg-amber-400/10 text-amber-200' : 'text-slate-300 hover:bg-slate-800 hover:text-white' }}">
                @endif
                    <x-icon name="product" :size="20" /> <span>Product master</span>
                </a>
                @if(auth()->user()->hasPermission('inventory.read'))
                <a href="{{ route('inventory.index') }}" {!! $navCurrent('inventory.index') !!} class="flex items-center gap-2 px-3 py-2 min-h-11 rounded-lg {{ request()->routeIs('inventory.index') ? 'bg-amber-400/10 text-amber-200' : 'text-slate-300 hover:bg-slate-800 hover:text-white' }}">
                @endif
                    <x-icon name="inventory" :size="20" /> <span>Inventory &amp; stock</span>
                </a>
                @if(auth()->user()->hasPermission('inventory.read'))
                <a href="{{ route('inventory.labels') }}" {!! $navCurrent('inventory.labels') !!} class="flex items-center gap-2 px-3 py-2 min-h-11 rounded-lg {{ request()->routeIs('inventory.labels') ? 'bg-amber-400/10 text-amber-200' : 'text-slate-300 hover:bg-slate-800 hover:text-white' }}">
                @endif
                    <x-icon name="labels" :size="20" /> <span>Barcode &amp; tags</span>
                </a>
                @if(auth()->user()->hasPermission('stones.read'))
                <a href="{{ route('stones.hallmark') }}" {!! $navCurrent('stones.hallmark') !!} class="flex items-center gap-2 px-3 py-2 min-h-11 rounded-lg {{ request()->routeIs('stones.hallmark') ? 'bg-amber-400/10 text-amber-200' : 'text-slate-300 hover:bg-slate-800 hover:text-white' }}">
                @endif
                    <x-icon name="diamonds" :size="20" /> <span>Diamonds &amp; HUID</span>
                </a>
            </div>

            <div>
                <div class="px-3 mb-2 text-xs font-medium text-slate-400">Operations</div>
                @if(auth()->user()->hasPermission('crm.read'))
                <a href="{{ route('crm.index') }}" {!! $navCurrent('crm.*') !!} class="flex items-center gap-2 px-3 py-2 min-h-11 rounded-lg {{ request()->routeIs('crm.*') ? 'bg-amber-400/10 text-amber-200' : 'text-slate-300 hover:bg-slate-800 hover:text-white' }}">
                @endif
                    <x-icon name="crm" :size="20" /> <span>CRM, loyalty &amp; ads</span>
                </a>
                @if(auth()->user()->hasPermission('schemes.read'))
                <a href="{{ route('schemes.index') }}" {!! $navCurrent('schemes.*') !!} class="flex items-center gap-2 px-3 py-2 min-h-11 rounded-lg {{ request()->routeIs('schemes.*') ? 'bg-amber-400/10 text-amber-200' : 'text-slate-300 hover:bg-slate-800 hover:text-white' }}">
                @endif
                    <x-icon name="schemes" :size="20" /> <span>Gold savings schemes</span>
                </a>
                @if(auth()->user()->hasPermission('workshop.read'))
                <a href="{{ route('workshop.index') }}" {!! $navCurrent('workshop.*') !!} class="flex items-center gap-2 px-3 py-2 min-h-11 rounded-lg {{ request()->routeIs('workshop.*') ? 'bg-amber-400/10 text-amber-200' : 'text-slate-300 hover:bg-slate-800 hover:text-white' }}">
                @endif
                    <x-icon name="workshop" :size="20" /> <span>Karigar, custom &amp; repair</span>
                </a>
                @if(auth()->user()->hasPermission('purchases.read'))
                <a href="{{ route('purchases.index') }}" {!! $navCurrent('purchases.*') !!} class="flex items-center gap-2 px-3 py-2 min-h-11 rounded-lg {{ request()->routeIs('purchases.*') ? 'bg-amber-400/10 text-amber-200' : 'text-slate-300 hover:bg-slate-800 hover:text-white' }}">
                @endif
                    <x-icon name="purchases" :size="20" /> <span>Suppliers &amp; purchases</span>
                </a>
            </div>

            <div>
                <div class="px-3 mb-2 text-xs font-medium text-slate-400">Finance &amp; admin</div>
                @if(auth()->user()->hasPermission('finance.read'))
                <a href="{{ route('finance.index') }}" {!! $navCurrent('finance.*') !!} class="flex items-center gap-2 px-3 py-2 min-h-11 rounded-lg {{ request()->routeIs('finance.*') ? 'bg-amber-400/10 text-amber-200' : 'text-slate-300 hover:bg-slate-800 hover:text-white' }}">
                @endif
                    <x-icon name="finance" :size="20" /> <span>Accounts &amp; finance</span>
                </a>
                @if(auth()->user()->hasPermission('staff.read'))
                <a href="{{ route('admin.staff') }}" {!! $navCurrent('admin.staff') !!} class="flex items-center gap-2 px-3 py-2 min-h-11 rounded-lg {{ request()->routeIs('admin.staff') ? 'bg-amber-400/10 text-amber-200' : 'text-slate-300 hover:bg-slate-800 hover:text-white' }}">
                @endif
                    <x-icon name="staff" :size="20" /> <span>Staff &amp; attendance</span>
                </a>
                @if(auth()->user()->hasPermission('branches.read'))
                <a href="{{ route('admin.branches') }}" {!! $navCurrent('admin.branches') !!} class="flex items-center gap-2 px-3 py-2 min-h-11 rounded-lg {{ request()->routeIs('admin.branches') ? 'bg-amber-400/10 text-amber-200' : 'text-slate-300 hover:bg-slate-800 hover:text-white' }}">
                @endif
                    <x-icon name="branches" :size="20" /> <span>Multi-branch</span>
                </a>
                @if(auth()->user()->hasPermission('security.read'))
                <a href="{{ route('admin.security') }}" {!! $navCurrent('admin.security') !!} class="flex items-center gap-2 px-3 py-2 min-h-11 rounded-lg {{ request()->routeIs('admin.security') ? 'bg-amber-400/10 text-amber-200' : 'text-slate-300 hover:bg-slate-800 hover:text-white' }}">
                @endif
                    <x-icon name="security" :size="20" /> <span>Approvals &amp; audit</span>
                </a>
                @if(auth()->user()->hasPermission('approvals.decide'))
                <a href="{{ route('approvals.index') }}" {!! $navCurrent('approvals.*') !!} class="flex items-center gap-2 px-3 py-2 min-h-11 rounded-lg {{ request()->routeIs('approvals.*') ? 'bg-amber-400/10 text-amber-200' : 'text-slate-300 hover:bg-slate-800 hover:text-white' }}">
                @endif
                    <x-icon name="security" :size="20" /> <span>Approvals</span>
                </a>
                @if(auth()->user()->hasPermission('reports.read'))
                <a href="{{ route('admin.reports') }}" {!! $navCurrent('admin.reports') !!} class="flex items-center gap-2 px-3 py-2 min-h-11 rounded-lg {{ request()->routeIs('admin.reports') ? 'bg-amber-400/10 text-amber-200' : 'text-slate-300 hover:bg-slate-800 hover:text-white' }}">
                @endif
                    <x-icon name="reports" :size="20" /> <span>BI reports</span>
                </a>
                @if(auth()->user()->hasPermission('settings.write'))
                <a href="{{ route('settings.index') }}" {!! $navCurrent('settings.*') !!} class="flex items-center gap-2 px-3 py-2 min-h-11 rounded-lg {{ request()->routeIs('settings.*') ? 'bg-amber-400/10 text-amber-200' : 'text-slate-300 hover:bg-slate-800 hover:text-white' }}">
                @endif
                    <x-icon name="settings" :size="20" /> <span>Showroom settings</span>
                </a>
            </div>
        </nav>

        <div class="p-4 border-t border-slate-800 text-xs text-slate-400">
            <div class="font-medium text-slate-200">{{ auth()->user()->name }}</div>
            <div class="capitalize">{{ auth()->user()->role }} · {{ auth()->user()->branch->code ?? 'HQ' }}</div>
            <a href="{{ route('account.mfa') }}" class="inline-block mt-2 text-slate-400 hover:text-amber-200">Account security (2FA){{ auth()->user()->mfa_enabled ? ' · on' : '' }}</a>
        </div>
    </aside>

    <!-- Main content -->
    <div class="flex-1 flex flex-col min-w-0">
        <header class="no-print bg-white border-b border-slate-200 px-4 sm:px-6 py-3 flex items-center justify-between gap-4">
            <div class="flex items-center gap-3 min-w-0">
                <button type="button" class="lg:hidden inline-flex items-center gap-2 border border-slate-300 rounded-lg px-3 py-2 min-h-11 whitespace-nowrap text-xs font-medium text-slate-700" :aria-expanded="sidebarOpen" @click="sidebarOpen = ! sidebarOpen"><x-icon name="menu" /> Menu</button>
                <h1 class="text-base font-medium text-slate-900 truncate">@yield('header', 'Dashboard')</h1>
            </div>

            <div class="flex items-center gap-2 sm:gap-4 text-xs">
                @php($tickerGold24k = \App\Models\MetalRate::latestApprovedRow('Gold', '24K'))
                @php($tickerStale = \App\Models\MetalRate::latestRateIsStale())
                <div class="hidden md:flex items-center gap-3 rounded-lg bg-slate-50 px-3 py-2 font-mono text-slate-600 tabular-nums">
                    <span class="inline-block w-2 h-2 rounded-full {{ $tickerStale ? 'bg-rose-500' : 'bg-emerald-500' }}" role="img" aria-label="{{ $tickerStale ? 'Rate stale' : 'Rate current' }}"></span>
                    <span>24K ₹{{ number_format(\App\Models\MetalRate::latestRate('Gold', '24K'), 0) }}/g</span>
                    <span class="text-slate-300" aria-hidden="true">|</span>
                    <span>22K ₹{{ number_format(\App\Models\MetalRate::latestRate('Gold', '22K'), 0) }}/g</span>
                    <span class="text-slate-300" aria-hidden="true">|</span>
                    <span>Silver ₹{{ number_format(\App\Models\MetalRate::latestRate('Silver', '999'), 0) }}/g</span>
                    <span class="text-slate-300" aria-hidden="true">|</span>
                    <span>as of {{ $tickerGold24k?->effective_at?->timezone('Asia/Kolkata')->format('d M, h:i A') ?? '—' }}</span>
                    @if($tickerStale)
                        <span class="px-2 py-1 rounded-md bg-rose-100 text-rose-700 font-medium">Stale</span>
                    @endif
                </div>
                @if(auth()->user()->hasPermission('pos.read'))
                <a href="{{ route('pos.index') }}" class="inline-flex items-center gap-2 whitespace-nowrap bg-amber-700 hover:bg-amber-800 min-h-11 text-white px-3 sm:px-4 py-2 rounded-lg font-medium transition-colors"><x-icon name="plus" /> New bill</a>
                @endif
                <form action="{{ route('logout') }}" method="POST">
                    @csrf
                    <button type="submit" class="inline-flex items-center min-h-11 whitespace-nowrap text-slate-500 hover:text-slate-900 font-medium px-2 transition-colors">Log out</button>
                </form>
            </div>
        </header>

        <!-- Alerts -->
        @if(session('success') || $errors->any())
        <div class="px-6 pt-6 no-print">
            @if(session('success'))
                <x-alert tone="success">{{ session('success') }}</x-alert>
            @endif
            @if($errors->any())
                <x-alert tone="error">
                    <ul class="list-disc list-inside">
                        @foreach($errors->all() as $err)
                            <li>{{ $err }}</li>
                        @endforeach
                    </ul>
                </x-alert>
            @endif
        </div>
        @endif

        <!-- Page body -->
        <main id="main-content" class="flex-1 px-6 pb-8 pt-2">
            @yield('content')
        </main>
    </div>
</div>
@stack('scripts')
</body>
</html>
