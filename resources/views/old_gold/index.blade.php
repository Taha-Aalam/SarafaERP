@extends('layouts.app')

@section('header', 'Old gold exchange')

@section('content')
<div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
    <div class="bg-white rounded-xl border border-slate-200 p-5 h-fit" x-data="{ gross: 10, stone: 0, purityPct: 91.6, rate: {{ $rate24k }}, ded: 2, melt: 1 }">
        <h2 class="text-base font-medium text-slate-800 mb-3">Old gold valuation & registration</h2>
        @if(auth()->user()->hasAnyPermission(['oldgold.write','oldgold.approve']))
<form action="{{ route('old_gold.store') }}" method="POST" class="space-y-3 text-xs">
            @csrf
            <div class="grid grid-cols-2 gap-2">
                <x-field name="branch_id" label="Branch" type="select">
                    @foreach($branches as $b)
                        <option value="{{ $b->id }}">{{ $b->name }}</option>
                    @endforeach
                </x-field>
                <x-field name="customer_id" label="Customer" type="select">
                    <option value="">Walk-in customer</option>
                    @foreach($customers as $c)
                        <option value="{{ $c->id }}">{{ $c->name }}</option>
                    @endforeach
                </x-field>
            </div>
            <x-field name="item_description" label="Item description" type="text" required placeholder="Old 22K bangles" />
            <div class="grid grid-cols-2 gap-2">
                <x-field name="gross_weight" label="Gross wt (g)" type="number" step="0.001" required x-model.number="gross" />
                <x-field name="stone_weight" label="Stone wt (g)" type="number" step="0.001" x-model.number="stone" />
            </div>
            <div class="grid grid-cols-3 gap-2">
                <x-field name="tested_purity" label="Tested purity" type="text" :value="'22K'" required />
                <x-field name="purity_pct" label="Purity %" type="number" step="0.01" required x-model.number="purityPct" />
                <div class="space-y-2">
                    <label for="applied_rate" class="block text-xs font-medium text-slate-700">24K rate (₹/g) * @if($canOverrideRate)<span class="text-amber-700">· override</span>@else<span class="text-slate-500">· auto</span>@endif</label>
                    <input id="applied_rate" name="applied_rate" type="number" step="0.01" required x-model.number="rate" @readonly(!$canOverrideRate) class="w-full border rounded-lg px-3 py-2 text-sm focus:outline-none {{ $canOverrideRate ? 'border-amber-300 bg-amber-50 focus:ring-2 focus:ring-amber-700' : 'border-slate-300 bg-slate-100 text-slate-600' }}">
                    <p class="text-xs text-slate-500">@if($rate24kEffectiveAt) Latest approved 24K rate as of {{ $rate24kEffectiveAt }} @else Latest approved 24K rate @endif</p>
                    <p class="text-xs text-amber-700" x-show="Math.abs(rate - {{ $rate24k }}) > 0.005">Override · approved ₹{{ number_format($rate24k, 2) }}/g</p>
                </div>
            </div>
            <div class="grid grid-cols-3 gap-2">
                <x-field name="deduction_pct" label="Deduction %" type="number" step="0.1" x-model.number="ded" />
                <x-field name="melting_loss_pct" label="Melting loss %" type="number" step="0.1" x-model.number="melt" />
                <x-field name="settlement_type" label="Settlement" type="select">
                    <option value="exchange">Exchange</option>
                    <option value="cash">Cash</option>
                    <option value="bank">Bank</option>
                </x-field>
            </div>

            <div class="bg-amber-50 border border-amber-200 rounded-lg p-3 space-y-1">
                <div class="flex justify-between"><span>Net weight:</span><span class="font-medium" x-text="(gross - stone).toFixed(3) + ' g'"></span></div>
                <div class="flex justify-between"><span>Fine gold weight:</span><span class="font-medium" x-text="((gross - stone) * (purityPct/100)).toFixed(3) + ' g'"></span></div>
                <div class="flex justify-between text-sm font-medium text-amber-800 border-t border-amber-200 pt-1">
                    <span>Estimated valuation:</span>
                    <span>₹<span x-text="Math.round(((gross - stone) * (purityPct/100)) * (1 - (ded + melt)/100) * rate).toLocaleString('en-IN')"></span></span>
                </div>
            </div>

            <label class="flex items-center gap-2 text-slate-600">
                <input type="checkbox" name="customer_declaration" value="1" checked required>
                Customer ownership consent & KYC declaration obtained
            </label>
            <button type="submit" class="w-full bg-amber-700 hover:bg-amber-800 min-h-11 text-white font-medium py-2 rounded-lg">Generate old gold receipt</button>
        </form>
