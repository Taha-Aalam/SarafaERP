@extends('layouts.app')

@section('header', 'Gold, silver & metal rates')

@section('content')
<div class="space-y-6">
    <!-- Top Action Bar -->
    <div class="flex flex-wrap items-center justify-between gap-3 bg-slate-50 border border-slate-200 rounded-xl p-4">
        <div>
            <h2 class="text-sm font-medium text-slate-900">Live showroom rate board</h2>
            <p class="text-xs text-slate-500 mt-1">Rates used across POS billing, jewellery valuation, and old gold exchange.</p>
            <p class="text-xs mt-1 flex flex-wrap items-center gap-2">
                <span class="inline-block w-2 h-2 rounded-full {{ $rateIsStale ? 'bg-rose-500' : 'bg-emerald-500' }}" role="img" aria-label="{{ $rateIsStale ? 'Rate stale' : 'Rate current' }}"></span>
                <span class="text-slate-600">Live source: <span class="font-medium text-slate-800">{{ $rateCityName }}</span> · {{ $liveGold24k?->notes ?? '—' }}</span>
                <span class="text-slate-500">as of {{ $liveGold24k?->effective_at?->timezone('Asia/Kolkata')->format('d M Y, h:i A') ?? 'no approved rate' }} IST</span>
                @if($rateIsStale)
                    <span class="px-2 py-1 rounded-md bg-rose-100 text-rose-700 font-medium">Stale — older than 2h in market hours</span>
                @else
                    <span class="px-2 py-1 rounded-md bg-emerald-100 text-emerald-700 font-medium">Current</span>
                @endif
            </p>
        </div>
        @if(auth()->user()->hasPermission('rates.approve'))
<form action="{{ route('rates.sync') }}" method="POST" class="flex flex-wrap items-end gap-2">
            @csrf
            <div class="w-64">
                <x-field name="city" label="Market hub" type="select">
                    @foreach($cities as $slug => $cName)
                        <option value="{{ $slug }}" {{ ($selectedCity ?? 'india') === $slug ? 'selected' : '' }}>{{ $cName }}</option>
                    @endforeach
                </x-field>
            </div>
            <button type="submit" class="bg-amber-700 hover:bg-amber-800 min-h-11 text-white font-medium text-xs px-4 py-2 rounded-lg flex items-center gap-2 transition-colors">
                <x-icon name="refresh" /> Sync live market rates
            </button>
        </form>
@endif
    </div>

    <!-- Live Rate Cards -->
    <div class="grid grid-cols-2 sm:grid-cols-4 lg:grid-cols-7 gap-3">
        @foreach($currentRates as $label => $val)
            <div class="bg-white rounded-xl border border-slate-200 p-4">
                <div class="text-xs font-medium text-slate-500">{{ $label }}</div>
                <div class="text-2xl font-medium {{ $loop->first ? 'text-amber-700' : 'text-slate-900' }} mt-1">₹{{ number_format($val, 2) }}</div>
                <div class="text-xs text-slate-500">per gram</div>
            </div>
        @endforeach
    </div>

    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
        <!-- Update Rate Form -->
        <div class="bg-white rounded-xl border border-slate-200 p-5">
            <h2 class="text-base font-medium text-slate-800 mb-4">Publish a metal rate</h2>
            @if(auth()->user()->hasAnyPermission(['rates.write','rates.request']))
<form action="{{ route('rates.store') }}" method="POST" class="space-y-3">
                @csrf
                <x-field name="branch_id" label="Branch (leave blank for all branches)" type="select">
                    <option value="">All branches (global rate)</option>
                    @foreach($branches as $b)
                        <option value="{{ $b->id }}">{{ $b->name }}</option>
                    @endforeach
                </x-field>
                <div class="grid grid-cols-2 gap-3">
                    <x-field name="metal_type" label="Metal type" type="select">
                        <option value="Gold">Gold</option>
                        <option value="Silver">Silver</option>
                        <option value="Platinum">Platinum</option>
                    </x-field>
                    <x-field name="purity" label="Purity" type="select">
                        <option value="24K">24K</option>
                        <option value="22K">22K</option>
                        <option value="20K">20K</option>
                        <option value="18K">18K</option>
                        <option value="14K">14K</option>
                        <option value="9K">9K</option>
                        <option value="999">999 (fine silver)</option>
                        <option value="925">925 (Sterling)</option>
                        <option value="950">950 (Platinum)</option>
                    </x-field>
                </div>
                <x-field name="rate_per_gram" label="Rate per gram (₹)" type="number" step="0.01" required placeholder="7850.00" />
                <x-field name="effective_at" label="Effective date & time" type="datetime-local" :value="now()->format('Y-m-d\TH:i')" />
                <label class="flex items-center gap-2 text-xs text-slate-700 pt-1">
                    <input type="checkbox" name="auto_calculate_purities" value="1" checked class="rounded-md text-amber-700">
                    Auto-calculate 22K, 20K, 18K, 14K, 9K when entering 24K gold
                </label>
                <x-field name="notes" label="Notes" type="text" placeholder="Morning IBJA opening rate" />
                <button type="submit" class="w-full bg-amber-700 hover:bg-amber-800 min-h-11 text-white font-medium py-2 rounded-lg text-sm">Publish rate</button>
            </form>
