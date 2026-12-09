@extends('layouts.app')

@section('header', 'Product master')

@section('content')
<div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
    <div class="bg-white rounded-xl border border-slate-200 p-5 h-fit">
        <h2 class="text-base font-medium text-slate-800 mb-4">Add jewellery product</h2>
        @if(auth()->user()->hasPermission('products.write'))
<form action="{{ route('products.store') }}" method="POST" class="space-y-3 text-sm">
            @csrf
            <div class="grid grid-cols-2 gap-2">
                <x-field name="sku" label="SKU" hint="Example: SKU-RNG-009" class="font-mono" required />
                <x-field name="category_id" label="Category" type="select">
                    @foreach($categories as $c)
                        <option value="{{ $c->id }}">{{ $c->name }}</option>
                    @endforeach
                </x-field>
            </div>
            <x-field name="name" label="Product name" required />
            <div class="grid grid-cols-3 gap-2">
                <x-field name="product_type" label="Product type" type="select">
                    <option>Ring</option><option>Necklace</option><option>Chain</option><option>Bracelet</option><option>Earrings</option><option>Bangles</option><option>Pendant</option><option>Coins</option>
                </x-field>
                <x-field name="metal_type" label="Metal type" type="select">
                    <option>Gold</option><option>Silver</option><option>Platinum</option>
                </x-field>
                <x-field name="purity" label="Purity" type="select">
                    <option>22K</option><option>24K</option><option>20K</option><option>18K</option><option>14K</option><option>999</option><option>950</option>
                </x-field>
            </div>
            <div class="grid grid-cols-3 gap-2">
                <x-field name="making_charge_type" label="Making charge type" type="select">
                    <option value="per_gram">₹/gram</option>
                    <option value="percentage">% gold</option>
                    <option value="fixed">Fixed ₹</option>
                </x-field>
                <x-field name="making_charge_value" label="Making charge value" type="number" step="0.01" required />
                <x-field name="wastage_pct" label="Wastage (%)" type="number" step="0.1" value="2.0" />
            </div>
            <x-field name="supplier_id" label="Supplier" type="select">
                <option value="">No supplier</option>
                @foreach($suppliers as $s)
                    <option value="{{ $s->id }}">{{ $s->name }}</option>
                @endforeach
            </x-field>
            <x-field name="description" label="Description" type="textarea" rows="2"></x-field>
            <button class="w-full bg-amber-700 hover:bg-amber-800 min-h-11 text-white py-2 rounded-lg font-medium">Save product</button>
        </form>
@endif
    </div>

    <div class="lg:col-span-2 bg-white rounded-xl border border-slate-200 p-5">
        <div class="flex items-center justify-between mb-4">
            <h2 class="text-base font-medium text-slate-800">Product catalog</h2>
            <form method="GET" class="flex gap-2">
                <x-field name="search" label="Search products" hint="SKU or product name" :value="request('search')" />
                <button class="self-end bg-amber-700 hover:bg-amber-800 min-h-11 text-white px-4 py-2 rounded-lg font-medium transition-colors">Filter</button>
            </form>
        </div>
        <div class="overflow-x-auto">
            <table class="w-full text-sm">
                <thead class="text-xs text-slate-500 bg-slate-50">
                    <tr>
                        <th scope="col" class="px-3 py-2 text-left">SKU</th>
                        <th scope="col" class="px-3 py-2 text-left">Product</th>
                        <th scope="col" class="px-3 py-2 text-left">Metal / purity</th>
                        <th scope="col" class="px-3 py-2 text-left">Making charge</th>
                        <th scope="col" class="px-3 py-2 text-center">In stock</th>
                        <th scope="col" class="px-3 py-2 text-right">Action</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @foreach($products as $p)
                        <tr>
                            <td class="px-3 py-2 font-mono text-xs">{{ $p->sku }}</td>
                            <td class="px-3 py-2">
                                <div class="font-medium text-slate-800">{{ $p->name }}</div>
                                <div class="text-xs text-slate-500">{{ $p->category->name ?? '' }} · {{ $p->product_type }}</div>
                            </td>
                            <td class="px-3 py-2 text-xs">{{ $p->metal_type }} <span class="px-2 py-1 rounded-md bg-slate-100 text-slate-700 font-medium">{{ $p->purity }}</span></td>
                            <td class="px-3 py-2 text-xs">{{ $p->making_charge_value }} ({{ $p->making_charge_type }}) · W: {{ $p->wastage_pct }}%</td>
                            <td class="px-3 py-2 text-center font-medium {{ $p->available_count > 0 ? 'text-emerald-700' : 'text-rose-600' }}">{{ $p->available_count }}</td>
                            <td class="px-3 py-2 text-right whitespace-nowrap">
                                @if(auth()->user()->hasPermission('products.delete'))
<form action="{{ route('products.destroy', $p) }}" method="POST" class="inline" onsubmit="return confirm('Are you sure you want to delete product {{ $p->sku }} ({{ $p->name }})?');">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="text-xs bg-rose-50 text-rose-700 border border-rose-200 hover:bg-rose-700 hover:text-white px-2 py-1 rounded-md transition-colors">Delete</button>
                                </form>
@endif
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
        <div class="mt-4">{{ $products->links() }}</div>
    </div>
</div>
@endsection
