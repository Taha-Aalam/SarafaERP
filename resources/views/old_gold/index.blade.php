@extends('layouts.app')

@section('header', 'Old gold exchange')

@section('content')
<div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
    <div class="bg-white rounded-xl border border-slate-200 p-5 h-fit" x-data="{ gross: 10, stone: 0, purityPct: 91.6, rate: {{ $rate24k }}, ded: 2, melt: 1 }">
        <h2 class="text-base font-medium text-slate-800 mb-3">Old gold valuation & registration</h2>
        <form action="{{ route('old_gold.store') }}" method="POST" class="space-y-3 text-xs">
            @csrf
            <div class="grid grid-cols-2 gap-2">
                <select name="branch_id" class="border border-slate-300 rounded-lg px-3 py-2">
                    @foreach($branches as $b)
                        <option value="{{ $b->id }}">{{ $b->name }}</option>
                    @endforeach
                </select>
                <select name="customer_id" class="border border-slate-300 rounded-lg px-3 py-2">
                    <option value="">Walk-in customer</option>
                    @foreach($customers as $c)
                        <option value="{{ $c->id }}">{{ $c->name }}</option>
                    @endforeach
                </select>
            </div>
            <input type="text" name="item_description" required placeholder="Item description (e.g. old 22K bangles)" class="w-full border border-slate-300 rounded-lg px-3 py-2">
            <div class="grid grid-cols-2 gap-2">
                <div>
                    <label class="text-slate-500">Gross wt (g)</label>
                    <input type="number" step="0.001" name="gross_weight" x-model.number="gross" required class="w-full border border-slate-300 rounded-lg px-3 py-2">
                </div>
                <div>
                    <label class="text-slate-500">Stone wt (g)</label>
                    <input type="number" step="0.001" name="stone_weight" x-model.number="stone" class="w-full border border-slate-300 rounded-lg px-3 py-2">
                </div>
            </div>
            <div class="grid grid-cols-3 gap-2">
                <div>
                    <label class="text-slate-500">Tested purity</label>
                    <input type="text" name="tested_purity" value="22K" required class="w-full border border-slate-300 rounded-lg px-2 py-2">
                </div>
                <div>
                    <label class="text-slate-500">Purity %</label>
                    <input type="number" step="0.01" name="purity_pct" x-model.number="purityPct" required class="w-full border border-slate-300 rounded-lg px-2 py-2">
                </div>
                <div>
                    <label class="text-slate-500">24K rate</label>
                    <input type="number" step="0.01" name="applied_rate" x-model.number="rate" required class="w-full border border-slate-300 rounded-lg px-2 py-2">
                </div>
            </div>
            <div class="grid grid-cols-3 gap-2">
                <div>
                    <label class="text-slate-500">Deduction %</label>
                    <input type="number" step="0.1" name="deduction_pct" x-model.number="ded" class="w-full border border-slate-300 rounded-lg px-2 py-2">
                </div>
                <div>
                    <label class="text-slate-500">Melting loss %</label>
                    <input type="number" step="0.1" name="melting_loss_pct" x-model.number="melt" class="w-full border border-slate-300 rounded-lg px-2 py-2">
                </div>
                <div>
                    <label class="text-slate-500">Settlement</label>
                    <select name="settlement_type" class="w-full border border-slate-300 rounded-lg px-2 py-2">
                        <option value="exchange">Exchange</option>
                        <option value="cash">Cash</option>
                        <option value="bank">Bank</option>
                    </select>
                </div>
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
            <button class="w-full bg-amber-700 hover:bg-amber-800 text-white font-medium py-2 rounded-lg">Generate old gold receipt</button>
        </form>
    </div>

    <div class="lg:col-span-2 bg-white rounded-xl border border-slate-200 p-5">
        <h2 class="text-base font-medium text-slate-800 mb-4">Old gold receipts & refinery transfers</h2>
        <div class="overflow-x-auto">
            <table class="w-full text-xs">
                <thead class="bg-slate-50 text-slate-500">
                    <tr>
                        <th class="px-3 py-2 text-left">Receipt #</th>
                        <th class="px-3 py-2 text-left">Customer & item</th>
                        <th class="px-3 py-2 text-right">Net / fine wt</th>
                        <th class="px-3 py-2 text-right">Valuation</th>
                        <th class="px-3 py-2 text-center">Status</th>
                        <th class="px-3 py-2 text-right">Refinery</th>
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
                            <td class="px-3 py-2 text-center"><span class="px-2 py-0.5 rounded-md bg-slate-100">{{ ucfirst(str_replace('_', ' ', $p->status)) }}</span></td>
                            <td class="px-3 py-2 text-right whitespace-nowrap">
                                @if($p->status !== 'refinery_transferred')
                                    <form action="{{ route('old_gold.refinery', $p) }}" method="POST" class="inline-flex gap-1">
                                        @csrf
                                        <input type="text" name="refinery_name" value="MMTC-PAMP" class="border rounded px-2 py-0.5 w-24 text-xs">
                                        <button class="bg-slate-800 text-white px-2 py-0.5 rounded text-xs">Send</button>
                                    </form>
                                @else
                                    <span class="text-emerald-700 font-medium">{{ $p->refinery_name }}</span>
                                @endif
                                <form action="{{ route('old_gold.destroy', $p) }}" method="POST" class="inline" onsubmit="return confirm('Delete old gold purchase {{ $p->receipt_no }}?');">
                                    @csrf
                                    @method('DELETE')
                                    <button class="text-xs text-rose-600 hover:underline ml-1.5">Delete</button>
                                </form>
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

