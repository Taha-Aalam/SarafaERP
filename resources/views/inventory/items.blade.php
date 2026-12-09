@extends('layouts.app')

@section('header', 'Item inventory & stock control')

@section('content')
<div class="space-y-6">
    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
        <!-- Register Individual Piece -->
        <div class="bg-white rounded-xl border border-slate-200 p-5">
            <h2 class="text-base font-medium text-slate-800 mb-3">Register unique jewellery piece</h2>
            @if(auth()->user()->hasPermission('inventory.write'))
<form action="{{ route('inventory.store') }}" method="POST" class="space-y-3 text-xs">
                @csrf
                <x-field name="product_id" label="Product" type="select" required>
                    @foreach($products as $p)
                        <option value="{{ $p->id }}">{{ $p->name }} ({{ $p->purity }} {{ $p->metal_type }})</option>
                    @endforeach
                </x-field>
                <div class="grid grid-cols-2 gap-2">
                    <x-field name="branch_id" id="register_branch_id" label="Branch" type="select" required>
                        @foreach($branches as $b)
                            <option value="{{ $b->id }}">{{ $b->name }}</option>
                        @endforeach
                    </x-field>
                    <x-field name="counter_id" label="Counter" type="select">
                        <option value="">Counter (optional)</option>
                        @foreach($counters as $c)
                            <option value="{{ $c->id }}">{{ $c->name }}</option>
                        @endforeach
                    </x-field>
                </div>
                <div class="grid grid-cols-3 gap-2">
                    <x-field name="gross_weight" label="Gross weight (g)" type="number" step="0.001" required />
                    <x-field name="stone_weight" label="Stone weight (g)" type="number" step="0.001" value="0" />
                    <x-field name="diamond_weight" label="Diamond wt (ct)" type="number" step="0.001" value="0" />
                </div>
                <div class="grid grid-cols-2 gap-2">
                    <x-field name="purity" label="Purity" type="select">
                        <option>22K</option><option>24K</option><option>20K</option><option>18K</option><option>14K</option><option>999</option><option>950</option>
                    </x-field>
                    <x-field name="huid" label="HUID" hint="6 characters" class="font-mono" />
                </div>
                <div class="grid grid-cols-3 gap-2">
                    <x-field name="purchase_cost" label="Purchase cost (₹)" type="number" step="1" value="0" />
                    <x-field name="stone_charge" label="Stone charge (₹)" type="number" step="1" value="0" />
                    <x-field name="diamond_charge" label="Diamond ₹" type="number" step="1" value="0" />
                </div>
                <button class="w-full bg-amber-700 hover:bg-amber-800 min-h-11 text-white font-medium py-2 rounded-lg">Register piece & generate barcode</button>
            </form>
@endif
        </div>

        <!-- Branch / counter Transfer -->
        <div class="bg-white rounded-xl border border-slate-200 p-5">
            <h2 class="text-base font-medium text-slate-800 mb-3">Inter-branch / counter transfer</h2>
            @if(auth()->user()->hasPermission('inventory.write'))
<form action="{{ route('inventory.transfer') }}" method="POST" class="space-y-3 text-xs">
                @csrf
                <x-field name="inventory_item_id" id="transfer_inventory_item_id" label="Item" type="select" required>
                    @foreach($items->where('status', 'available') as $it)
                        <option value="{{ $it->id }}">{{ $it->item_code }} - {{ $it->product->name ?? '' }} ({{ $it->branch->code ?? '' }})</option>
                    @endforeach
                </x-field>
                <x-field name="to_branch_id" label="To branch" type="select" required>
                    @foreach($branches as $b)
                        <option value="{{ $b->id }}">{{ $b->name }}</option>
                    @endforeach
                </x-field>
                <x-field name="to_counter_id" label="To counter" type="select">
                    <option value="">Counter (optional)</option>
                    @foreach($counters as $c)
                        <option value="{{ $c->id }}">{{ $c->name }}</option>
                    @endforeach
                </x-field>
                <x-field name="notes" label="Transfer notes" />
                <button class="w-full bg-amber-700 hover:bg-amber-800 min-h-11 text-white font-medium py-2 rounded-lg">Transfer item</button>
            </form>
@endif

            <h3 class="text-xs font-medium text-slate-600 mt-5 mb-2">Consumable reorder alerts</h3>
            <div class="space-y-2 text-xs">
                @foreach($consumables as $con)
                    <div class="flex justify-between {{ $con->quantity <= $con->reorder_level ? 'text-rose-600 font-medium' : 'text-slate-600' }}">
                        <span>{{ $con->name }}</span>
                        <span>{{ $con->quantity }} {{ $con->unit }} (Min: {{ $con->reorder_level }})</span>
                    </div>
                @endforeach
            </div>
        </div>

        <!-- Stock Adjustment & Verification -->
        <div class="bg-white rounded-xl border border-slate-200 p-5">
            <h2 class="text-base font-medium text-slate-800 mb-3">Stock adjustment & audit</h2>
            @if(auth()->user()->hasPermission('inventory.write'))
