@extends('layouts.app')

@section('header', 'Invoices, returns & exchanges')

@section('content')
<div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
    <div class="lg:col-span-2 bg-white rounded-xl border border-slate-200 p-5">
        <div class="flex items-center justify-between mb-4">
            <h2 class="text-base font-medium text-slate-800">All invoices</h2>
            <form method="GET" class="flex gap-2">
                <input type="text" name="search" value="{{ request('search') }}" aria-label="Search invoices" placeholder="Invoice #" class="border border-slate-300 rounded-lg px-3 py-2 min-h-11 bg-white text-sm placeholder:text-slate-500">
                <button class="bg-amber-700 hover:bg-amber-800 min-h-11 text-white px-3 py-2 rounded-lg text-xs font-medium">Search</button>
            </form>
        </div>

        <div class="overflow-x-auto">
            <table class="w-full text-sm">
                <thead class="text-xs text-slate-500 bg-slate-50">
                    <tr>
                        <th scope="col" class="px-3 py-2 text-left">Invoice #</th>
                        <th scope="col" class="px-3 py-2 text-left">Date</th>
                        <th scope="col" class="px-3 py-2 text-left">Customer</th>
                        <th scope="col" class="px-3 py-2 text-right">Total</th>
                        <th scope="col" class="px-3 py-2 text-center">Status</th>
                        <th scope="col" class="px-3 py-2 text-right">Actions</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @foreach($invoices as $inv)
                        <tr>
                            <td class="px-3 py-2 font-medium"><a href="{{ route('pos.invoice', $inv) }}" class="font-mono text-amber-700 hover:underline">{{ $inv->invoice_no }}</a></td>
                            <td class="px-3 py-2 text-xs text-slate-500">{{ $inv->billed_at->format('d M Y') }}</td>
                            <td class="px-3 py-2">{{ $inv->customer->name ?? 'Walk-in' }}</td>
                            <td class="px-3 py-2 text-right font-medium">₹{{ number_format($inv->grand_total, 2) }}</td>
                            <td class="px-3 py-2 text-center">
                                <span class="px-2 py-1 text-xs rounded-md {{ $inv->status === 'paid' ? 'bg-emerald-100 text-emerald-700' : ($inv->status === 'cancelled' ? 'bg-rose-100 text-rose-700' : 'bg-amber-100 text-amber-700') }}">{{ ucfirst($inv->status) }}</span>
                            </td>
                            <td class="px-3 py-2 text-right space-x-2">
                                <a href="{{ route('pos.invoice', $inv) }}" class="text-xs text-slate-600 hover:underline">Print</a>
                                @if($inv->status !== 'cancelled')
                                    @if(auth()->user()->hasPermission('pos.approve'))
<form action="{{ route('pos.cancel', $inv) }}" method="POST" class="inline">
                                        @csrf
                                        <button class="text-xs text-rose-600 hover:underline">Cancel</button>
                                    </form>
@endif
                                @endif
                                @if(auth()->user()->hasPermission('pos.delete'))
<form action="{{ route('pos.invoices.destroy', $inv) }}" method="POST" class="inline" onsubmit="return confirm('Delete invoice {{ $inv->invoice_no }}? This will restore stock.');">
                                    @csrf
                                    @method('DELETE')
                                    <button class="text-xs text-rose-700 font-medium hover:underline">Delete</button>
                                </form>
@endif
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
        <div class="mt-4">{{ $invoices->links() }}</div>
    </div>

    <div class="space-y-6">
        <div class="bg-white rounded-xl border border-slate-200 p-5">
            <h2 class="text-base font-medium text-slate-800 mb-3">Register sales return / exchange</h2>
            @if(auth()->user()->hasAnyPermission(['returns.request','returns.approve']))
<form action="{{ route('pos.returns.store') }}" method="POST" class="space-y-3 text-sm">
                @csrf
                <x-field name="invoice_id" label="Original invoice" type="select" required>
                    @foreach($invoices as $inv)
                        <option value="{{ $inv->id }}">{{ $inv->invoice_no }}, ₹{{ number_format($inv->grand_total, 0) }}</option>
                    @endforeach
                </x-field>
                <div class="grid grid-cols-2 gap-2">
                    <x-field name="return_type" label="Return type" type="select">
                        <option value="refund">Refund</option>
                        <option value="exchange">Exchange</option>
                        <option value="return">Return</option>
                    </x-field>
                    <x-field name="condition" label="Condition" :value="'Good / Intact'" required placeholder="Condition" />
                </div>
                <div class="grid grid-cols-2 gap-2">
                    <x-field name="return_weight" label="Return wt (g)" type="number" step="0.001" required placeholder="Return wt (g)" />
                    <x-field name="tested_purity" label="Tested purity" :value="'22K'" placeholder="Purity" />
                </div>
                <div class="grid grid-cols-2 gap-2">
                    <x-field name="return_value" label="Return value (₹)" type="number" step="0.01" required placeholder="Return value" />
                    <x-field name="refund_amount" label="Refund (₹)" type="number" step="0.01" required placeholder="Refund" />
                </div>
                <x-field name="reason" label="Return reason" required placeholder="Reason" />
                <button class="w-full bg-amber-700 hover:bg-amber-800 min-h-11 text-white py-2 rounded-lg text-sm font-medium">Submit return</button>
            </form>
@endif
        </div>

        <div class="bg-white rounded-xl border border-slate-200 p-5">
            <h3 class="text-sm font-medium text-slate-800 mb-3">Recent returns</h3>
            <div class="space-y-2 text-xs">
                @forelse($returns as $ret)
                    <div class="border-b border-slate-100 pb-2 flex justify-between items-center">
                        <div>
                            <div class="font-mono font-medium">{{ $ret->return_no }} ({{ $ret->return_type }})</div>
                            <div class="text-slate-500"><span class="font-mono">{{ $ret->invoice->invoice_no ?? '' }}</span> · {{ $ret->reason }}</div>
                        </div>
                        <div class="text-right flex items-center gap-2">
                            <span class="font-medium">₹{{ number_format($ret->refund_amount, 0) }}</span>
                            @if(auth()->user()->hasPermission('returns.delete'))
<form action="{{ route('pos.returns.destroy', $ret) }}" method="POST" class="inline" onsubmit="return confirm('Delete return record {{ $ret->return_no }}?');">
                                @csrf
                                @method('DELETE')
                                <button class="text-xs text-rose-600 hover:underline">Delete</button>
                            </form>
@endif
                        </div>
                    </div>
                @empty
                    <div class="text-slate-500">No returns recorded.</div>
                @endforelse
            </div>
        </div>
    </div>
</div>
@endsection