@endif
    </div>

    <div class="lg:col-span-2 bg-white rounded-xl border border-slate-200 p-5">
        <h2 class="text-base font-medium text-slate-800 mb-4">Old gold receipts & refinery transfers</h2>
        <div class="overflow-x-auto">
            <table class="w-full text-xs">
                <thead class="bg-slate-50 text-slate-500">
                    <tr>
                        <th scope="col" class="px-3 py-2 text-left">Receipt #</th>
                        <th scope="col" class="px-3 py-2 text-left">Customer & item</th>
                        <th scope="col" class="px-3 py-2 text-right">Net / fine wt</th>
                        <th scope="col" class="px-3 py-2 text-right">Valuation</th>
                        <th scope="col" class="px-3 py-2 text-center">Status</th>
                        <th scope="col" class="px-3 py-2 text-right">Refinery</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @foreach($purchases as $p)
                        <tr>
                            <td class="px-3 py-2 font-medium">{{ $p->receipt_no }}</td>
                            <td class="px-3 py-2">
                                <div class="font-medium">{{ $p->customer->name ?? 'Walk-in' }}</div>
                                <div class="text-slate-500">{{ $p->item_description }} ({{ $p->tested_purity }})</div>
                            </td>
                            <td class="px-3 py-2 text-right">{{ number_format($p->net_weight, 3) }}g / <span class="text-amber-700 font-medium">{{ number_format($p->fine_gold_weight, 3) }}g</span></td>
                            <td class="px-3 py-2 text-right font-medium">₹{{ number_format($p->valuation_amount, 2) }}</td>
                            <td class="px-3 py-2 text-center"><span class="px-2 py-1 rounded-md bg-slate-100">{{ ucfirst(str_replace('_', ' ', $p->status)) }}</span></td>
                            <td class="px-3 py-2 text-right whitespace-nowrap">
                                @if($p->status !== 'refinery_transferred')
                                    @if(auth()->user()->hasAnyPermission(['oldgold.write','oldgold.approve']))
<form action="{{ route('old_gold.refinery', $p) }}" method="POST" class="inline-flex gap-1">
                                        @csrf
                                        <div class="w-24">
                                            <x-field name="refinery_name" label="Refinery name" :value="'MMTC-PAMP'" />
                                        </div>
                                        <button class="self-end bg-amber-700 hover:bg-amber-800 text-white px-3 py-2 rounded-lg text-xs font-medium transition-colors">Send</button>
                                    </form>
@endif
                                @else
                                    <span class="text-emerald-700 font-medium">{{ $p->refinery_name }}</span>
                                @endif
                                @if(auth()->user()->hasPermission('oldgold.delete'))
<form action="{{ route('old_gold.destroy', $p) }}" method="POST" class="inline" onsubmit="return confirm('Delete old gold purchase {{ $p->receipt_no }}?');">
                                    @csrf
                                    @method('DELETE')
                                    <button class="text-xs text-rose-600 hover:underline ml-2">Delete</button>
                                </form>
@endif
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
        <div class="mt-4">{{ $purchases->links() }}</div>
    </div>
</div>
@endsection
