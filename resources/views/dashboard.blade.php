@extends('layouts.app')

@section('header', 'Executive dashboard & analytics')

@section('content')
<div class="space-y-6">
    <!-- Branch Filter -->
    <div class="flex flex-wrap items-center justify-between gap-3">
        <form method="GET" class="flex items-center gap-2">
            <x-field name="branch_id" label="Branch" type="select" onchange="this.form.submit()">
                <option value="">All branches (consolidated)</option>
                @foreach($branches as $b)
                    <option value="{{ $b->id }}" {{ $branchId == $b->id ? 'selected' : '' }}>{{ $b->name }} ({{ $b->code }})</option>
                @endforeach
            </x-field>
        </form>
        <div class="flex items-center gap-2 text-xs">
            @if($pendingApprovals > 0 && auth()->user()->hasPermission('security.read'))
                <a href="{{ route('admin.security') }}" class="inline-flex items-center gap-2 px-3 py-2 rounded-md text-xs text-amber-700 bg-amber-50 hover:bg-amber-100">
                    <x-icon name="alert" /> {{ $pendingApprovals }} pending approvals
                </a>
            @endif
            @if(auth()->user()->hasPermission('approvals.decide'))
                <a href="{{ route('approvals.index') }}" class="inline-flex items-center gap-2 px-3 py-2 rounded-md text-xs text-amber-700 bg-amber-50 hover:bg-amber-100">
                    <x-icon name="alert" /> Pending approvals ({{ $pendingApprovals }})
                </a>
            @endif
            @if($lowConsumables > 0)
                <a href="{{ route('inventory.index') }}" class="inline-flex items-center gap-2 px-3 py-2 rounded-md text-xs text-rose-700 bg-rose-50 hover:bg-rose-100">
                    <x-icon name="package" /> {{ $lowConsumables }} low consumables
                </a>
            @endif
        </div>
    </div>

    {{-- Rupee precision is deliberate: KPI headlines use 0 decimals; invoice totals use 2 decimals. --}}
    <!-- Primary KPIs -->
    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
        <div class="bg-white rounded-xl border border-slate-200 p-4">
            <div class="text-xs font-medium text-slate-500">Total sales today</div>
            <div class="text-2xl font-medium text-slate-900 mt-2">₹{{ number_format($todaySales, 0) }}</div>
            <div class="text-xs text-slate-500 mt-2">Est. profit ₹{{ number_format($todayProfitEstimate, 0) }}</div>
        </div>
        <div class="bg-white rounded-xl border border-slate-200 p-4">
            <div class="text-xs font-medium text-slate-500">Current stock valuation</div>
            <div class="text-2xl font-medium text-slate-900 mt-2">₹{{ number_format($stockValuation, 0) }}</div>
            <div class="text-xs text-slate-500 mt-1">{{ $availableItems->count() }} pieces in vault</div>
        </div>
        <div class="bg-white rounded-xl border border-slate-200 p-4">
            <div class="text-xs font-medium text-slate-500">Metal inventory weight</div>
            <div class="text-2xl font-medium text-slate-900 mt-2">{{ number_format($goldWeight, 2) }}g <span class="text-xs font-normal text-amber-700">Gold</span></div>
            <div class="text-xs text-slate-500 mt-1">{{ number_format($silverWeight, 1) }}g Silver · {{ number_format($diamondCarats, 2) }} ct Diamond</div>
        </div>
        <div class="bg-white rounded-xl border border-slate-200 p-4">
            <div class="text-xs font-medium text-slate-500">Receivables & payables</div>
            <div class="text-2xl font-medium text-rose-700 mt-2">₹{{ number_format($outstandingCustomer, 0) }} <span class="text-xs font-normal text-slate-500">Due</span></div>
            <div class="text-xs text-slate-500 mt-1">Supplier due ₹{{ number_format($supplierOutstanding, 0) }}</div>
        </div>
    </div>

    <!-- Secondary KPIs -->
    <div class="bg-white rounded-xl border border-slate-200 p-5">
        <div class="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-6 gap-4 lg:gap-0 lg:divide-x lg:divide-slate-100">
            <div class="lg:px-4 lg:first:pl-0">
                <div class="text-xs text-slate-500">Gold sales</div>
                <div class="text-base font-medium text-slate-900 mt-1">₹{{ number_format($metalSales['Gold']->total ?? 0, 0) }}</div>
            </div>
            <div class="lg:px-4">
                <div class="text-xs text-slate-500">Silver sales</div>
                <div class="text-base font-medium text-slate-900 mt-1">₹{{ number_format($metalSales['Silver']->total ?? 0, 0) }}</div>
            </div>
            <div class="lg:px-4">
                <div class="text-xs text-slate-500">Diamond sales</div>
                <div class="text-base font-medium text-slate-900 mt-1">₹{{ number_format($diamondSales, 0) }}</div>
            </div>
            <div class="lg:px-4">
                <div class="text-xs text-slate-500">Total purchases</div>
                <div class="text-base font-medium text-slate-900 mt-1">₹{{ number_format($totalPurchaseValue, 0) }}</div>
            </div>
            <div class="lg:px-4">
                <div class="text-xs text-slate-500">Old gold exchange</div>
                <div class="text-base font-medium text-slate-900 mt-1">{{ $oldGoldCount }} · ₹{{ number_format($oldGoldValue, 0) }}</div>
            </div>
            <div class="lg:px-4">
                <div class="text-xs text-slate-500">Pending orders / repairs</div>
                <div class="text-base font-medium text-slate-900 mt-1">{{ $pendingOrders }} / {{ $pendingRepairs }}</div>
            </div>
        </div>
    </div>

    <!-- Charts -->
    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
        <div class="lg:col-span-2 bg-white rounded-xl border border-slate-200 p-5">
            <h2 class="text-sm font-medium text-slate-800 mb-4">24K gold rate movement (₹/g)</h2>
            <canvas id="rateChart" height="140" role="img" aria-label="24 karat gold rate trend in rupees per gram"></canvas>
        </div>
        <div class="bg-white rounded-xl border border-slate-200 p-5">
            <h2 class="text-sm font-medium text-slate-800 mb-4">Sales vs purchases (₹)</h2>
            <canvas id="salesPurchaseChart" height="140" role="img" aria-label="Sales and purchases comparison in rupees"></canvas>
        </div>
    </div>

    <!-- Branch & Staff Sales + Recent Invoices -->
    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
        <div class="bg-white rounded-xl border border-slate-200 p-5">
            <h2 class="text-sm font-medium text-slate-800 mb-3">Branch sales</h2>
            <div class="space-y-3">
                @foreach($branchSales as $b)
                    <div class="flex items-center justify-between text-sm border-b border-slate-100 pb-2">
                        <div>
                            <div class="font-medium text-slate-800">{{ $b->name }}</div>
                            <div class="text-xs text-slate-500">{{ $b->code }}</div>
                        </div>
                        <div class="font-medium text-slate-900">₹{{ number_format($b->total_sales ?? 0, 0) }}</div>
                    </div>
                @endforeach
            </div>
            <h2 class="text-sm font-medium text-slate-800 mt-5 mb-3">Top salespeople</h2>
            <div class="space-y-2">
                @foreach($staffSales as $s)
                    <div class="flex items-center justify-between text-sm">
                        <span class="text-slate-700">{{ $s->name }}</span>
                        <span class="font-medium text-amber-700">₹{{ number_format($s->total_sales ?? 0, 0) }}</span>
                    </div>
                @endforeach
            </div>
        </div>

        <div class="lg:col-span-2 bg-white rounded-xl border border-slate-200 p-5">
            <div class="flex items-center justify-between mb-3">
                <h2 class="text-sm font-medium text-slate-800">Recent invoices</h2>
                <a href="{{ route('pos.invoices') }}" class="inline-flex items-center gap-2 text-xs text-amber-700 font-medium hover:underline">View all <x-icon name="arrow-right" /></a>
            </div>
            <div class="overflow-x-auto">
                <table class="w-full text-sm">
                    <thead class="text-xs text-slate-500 bg-slate-50">
                        <tr>
                            <th scope="col" class="px-3 py-2 text-left">Invoice #</th>
                            <th scope="col" class="px-3 py-2 text-left">Customer</th>
                            <th scope="col" class="px-3 py-2 text-left">Branch</th>
                            <th scope="col" class="px-3 py-2 text-right">Amount</th>
                            <th scope="col" class="px-3 py-2 text-center">Status</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @forelse($recentInvoices as $inv)
                            <tr class="hover:bg-slate-50">
                                <td class="px-3 py-2 font-medium"><a href="{{ route('pos.invoice', $inv) }}" class="text-amber-700 hover:underline">{{ $inv->invoice_no }}</a></td>
                                <td class="px-3 py-2">{{ $inv->customer->name ?? 'Walk-in' }}</td>
                                <td class="px-3 py-2 text-slate-500">{{ $inv->branch->code ?? '' }}</td>
                                <td class="px-3 py-2 text-right font-medium">₹{{ number_format($inv->grand_total, 2) }}</td>
                                <td class="px-3 py-2 text-center">
                                    <span class="px-2 py-1 text-xs rounded-md bg-emerald-100 text-emerald-700 capitalize">{{ $inv->status }}</span>
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="5" class="px-3 py-4 text-center text-slate-500">No invoices yet</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>
@endsection

