@extends('layouts.app')

@section('header', 'Customer: ' . $customer->name)

@section('content')
<div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
    <div class="bg-white rounded-xl border border-slate-200 p-5 space-y-4">
        <div>
            <div class="text-xs font-mono text-slate-500">{{ $customer->customer_code }}</div>
            <h2 class="text-base font-medium text-slate-900">{{ $customer->name }}</h2>
            <div class="text-xs text-slate-600 mt-1">{{ $customer->phone }} · {{ $customer->email }}</div>
            <div class="text-xs text-slate-500 mt-1">{{ $customer->address }}</div>
            <div class="mt-2 font-mono text-xs text-slate-500">{{ $customer->group_tier }} member</div>
        </div>

        <div class="border-t border-slate-100 pt-3 text-xs space-y-1">
            <div><span class="text-slate-500">PAN:</span> <span class="font-mono">{{ $customer->pan_number ?? '-' }}</span></div>
            <div><span class="text-slate-500">DOB:</span> {{ $customer->dob?->format('d M Y') ?? '-' }}</div>
            <div><span class="text-slate-500">Anniversary:</span> {{ $customer->anniversary?->format('d M Y') ?? '-' }}</div>
            <div><span class="text-slate-500">Loyalty points:</span> <span class="font-medium text-slate-900">{{ $customer->loyalty_points }}</span></div>
            <div><span class="text-slate-500">Outstanding:</span> <span class="font-medium text-rose-600">₹{{ number_format($customer->outstanding_balance, 2) }}</span></div>
        </div>

        @if(auth()->user()->hasPermission('crm.loyalty'))
<form action="{{ route('crm.loyalty', $customer) }}" method="POST" class="border-t border-slate-100 pt-3 space-y-3">
            @csrf
            <div class="text-xs font-medium text-slate-700">Adjust / redeem loyalty points</div>
            <div class="grid grid-cols-2 gap-2">
                <x-field name="type" label="Type" type="select">
                    <option value="earn">Add points</option>
                    <option value="redeem">Redeem points</option>
                </x-field>
                <x-field name="points" label="Points" type="number" min="1" required placeholder="Points" />
            </div>
            <x-field name="description" label="Reason / reference" required placeholder="Reason / reference" />
            <button class="w-full bg-amber-700 hover:bg-amber-800 min-h-11 text-white py-2 rounded-lg text-sm font-medium">Update points</button>
        </form>
@endif
    </div>

    <div class="lg:col-span-2 space-y-6">
        <div class="bg-white rounded-xl border border-slate-200 p-5">
            <h3 class="text-sm font-medium text-slate-800 mb-3">Purchase history</h3>
            <table class="w-full text-xs">
                <thead class="bg-slate-50 text-slate-500">
                    <tr><th scope="col" class="px-2 py-2 text-left">Invoice</th><th scope="col" class="px-2 py-2 text-left">Date</th><th scope="col" class="px-2 py-2 text-right">Amount</th><th scope="col" class="px-2 py-2 text-center">Status</th></tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @foreach($customer->invoices as $inv)
                        <tr>
                            <td class="px-2 py-2 font-medium"><a href="{{ route('pos.invoice', $inv) }}" class="font-mono text-amber-700 hover:underline">{{ $inv->invoice_no }}</a></td>
                            <td class="px-2 py-2">{{ $inv->billed_at->format('d M Y') }}</td>
                            <td class="px-2 py-2 text-right font-medium">₹{{ number_format($inv->grand_total, 2) }}</td>
                            <td class="px-2 py-2 text-center">{{ ucfirst($inv->status) }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>

        <div class="bg-white rounded-xl border border-slate-200 p-5">
            <h3 class="text-sm font-medium text-slate-800 mb-3">Loyalty ledger</h3>
            <div class="space-y-2 text-xs">
                @foreach($customer->loyaltyTransactions as $lt)
                    <div class="flex justify-between border-b border-slate-100 pb-1">
                        <span>{{ $lt->description }} ({{ ucfirst($lt->type) }})</span>
                        <span class="font-medium {{ $lt->type === 'redeem' ? 'text-rose-600' : 'text-emerald-700' }}">{{ $lt->type === 'redeem' ? '-' : '+' }}{{ $lt->points }}</span>
                    </div>
                @endforeach
            </div>
        </div>
    </div>
</div>
@endsection

