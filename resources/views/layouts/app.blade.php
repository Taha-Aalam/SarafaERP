<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'SarafaERP — Jewellery shop management')</title>
    @fonts
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-screen flex bg-slate-50 text-slate-800 antialiased">
<div class="min-h-screen flex">
    <!-- Sidebar -->
    <aside class="no-print w-64 bg-slate-900 text-slate-300 flex-shrink-0 flex flex-col border-r border-slate-800">
        <div class="px-5 py-4 border-b border-slate-800 flex items-center gap-3">
            <div class="w-9 h-9 rounded-lg bg-amber-400/10 flex items-center justify-center text-amber-400">
                <x-icon name="mark" :size="18" />
            </div>
            <div class="min-w-0">
                <div class="font-medium text-white truncate max-w-[150px]" title="{{ $businessName }}">{{ $businessName }}</div>
                <div class="text-xs text-slate-400 truncate max-w-[150px]" title="{{ $businessTagline }}">{{ $businessTagline }}</div>
            </div>
        </div>

        <nav class="flex-1 overflow-y-auto px-3 py-4 space-y-6 text-sm">
            <div>
                <div class="px-3 mb-2 text-xs font-medium text-slate-500">Overview</div>
                <a href="{{ route('dashboard') }}" class="flex items-center gap-2 px-3 py-2 rounded-lg {{ request()->routeIs('dashboard') ? 'bg-amber-400/10 text-amber-200' : 'text-slate-300 hover:bg-slate-800 hover:text-white' }}">
                    <x-icon name="dashboard" class="w-5" /> <span>Dashboard &amp; analytics</span>
                </a>
                <a href="{{ route('rates.index') }}" class="flex items-center gap-2 px-3 py-2 rounded-lg {{ request()->routeIs('rates.*') ? 'bg-amber-400/10 text-amber-200' : 'text-slate-300 hover:bg-slate-800 hover:text-white' }}">
                    <x-icon name="rates" class="w-5" /> <span>Metal rates</span>
                </a>
            </div>

            <div>
                <div class="px-3 mb-2 text-xs font-medium text-slate-500">Billing &amp; exchange</div>
                <a href="{{ route('pos.index') }}" class="flex items-center gap-2 px-3 py-2 rounded-lg {{ request()->routeIs('pos.index') ? 'bg-amber-400/10 text-amber-200' : 'text-slate-300 hover:bg-slate-800 hover:text-white' }}">
                    <x-icon name="pos" class="w-5" /> <span>Jewellery POS</span>
                </a>
                <a href="{{ route('pos.invoices') }}" class="flex items-center gap-2 px-3 py-2 rounded-lg {{ request()->routeIs('pos.invoices', 'pos.invoice') ? 'bg-amber-400/10 text-amber-200' : 'text-slate-300 hover:bg-slate-800 hover:text-white' }}">
                    <x-icon name="invoices" class="w-5" /> <span>Invoices &amp; returns</span>
                </a>
                <a href="{{ route('old_gold.index') }}" class="flex items-center gap-2 px-3 py-2 rounded-lg {{ request()->routeIs('old_gold.*') ? 'bg-amber-400/10 text-amber-200' : 'text-slate-300 hover:bg-slate-800 hover:text-white' }}">
                    <x-icon name="old-gold" class="w-5" /> <span>Old gold exchange</span>
                </a>
            </div>

            <div>
                <div class="px-3 mb-2 text-xs font-medium text-slate-500">Catalog &amp; vault</div>
                <a href="{{ route('products.index') }}" class="flex items-center gap-2 px-3 py-2 rounded-lg {{ request()->routeIs('products.*') ? 'bg-amber-400/10 text-amber-200' : 'text-slate-300 hover:bg-slate-800 hover:text-white' }}">
                    <x-icon name="product" class="w-5" /> <span>Product master</span>
                </a>
                <a href="{{ route('inventory.index') }}" class="flex items-center gap-2 px-3 py-2 rounded-lg {{ request()->routeIs('inventory.index') ? 'bg-amber-400/10 text-amber-200' : 'text-slate-300 hover:bg-slate-800 hover:text-white' }}">
                    <x-icon name="inventory" class="w-5" /> <span>Inventory &amp; stock</span>
                </a>
                <a href="{{ route('inventory.labels') }}" class="flex items-center gap-2 px-3 py-2 rounded-lg {{ request()->routeIs('inventory.labels') ? 'bg-amber-400/10 text-amber-200' : 'text-slate-300 hover:bg-slate-800 hover:text-white' }}">
                    <x-icon name="labels" class="w-5" /> <span>Barcode &amp; tags</span>
                </a>
                <a href="{{ route('stones.hallmark') }}" class="flex items-center gap-2 px-3 py-2 rounded-lg {{ request()->routeIs('stones.hallmark') ? 'bg-amber-400/10 text-amber-200' : 'text-slate-300 hover:bg-slate-800 hover:text-white' }}">
                    <x-icon name="diamonds" class="w-5" /> <span>Diamonds &amp; HUID</span>
                </a>
            </div>

            <div>
                <div class="px-3 mb-2 text-xs font-medium text-slate-500">Operations</div>
                <a href="{{ route('crm.index') }}" class="flex items-center gap-2 px-3 py-2 rounded-lg {{ request()->routeIs('crm.*') ? 'bg-amber-400/10 text-amber-200' : 'text-slate-300 hover:bg-slate-800 hover:text-white' }}">
                    <x-icon name="crm" class="w-5" /> <span>CRM, loyalty &amp; ads</span>
                </a>
                <a href="{{ route('schemes.index') }}" class="flex items-center gap-2 px-3 py-2 rounded-lg {{ request()->routeIs('schemes.*') ? 'bg-amber-400/10 text-amber-200' : 'text-slate-300 hover:bg-slate-800 hover:text-white' }}">
                    <x-icon name="schemes" class="w-5" /> <span>Gold savings schemes</span>
                </a>
                <a href="{{ route('workshop.index') }}" class="flex items-center gap-2 px-3 py-2 rounded-lg {{ request()->routeIs('workshop.*') ? 'bg-amber-400/10 text-amber-200' : 'text-slate-300 hover:bg-slate-800 hover:text-white' }}">
                    <x-icon name="workshop" class="w-5" /> <span>Karigar, custom &amp; repair</span>
                </a>
                <a href="{{ route('purchases.index') }}" class="flex items-center gap-2 px-3 py-2 rounded-lg {{ request()->routeIs('purchases.*') ? 'bg-amber-400/10 text-amber-200' : 'text-slate-300 hover:bg-slate-800 hover:text-white' }}">
                    <x-icon name="purchases" class="w-5" /> <span>Suppliers &amp; purchases</span>
                </a>
            </div>

            <div>
                <div class="px-3 mb-2 text-xs font-medium text-slate-500">Finance &amp; admin</div>
                <a href="{{ route('finance.index') }}" class="flex items-center gap-2 px-3 py-2 rounded-lg {{ request()->routeIs('finance.*') ? 'bg-amber-400/10 text-amber-200' : 'text-slate-300 hover:bg-slate-800 hover:text-white' }}">
                    <x-icon name="finance" class="w-5" /> <span>Accounts &amp; finance</span>
                </a>
                <a href="{{ route('admin.staff') }}" class="flex items-center gap-2 px-3 py-2 rounded-lg {{ request()->routeIs('admin.staff') ? 'bg-amber-400/10 text-amber-200' : 'text-slate-300 hover:bg-slate-800 hover:text-white' }}">
                    <x-icon name="staff" class="w-5" /> <span>Staff &amp; attendance</span>
                </a>
                <a href="{{ route('admin.branches') }}" class="flex items-center gap-2 px-3 py-2 rounded-lg {{ request()->routeIs('admin.branches') ? 'bg-amber-400/10 text-amber-200' : 'text-slate-300 hover:bg-slate-800 hover:text-white' }}">
                    <x-icon name="branches" class="w-5" /> <span>Multi-branch</span>
                </a>
                <a href="{{ route('admin.security') }}" class="flex items-center gap-2 px-3 py-2 rounded-lg {{ request()->routeIs('admin.security') ? 'bg-amber-400/10 text-amber-200' : 'text-slate-300 hover:bg-slate-800 hover:text-white' }}">
                    <x-icon name="security" class="w-5" /> <span>Approvals &amp; audit</span>
                </a>
                <a href="{{ route('admin.reports') }}" class="flex items-center gap-2 px-3 py-2 rounded-lg {{ request()->routeIs('admin.reports') ? 'bg-amber-400/10 text-amber-200' : 'text-slate-300 hover:bg-slate-800 hover:text-white' }}">
                    <x-icon name="reports" class="w-5" /> <span>BI reports</span>
                </a>
                <a href="{{ route('settings.index') }}" class="flex items-center gap-2 px-3 py-2 rounded-lg {{ request()->routeIs('settings.*') ? 'bg-amber-400/10 text-amber-200' : 'text-slate-300 hover:bg-slate-800 hover:text-white' }}">
                    <x-icon name="settings" class="w-5" /> <span>Showroom settings</span>
                </a>
            </div>
        </nav>

        <div class="p-4 border-t border-slate-800 text-xs text-slate-400">
            <div class="font-medium text-slate-200">{{ auth()->user()->name }}</div>
            <div class="capitalize">{{ auth()->user()->role }} · {{ auth()->user()->branch->code ?? 'HQ' }}</div>
        </div>
    </aside>

    <!-- Main content -->
    <div class="flex-1 flex flex-col min-w-0">
        <header class="no-print bg-white border-b border-slate-200 px-6 py-3 flex items-center justify-between gap-4">
            <h1 class="text-base font-medium text-slate-900 truncate">@yield('header', 'Dashboard')</h1>

            <div class="flex items-center gap-4 text-xs">
                <div class="hidden md:flex items-center gap-3 rounded-lg bg-slate-50 px-3 py-2 font-mono text-slate-600 tabular-nums">
                    <span>24K ₹{{ number_format(\App\Models\MetalRate::latestRate('Gold', '24K'), 0) }}/g</span>
                    <span class="text-slate-300">|</span>
                    <span>22K ₹{{ number_format(\App\Models\MetalRate::latestRate('Gold', '22K'), 0) }}/g</span>
                    <span class="text-slate-300">|</span>
                    <span>Silver ₹{{ number_format(\App\Models\MetalRate::latestRate('Silver', '999'), 0) }}/g</span>
                </div>
                <a href="{{ route('pos.index') }}" class="bg-amber-700 hover:bg-amber-800 text-white px-4 py-2 rounded-lg font-medium transition-colors">+ New bill</a>
                <form action="{{ route('logout') }}" method="POST">
                    @csrf
                    <button type="submit" class="text-slate-500 hover:text-slate-900 font-medium px-2 py-1 transition-colors">Log out</button>
                </form>
            </div>
        </header>

        <!-- Alerts -->
        <div class="px-6 pt-6 no-print">
            @if(session('success'))
                <div class="mb-4 bg-emerald-50 border border-emerald-200 text-emerald-800 px-4 py-3 rounded-lg text-sm flex justify-between">
                    <span>{{ session('success') }}</span>
                </div>
            @endif
            @if($errors->any())
                <div class="mb-4 bg-rose-50 border border-rose-200 text-rose-800 px-4 py-3 rounded-lg text-sm">
                    <ul class="list-disc list-inside">
                        @foreach($errors->all() as $err)
                            <li>{{ $err }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif
        </div>

        <!-- Page body -->
        <main class="flex-1 px-6 pb-8 pt-2">
            @yield('content')
        </main>
    </div>
</div>
@stack('scripts')
</body>
</html>