@endif

            <h3 class="text-sm font-medium text-slate-800 mt-6 mb-2">Diamond pricing</h3>
            <div class="space-y-2 text-xs">
                @foreach($diamondConfigs as $dc)
                    <div class="flex justify-between border-b border-slate-100 pb-2">
                        <span>{{ $dc->shape }} · {{ $dc->cut }} · {{ $dc->color }}/{{ $dc->clarity }}</span>
                        <span class="font-medium">₹{{ number_format($dc->rate_per_carat, 0) }}/ct</span>
                    </div>
                @endforeach
            </div>
        </div>

        <!-- Rate History -->
        <div class="lg:col-span-2 bg-white rounded-xl border border-slate-200 p-5">
            <h2 class="text-base font-medium text-slate-800 mb-4">Rate history</h2>
            <div class="overflow-x-auto">
                <table class="w-full text-sm">
                    <thead class="text-xs text-slate-500 bg-slate-50">
                        <tr>
                            <th scope="col" class="px-3 py-2 text-left">Effective at</th>
                            <th scope="col" class="px-3 py-2 text-left">Branch</th>
                            <th scope="col" class="px-3 py-2 text-left">Metal & purity</th>
                            <th scope="col" class="px-3 py-2 text-right">Rate/g</th>
                            <th scope="col" class="px-3 py-2 text-center">Status</th>
                            <th scope="col" class="px-3 py-2 text-right">Action</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @foreach($rates as $r)
                            <tr>
                                <td class="px-3 py-2 text-xs text-slate-600">{{ $r->effective_at->format('d M Y, h:i A') }}</td>
                                <td class="px-3 py-2 text-xs">{{ $r->branch->name ?? 'Global' }}</td>
                                <td class="px-3 py-2 font-medium">{{ $r->metal_type }} {{ $r->purity }}</td>
                                <td class="px-3 py-2 text-right font-medium">₹{{ number_format($r->rate_per_gram, 2) }}</td>
                                <td class="px-3 py-2 text-center">
                                    <span class="px-2 py-1 text-xs rounded-md {{ $r->status === 'approved' ? 'bg-emerald-100 text-emerald-700' : 'bg-amber-100 text-amber-700' }}">{{ ucfirst($r->status) }}</span>
                                </td>
                                <td class="px-3 py-2 text-right space-x-1 whitespace-nowrap">
                                    @if($r->status === 'pending')
                                        @if(auth()->user()->hasPermission('rates.approve'))
<form action="{{ route('rates.approve', $r) }}" method="POST" class="inline">
                                            @csrf
                                            <button type="submit" class="text-xs bg-emerald-700 text-white px-2 py-1 rounded-lg hover:bg-emerald-800">Approve</button>
                                        </form>
@endif
                                    @endif
                                    @if(auth()->user()->hasPermission('rates.delete'))
<form action="{{ route('rates.destroy', $r) }}" method="POST" class="inline" onsubmit="return confirm('Delete this rate entry ({{ $r->metal_type }} {{ $r->purity }} @ ₹{{ $r->rate_per_gram }})?');">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="text-xs bg-rose-50 text-rose-600 border border-rose-200 hover:bg-rose-600 hover:text-white px-2 py-1 rounded-lg transition-colors">Delete</button>
                                    </form>
@endif
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            <div class="mt-4">{{ $rates->links() }}</div>
        </div>
    </div>
</div>
@endsection