@push('scripts')
@vite('resources/js/chart.js')
<script>
document.addEventListener('DOMContentLoaded', () => {
    const styles = getComputedStyle(document.documentElement);
    const grid = styles.getPropertyValue('--color-slate-200').trim();
    const tick = { color: styles.getPropertyValue('--color-slate-500').trim(), font: { family: 'Instrument Sans', size: 10, maxRotation: 0, minRotation: 0 } };
    const amber = styles.getPropertyValue('--color-amber-700').trim();
    const amberFill = `color-mix(in oklch, ${amber} 8%, transparent)`;
    const neutralBar = styles.getPropertyValue('--color-slate-300').trim();
    const reduceMotion = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
    const rateCtx = document.getElementById('rateChart');
    if (rateCtx && window.Chart) {
        new window.Chart(rateCtx, {
            type: 'line',
            data: {
                labels: @json($rateHistory->map(fn($r) => $r->effective_at->format('d M'))),
                datasets: [{
                    label: '24K gold (₹/g)',
                    data: @json($rateHistory->pluck('rate_per_gram')),
                    borderColor: amber,
                    backgroundColor: amberFill,
                    borderWidth: 2,
                    pointRadius: 2,
                    pointBackgroundColor: amber,
                    fill: true,
                    tension: 0.35
                }]
            },
            options: {
                responsive: true,
                animation: reduceMotion ? false : true,
                plugins: { legend: { display: false } },
                scales: {
                    x: { grid: { display: false }, ticks: tick },
                    y: { grid: { color: grid }, border: { display: false }, ticks: tick }
                }
            }
        });
    }

    const spCtx = document.getElementById('salesPurchaseChart');
    if (spCtx && window.Chart) {
        new window.Chart(spCtx, {
            type: 'bar',
            data: {
                labels: ['Sales', 'Purchases', 'Old gold', 'Stock'],
                datasets: [{
                    label: 'Value (₹)',
                    data: [{{ $totalSales }}, {{ $totalPurchaseValue }}, {{ $oldGoldValue }}, {{ $stockValuation }}],
                    backgroundColor: [amber, neutralBar, neutralBar, neutralBar],
                    borderRadius: 0,
                    barPercentage: 0.6
                }]
            },
            options: {
                responsive: true,
                animation: reduceMotion ? false : true,
                plugins: { legend: { display: false } },
                scales: {
                    x: { grid: { display: false }, ticks: tick },
                    y: { grid: { color: grid }, border: { display: false }, ticks: tick }
                }
            }
        });
    }
});
</script>
@endpush