<form action="{{ route('inventory.adjust') }}" method="POST" class="space-y-3 text-xs">
                @csrf
                <x-field name="inventory_item_id" id="adjust_inventory_item_id" label="Item" type="select" required>
                    @foreach($items as $it)
                        <option value="{{ $it->id }}">{{ $it->item_code }} - {{ $it->net_weight }}g ({{ $it->status }})</option>
                    @endforeach
                </x-field>
                <x-field name="type" label="Adjustment type" type="select">
                    <option value="verification">Physical stock verification</option>
                    <option value="weight_correction">Weight correction</option>
                    <option value="damaged">Mark damaged</option>
                    <option value="lost">Mark lost</option>
                    <option value="found">Mark found</option>
                </x-field>
                <x-field name="new_weight" label="Corrected net weight (g, optional)" type="number" step="0.001" />
                <x-field name="reason" label="Audit or adjustment reason" required />
                <button class="w-full bg-amber-700 hover:bg-amber-800 min-h-11 text-white font-medium py-2 rounded-lg">Record adjustment</button>
            </form>
@endif
        </div>
    </div>

    <!-- Inventory Table -->
    <div class="bg-white rounded-xl border border-slate-200 p-5">
        <div class="flex flex-wrap items-center justify-between gap-3 mb-4">
            <h2 class="text-base font-medium text-slate-800">Individual jewellery pieces (item-level vault)</h2>
            <form method="GET" class="flex flex-wrap gap-2 text-xs">
                <x-field name="search" label="Search items" hint="Item code, barcode or HUID" :value="request('search')" />
                <x-field name="branch_id" id="filter_branch_id" label="Branch" type="select">
                    <option value="">All branches</option>
                    @foreach($branches as $b)
                        <option value="{{ $b->id }}" {{ request('branch_id') == $b->id ? 'selected' : '' }}>{{ $b->name }}</option>
                    @endforeach
                </x-field>
                <x-field name="status" label="Status" type="select">
                    <option value="">All statuses</option>
                    @foreach(['available', 'reserved', 'sold', 'damaged', 'lost'] as $st)
                        <option value="{{ $st }}" {{ request('status') === $st ? 'selected' : '' }}>{{ ucfirst($st) }}</option>
                    @endforeach
                </x-field>
                <button class="self-end bg-amber-700 hover:bg-amber-800 min-h-11 text-white px-4 py-2 rounded-lg font-medium transition-colors">Filter</button>
            </form>
        </div>

        <div class="overflow-x-auto">
            <table class="w-full text-sm">
                <thead class="text-xs text-slate-500 bg-slate-50">
                    <tr>
                        <th scope="col" class="px-3 py-2 text-left">Item / barcode</th>
                        <th scope="col" class="px-3 py-2 text-left">Product</th>
                        <th scope="col" class="px-3 py-2 text-left">Branch / counter</th>
                        <th scope="col" class="px-3 py-2 text-right">Gross / Net wt</th>
                        <th scope="col" class="px-3 py-2 text-left">HUID</th>
                        <th scope="col" class="px-3 py-2 text-center">Status</th>
                        <th scope="col" class="px-3 py-2 text-right">Action</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @foreach($items as $it)
                        <tr>
                            <td class="px-3 py-2">
                                <div class="font-mono font-medium text-xs text-slate-900">{{ $it->item_code }}</div>
                                <div class="font-mono text-xs text-slate-500">{{ $it->barcode }}</div>
                            </td>
                            <td class="px-3 py-2">
                                <div class="font-medium">{{ $it->product->name ?? '' }}</div>
                                <div class="text-xs text-slate-500">{{ $it->product->metal_type ?? '' }} · {{ $it->purity }}</div>
                            </td>
                            <td class="px-3 py-2 text-xs">{{ $it->branch->code ?? '' }} · {{ $it->counter->name ?? '-' }}</td>
                            <td class="px-3 py-2 text-right text-xs">
                                <div>G: {{ number_format($it->gross_weight, 3) }}g</div>
                                <div class="font-medium text-slate-900">N: {{ number_format($it->net_weight, 3) }}g</div>
                            </td>
                            <td class="px-3 py-2 font-mono text-xs">{{ $it->huid ?? '-' }}</td>
                            <td class="px-3 py-2 text-center">
                                <span class="px-2 py-1 text-xs rounded-md {{ $it->status === 'available' ? 'bg-emerald-100 text-emerald-700' : 'bg-slate-200 text-slate-700' }}">{{ ucfirst($it->status) }}</span>
                            </td>
                            <td class="px-3 py-2 text-right whitespace-nowrap">
                                @if(auth()->user()->hasPermission('inventory.delete'))
<form action="{{ route('inventory.destroy', $it) }}" method="POST" class="inline" onsubmit="return confirm('Delete piece {{ $it->item_code }} ({{ $it->net_weight }}g)?');">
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
        <div class="mt-4">{{ $items->links() }}</div>
    </div>
</div>
@endsection
