@extends('layouts.app')

@section('header', 'Purchases & suppliers')

@section('content')
<div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
    <div class="space-y-6">
        <div class="bg-white rounded-xl border border-slate-200 p-5">
            <h2 class="text-base font-medium text-slate-800 mb-3">Record purchase invoice</h2>
            @if(auth()->user()->hasPermission('purchases.write'))
<form action="{{ route('purchases.store') }}" method="POST" class="space-y-3 text-xs">
                @csrf
                <x-field name="supplier_id" label="Supplier" type="select" required>
                    @foreach($suppliers as $s)
                        <option value="{{ $s->id }}">{{ $s->name }}</option>
                    @endforeach
                </x-field>
                <div class="grid grid-cols-2 gap-2">
                    <x-field name="branch_id" label="Branch" type="select">
                        @foreach($branches as $b)
                            <option value="{{ $b->id }}">{{ $b->name }}</option>
                        @endforeach
                    </x-field>
                    <x-field name="bill_date" label="Bill date" type="date" value="{{ date('Y-m-d') }}" required />
                </div>
                <div class="grid grid-cols-3 gap-2">
                    <x-field name="metal_type" label="Metal type" type="select">
                        <option>Gold</option>
                        <option>Silver</option>
                        <option>Platinum</option>
                    </x-field>
                    <x-field name="purity" label="Purity" type="text" value="22K" />
                    <x-field name="metal_weight" label="Weight (g)" type="number" step="0.001" required />
                </div>
                <div class="grid grid-cols-2 gap-2">
                    <x-field name="total_amount" label="Total amount (₹)" type="number" step="0.01" required />
                    <x-field name="paid_amount" label="Paid now (₹)" type="number" step="0.01" value="0" />
                </div>
                <button class="w-full bg-amber-700 hover:bg-amber-800 min-h-11 text-white font-medium py-2 rounded-lg">Save purchase bill</button>
            </form>
@endif
        </div>

        <div class="bg-white rounded-xl border border-slate-200 p-5">
            <h2 class="text-base font-medium text-slate-800 mb-3">Add new supplier</h2>
            @if(auth()->user()->hasPermission('purchases.write'))
<form action="{{ route('suppliers.store') }}" method="POST" class="space-y-3 text-xs">
                @csrf
                <x-field name="name" label="Supplier name" type="text" required />
                <div class="grid grid-cols-2 gap-2">
                    <x-field name="phone" label="Phone" type="text" />
                    <x-field name="gstin" label="GSTIN" type="text" />
                </div>
                <x-field name="category" label="Category" type="select">
                    <option value="gold_supplier">Gold supplier</option>
                    <option value="silver_supplier">Silver supplier</option>
                    <option value="diamond_supplier">Diamond supplier</option>
                    <option value="manufacturer">Jewellery manufacturer</option>
                </x-field>
                <button class="w-full bg-amber-700 hover:bg-amber-800 min-h-11 text-white font-medium py-2 rounded-lg">Register supplier</button>
            </form>
@endif
        </div>
    </div>

    <div class="lg:col-span-2 space-y-6">
        <div class="bg-white rounded-xl border border-slate-200 p-5">
            <h2 class="text-base font-medium text-slate-800 mb-3">Purchase bills & supplier payments</h2>
            <table class="w-full text-xs">
                <thead class="bg-slate-50 text-slate-500">
                    <tr><th scope="col" class="px-2 py-2 text-left">Bill #</th><th scope="col" class="px-2 py-2 text-left">Supplier</th><th scope="col" class="px-2 py-2 text-right">Weight</th><th scope="col" class="px-2 py-2 text-right">Total</th><th scope="col" class="px-2 py-2 text-right">Due</th><th scope="col" class="px-2 py-2 text-right">Actions</th></tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @foreach($purchaseInvoices as $pi)
                        @php $due = max(0, $pi->total_amount - $pi->paid_amount); @endphp
                        <tr>
                            <td class="px-2 py-2 font-medium"><span class="font-mono">{{ $pi->bill_no }}</span></td>
                            <td class="px-2 py-2">{{ $pi->supplier->name ?? '' }}</td>
                            <td class="px-2 py-2 text-right">{{ number_format($pi->metal_weight, 2) }}g</td>
                            <td class="px-2 py-2 text-right font-medium">₹{{ number_format($pi->total_amount, 0) }}</td>
                            <td class="px-2 py-2 text-right text-rose-600 font-medium">₹{{ number_format($due, 0) }}</td>
                            <td class="px-2 py-2 text-right whitespace-nowrap">
                                @if($due > 0)
                                    @if(auth()->user()->hasPermission('purchases.pay'))
<form action="{{ route('suppliers.pay') }}" method="POST" class="inline-flex items-end gap-2">
                                        @csrf
                                        <input type="hidden" name="purchase_invoice_id" value="{{ $pi->id }}">
                                        <input type="hidden" name="method" value="bank_transfer">
                                        <input type="hidden" name="payment_date" value="{{ date('Y-m-d') }}">
                                        <div class="w-24">
                                            <x-field name="amount" label="Amount" type="number" :value="$due" id="pay-amount-{{ $pi->id }}" />
                                        </div>
                                        <button class="bg-emerald-700 hover:bg-emerald-800 text-white px-2 py-1 rounded-lg text-xs transition-colors">Pay</button>
                                    </form>
@endif
                                @else
                                    <span class="text-emerald-700 font-medium text-xs">Paid</span>
                                @endif
                                @if(auth()->user()->hasPermission('purchases.delete'))
<form action="{{ route('purchases.destroy', $pi) }}" method="POST" class="inline" onsubmit="return confirm('Delete purchase bill {{ $pi->bill_no }}?');">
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

        <div class="bg-white rounded-xl border border-slate-200 p-5">
            <h3 class="text-sm font-medium text-slate-800 mb-3">Supplier ledger summary</h3>
            <table class="w-full text-xs">
                <thead class="bg-slate-50 text-slate-500">
                    <tr><th scope="col" class="px-2 py-2 text-left">Supplier</th><th scope="col" class="px-2 py-2 text-left">Category / GSTIN</th><th scope="col" class="px-2 py-2 text-right">Total billed</th><th scope="col" class="px-2 py-2 text-right">Outstanding</th><th scope="col" class="px-2 py-2 text-right">Action</th></tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @foreach($suppliers as $s)
                        <tr>
                            <td class="px-2 py-2 font-medium">{{ $s->name }}</td>
                            <td class="px-2 py-2">{{ ucfirst(str_replace('_', ' ', $s->category)) }} · <span class="font-mono text-slate-500">{{ $s->gstin }}</span></td>
                            <td class="px-2 py-2 text-right">₹{{ number_format($s->purchase_invoices_sum_total_amount ?? 0, 0) }}</td>
                            <td class="px-2 py-2 text-right text-rose-600 font-medium">₹{{ number_format(($s->purchase_invoices_sum_total_amount ?? 0) - ($s->purchase_invoices_sum_paid_amount ?? 0), 0) }}</td>
                            <td class="px-2 py-2 text-right whitespace-nowrap">
                                @if(auth()->user()->hasPermission('purchases.delete'))
<form action="{{ route('suppliers.destroy', $s) }}" method="POST" class="inline" onsubmit="return confirm('Delete supplier {{ $s->name }}?');">
                                    @csrf
                                    @method('DELETE')
                                    <button class="text-xs text-rose-600 hover:underline">Delete</button>
                                </form>
@endif
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>
</div>
@endsection
