@extends('layouts.app')

@section('header', 'Diamonds, stones & BIS hallmarking')

@section('content')
<div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
    <!-- Diamonds & Precious Stones -->
    <div class="space-y-6">
        <div class="bg-white rounded-xl border border-slate-200 p-5">
            <h2 class="text-base font-medium text-slate-800 mb-3">Add certified diamond / gemstone</h2>
            @if(auth()->user()->hasPermission('stones.write'))
<form action="{{ route('stones.store') }}" method="POST" class="space-y-3 text-xs">
                @csrf
                <div class="grid grid-cols-3 gap-2">
                    <x-field name="stone_type" label="Stone type" type="select">
                        <option>Diamond</option><option>Ruby</option><option>Emerald</option><option>Sapphire</option><option>Other</option>
                    </x-field>
                    <x-field name="shape" label="Shape" hint="Round or oval" />
                    <x-field name="cut" label="Cut" hint="Ideal or excellent" />
                </div>
                <div class="grid grid-cols-3 gap-2">
                    <x-field name="color" label="Color" hint="E, F or G" />
                    <x-field name="clarity" label="Clarity" hint="VVS1 or VS1" />
                    <x-field name="carat_weight" label="Carat weight" type="number" step="0.001" required />
                </div>
                <div class="grid grid-cols-2 gap-2">
                    <x-field name="certification_lab" label="Certification lab" hint="IGI, GIA or SGL" />
                    <x-field name="certificate_no" label="Certificate number" class="font-mono" />
                </div>
                <div class="grid grid-cols-2 gap-2">
                    <x-field name="cost_price" label="Cost (₹)" type="number" step="1" required />
                    <x-field name="selling_price" label="Selling price (₹)" type="number" step="1" required />
                </div>
                <button class="w-full bg-amber-700 hover:bg-amber-800 min-h-11 text-white font-medium py-2 rounded-lg">Add stone to vault</button>
            </form>
@endif
        </div>

        <div class="bg-white rounded-xl border border-slate-200 p-5">
            <h3 class="text-sm font-medium text-slate-800 mb-3">Diamond & gemstone inventory</h3>
            <div class="overflow-x-auto">
                <table class="w-full text-xs">
                    <thead class="bg-slate-50 text-slate-500">
                        <tr>
                            <th scope="col" class="px-2 py-2 text-left">Code</th>
                            <th scope="col" class="px-2 py-2 text-left">Specs (4Cs)</th>
                            <th scope="col" class="px-2 py-2 text-left">Cert #</th>
                            <th scope="col" class="px-2 py-2 text-right">Price</th>
                            <th scope="col" class="px-2 py-2 text-center">Status</th>
                            <th scope="col" class="px-2 py-2 text-right">Action</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @foreach($stones as $s)
                            <tr>
                                <td class="px-2 py-2 font-mono font-medium">{{ $s->stone_code }}</td>
                                <td class="px-2 py-2">{{ $s->stone_type }} · {{ $s->carat_weight }}ct · {{ $s->color }}/{{ $s->clarity }}</td>
                                <td class="px-2 py-2">{{ $s->certification_lab }} <span class="font-mono">{{ $s->certificate_no }}</span></td>
                                <td class="px-2 py-2 text-right font-medium">₹{{ number_format($s->selling_price, 0) }}</td>
                                <td class="px-2 py-2 text-center"><span class="px-2 py-1 rounded-md bg-slate-100">{{ $s->status }}</span></td>
                                <td class="px-2 py-2 text-right whitespace-nowrap">
                                    @if(auth()->user()->hasPermission('stones.delete'))
<form action="{{ route('stones.destroy', $s) }}" method="POST" class="inline" onsubmit="return confirm('Delete diamond/gemstone {{ $s->stone_code }}?');">
                                        @csrf
                                        @method('DELETE')
                                        <button class="text-rose-700 hover:underline">Delete</button>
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

    <!-- Hallmarking & HUID -->
    <div class="space-y-6">
        <div class="bg-white rounded-xl border border-slate-200 p-5">
            <h2 class="text-base font-medium text-slate-800 mb-3">BIS hallmarking & HUID dispatch / registration</h2>
            @if(auth()->user()->hasPermission('stones.write'))
<form action="{{ route('hallmark.store') }}" method="POST" class="space-y-3 text-xs">
                @csrf
                <x-field name="inventory_item_id" label="Item" type="select" required>
                    @foreach($items as $it)
                        <option value="{{ $it->id }}">{{ $it->item_code }} - {{ $it->product->name ?? '' }}</option>
                    @endforeach
                </x-field>
                <div class="grid grid-cols-2 gap-2">
                    <x-field name="center_name" label="Assaying center" required value="BIS Mumbai Assaying Center" />
                    <x-field name="dispatch_date" label="Dispatch date" type="date" required :value="date('Y-m-d')" />
                </div>
                <div class="grid grid-cols-3 gap-2">
                    <x-field name="huid" label="HUID" hint="6 digits" class="font-mono" />
                    <x-field name="purity_verified" label="Verified purity" value="22K" />
                    <x-field name="charges" label="Charges (₹)" type="number" step="1" value="45" />
                </div>
                <x-field name="status" label="Status" type="select">
                    <option value="verified">Verified & HUID linked</option>
                    <option value="received">Received from center</option>
                    <option value="dispatched">Dispatched to center</option>
                </x-field>
                <button class="w-full bg-amber-700 hover:bg-amber-800 min-h-11 text-white py-2 rounded-lg font-medium">Save hallmark record</button>
            </form>
@endif
        </div>

        <div class="bg-white rounded-xl border border-slate-200 p-5">
            <h3 class="text-sm font-medium text-slate-800 mb-3">Hallmarking & HUID history</h3>
            <div class="overflow-x-auto">
                <table class="w-full text-xs">
                    <thead class="bg-slate-50 text-slate-500">
                        <tr>
                            <th scope="col" class="px-2 py-2 text-left">Item</th>
                            <th scope="col" class="px-2 py-2 text-left">Center</th>
                            <th scope="col" class="px-2 py-2 text-left">HUID</th>
                            <th scope="col" class="px-2 py-2 text-center">Status</th>
                            <th scope="col" class="px-2 py-2 text-right">Action</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @foreach($hallmarks as $h)
                            <tr>
                                <td class="px-2 py-2 font-mono font-medium">{{ $h->inventoryItem->item_code ?? '' }}</td>
                                <td class="px-2 py-2">{{ $h->center_name }}</td>
                                <td class="px-2 py-2 font-mono font-medium text-slate-800">{{ $h->huid ?? '-' }}</td>
                                <td class="px-2 py-2 text-center"><span class="px-2 py-1 rounded-md bg-emerald-100 text-emerald-700">{{ ucfirst($h->status) }}</span></td>
                                <td class="px-2 py-2 text-right whitespace-nowrap">
                                    @if(auth()->user()->hasPermission('stones.delete'))
<form action="{{ route('hallmark.destroy', $h) }}" method="POST" class="inline" onsubmit="return confirm('Delete hallmark record #{{ $h->id }}?');">
                                        @csrf
                                        @method('DELETE')
                                        <button class="text-rose-700 hover:underline">Delete</button>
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
</div>
@endsection
