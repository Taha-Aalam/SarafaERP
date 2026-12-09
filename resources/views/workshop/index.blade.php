@extends('layouts.app')

@section('header', 'Karigar jobs, custom orders & repairs')

@section('content')
<div class="space-y-6">
    <!-- 3 Creation Forms -->
    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
        <!-- Manufacturing Job -->
        <div class="bg-white rounded-xl border border-slate-200 p-5">
            <h2 class="text-sm font-medium text-slate-800 mb-3">New Karigar manufacturing job</h2>
            @if(auth()->user()->hasPermission('workshop.write'))
<form action="{{ route('workshop.mfg.store') }}" method="POST" class="space-y-2 text-xs">
                @csrf
                <div class="grid grid-cols-2 gap-2">
                    <x-field name="branch_id" label="Branch" type="select">
                        @foreach($branches as $b)<option value="{{ $b->id }}">{{ $b->name }}</option>@endforeach
                    </x-field>
                    <x-field name="artisan_id" label="Artisan" type="select">
                        <option value="">Assign artisan</option>
                        @foreach($artisans as $a)<option value="{{ $a->id }}">{{ $a->name }}</option>@endforeach
                    </x-field>
                </div>
                <x-field name="design_name" label="Design name" type="text" required />
                <div class="grid grid-cols-3 gap-2">
                    <x-field name="metal_type" label="Metal type" type="select">
                        <option>Gold</option>
                        <option>Silver</option>
                    </x-field>
                    <x-field name="purity" label="Purity" type="text" value="22K" />
                    <x-field name="issued_weight" label="Issued wt (g)" type="number" step="0.001" required />
                </div>
                <div class="grid grid-cols-2 gap-2">
                    <x-field name="labour_charge" label="Labour charge (₹)" type="number" step="1" />
                    <x-field name="expected_date" label="Expected date" type="date" />
                </div>
                <button class="w-full bg-amber-700 hover:bg-amber-800 min-h-11 text-white py-2 rounded-lg font-medium transition-colors">Issue metal & start job</button>
            </form>
@endif
        </div>

        <!-- Custom Order -->
        <div class="bg-white rounded-xl border border-slate-200 p-5">
            <h2 class="text-sm font-medium text-slate-800 mb-3">New custom jewellery order</h2>
            @if(auth()->user()->hasAnyPermission(['workshop.write','workshop.intake']))
<form action="{{ route('workshop.custom.store') }}" method="POST" class="space-y-2 text-xs">
                @csrf
                <div class="grid grid-cols-2 gap-2">
                    <x-field name="branch_id" label="Branch" type="select">
                        @foreach($branches as $b)<option value="{{ $b->id }}">{{ $b->name }}</option>@endforeach
                    </x-field>
                    <x-field name="customer_id" label="Customer" type="select" required>
                        @foreach($customers as $c)<option value="{{ $c->id }}">{{ $c->name }}</option>@endforeach
                    </x-field>
                </div>
                <x-field name="title" label="Custom design title" type="text" required />
                <div class="grid grid-cols-3 gap-2">
                    <x-field name="metal_type" label="Metal type" type="select">
                        <option>Gold</option>
                        <option>Silver</option>
                        <option>Platinum</option>
                    </x-field>
                    <x-field name="purity" label="Purity" type="text" value="22K" />
                    <x-field name="estimated_weight" label="Estimated wt (g)" type="number" step="0.001" required />
                </div>
                <div class="grid grid-cols-3 gap-2">
                    <div class="space-y-2">
                        <label for="locked_rate" class="block text-xs font-medium text-slate-700">Locked rate (₹/g) @if($canOverrideRate)<span class="text-amber-700">· override</span>@else<span class="text-slate-500">· auto</span>@endif</label>
                        <input id="locked_rate" name="locked_rate" type="number" step="1" value="{{ $rate22k }}" @readonly(!$canOverrideRate) class="w-full border rounded-lg px-3 py-2 text-sm focus:outline-none {{ $canOverrideRate ? 'border-amber-300 bg-amber-50 focus:ring-2 focus:ring-amber-700' : 'border-slate-300 bg-slate-100 text-slate-600' }}">
                        <p class="text-xs text-slate-500">@if($rate22kEffectiveAt) Latest approved 22K rate as of {{ $rate22kEffectiveAt }} @else Latest approved 22K rate @endif</p>
                    </div>
                    <x-field name="estimated_amount" label="Estimated amount (₹)" type="number" step="1" required />
                    <x-field name="advance_paid" label="Advance paid (₹)" type="number" step="1" value="0" />
                </div>
                <button class="w-full bg-amber-700 hover:bg-amber-800 min-h-11 text-white font-medium py-2 rounded-lg">Create custom order</button>
            </form>
@endif
        </div>

        <!-- Repair Job -->
        <div class="bg-white rounded-xl border border-slate-200 p-5">
            <h2 class="text-sm font-medium text-slate-800 mb-3">Register jewellery repair</h2>
            @if(auth()->user()->hasPermission('workshop.write'))
<form action="{{ route('workshop.repair.store') }}" method="POST" class="space-y-2 text-xs">
                @csrf
                <div class="grid grid-cols-2 gap-2">
                    <x-field name="branch_id" label="Branch" type="select">
                        @foreach($branches as $b)<option value="{{ $b->id }}">{{ $b->name }}</option>@endforeach
                    </x-field>
                    <x-field name="customer_id" label="Customer" type="select" required>
                        @foreach($customers as $c)<option value="{{ $c->id }}">{{ $c->name }}</option>@endforeach
                    </x-field>
                </div>
                <x-field name="item_description" label="Jewellery & repair description" type="text" required />
                <div class="grid grid-cols-3 gap-2">
                    <x-field name="receiving_weight" label="Receiving wt (g)" type="number" step="0.001" required />
                    <x-field name="repair_charges" label="Charges (₹)" type="number" step="1" required />
                    <x-field name="expected_delivery" label="Expected delivery" type="date" />
                </div>
                <x-field name="artisan_id" label="Artisan" type="select">
                    <option value="">Assign artisan</option>
                    @foreach($artisans as $a)<option value="{{ $a->id }}">{{ $a->name }}</option>@endforeach
                </x-field>
                <button class="w-full bg-amber-700 hover:bg-amber-800 min-h-11 text-white font-medium py-2 rounded-lg">Log repair job</button>
            </form>
@endif
        </div>
    </div>

    <!-- Lists -->
    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
        <div class="bg-white rounded-xl border border-slate-200 p-5">
            <h3 class="text-sm font-medium text-slate-800 mb-3">Manufacturing job work</h3>
            <div class="space-y-3 text-xs">
                @foreach($manufacturingOrders as $m)
                    <div class="border border-slate-200 rounded-lg p-3">
                        <div class="flex justify-between font-medium"><span class="font-mono">{{ $m->job_no }}</span><span class="text-amber-700">{{ $m->stage }}</span></div>
                        <div class="font-medium mt-1">{{ $m->design_name }} ({{ $m->purity }})</div>
                        <div class="text-slate-500">Issued: {{ $m->issued_weight }}g · Artisan: {{ $m->artisan->name ?? '-' }}</div>
                        <div class="mt-2 flex items-center gap-1">
                            @if(auth()->user()->hasAnyPermission(['workshop.write','workshop.own']))
<form action="{{ route('workshop.mfg.stage', $m) }}" method="POST" class="flex gap-1 flex-1">
                                @csrf
                                <div class="flex-1">
                                    <x-field name="stage" label="Stage" type="select" id="stage-{{ $m->id }}">
                                        @foreach(['metal_issued','stone_setting','polishing','finishing','qc','completed'] as $st)
                                            <option value="{{ $st }}" {{ $m->stage === $st ? 'selected' : '' }}>{{ ucfirst(str_replace('_', ' ', $st)) }}</option>
                                        @endforeach
                                    </x-field>
                                </div>
                                <button class="self-end bg-amber-700 hover:bg-amber-800 text-white px-3 py-2 rounded-lg text-xs font-medium transition-colors">Update</button>
                            </form>
@endif
                            @if(auth()->user()->hasPermission('workshop.delete'))
<form action="{{ route('workshop.mfg.destroy', $m) }}" method="POST" class="inline" onsubmit="return confirm('Delete manufacturing order {{ $m->job_no }}?');">
                                @csrf
                                @method('DELETE')
                                <button class="text-rose-600 hover:underline px-1 py-1">Delete</button>
                            </form>
@endif
                        </div>
                    </div>
                @endforeach
            </div>
        </div>

        <div class="bg-white rounded-xl border border-slate-200 p-5">
            <h3 class="text-sm font-medium text-slate-800 mb-3">Custom jewellery orders</h3>
            <div class="space-y-3 text-xs">
                @foreach($customOrders as $co)
                    <div class="border border-slate-200 rounded-lg p-3">
                        <div class="flex justify-between font-medium"><span class="font-mono">{{ $co->order_no }}</span><span class="text-amber-700">{{ $co->status }}</span></div>
                        <div class="font-medium mt-1">{{ $co->title }}</div>
                        <div class="text-slate-500">{{ $co->customer->name ?? '' }} · Est: ₹{{ number_format($co->estimated_amount, 0) }} (Adv: ₹{{ number_format($co->advance_paid, 0) }})</div>
                        <div class="mt-2 flex items-center gap-1">
                            @if(auth()->user()->hasPermission('workshop.write'))
<form action="{{ route('workshop.custom.status', $co) }}" method="POST" class="flex gap-1 flex-1">
                                @csrf
                                <div class="flex-1">
                                    <x-field name="status" label="Status" type="select" id="custom-status-{{ $co->id }}">
                                        @foreach(['pending_approval','approved','in_production','ready','delivered','cancelled'] as $st)
                                            <option value="{{ $st }}" {{ $co->status === $st ? 'selected' : '' }}>{{ ucfirst(str_replace('_', ' ', $st)) }}</option>
                                        @endforeach
                                    </x-field>
                                </div>
                                <button class="self-end bg-amber-700 hover:bg-amber-800 text-white px-3 py-2 rounded-lg text-xs font-medium transition-colors">Save</button>
                            </form>
@endif
                            @if(auth()->user()->hasPermission('workshop.delete'))
<form action="{{ route('workshop.custom.destroy', $co) }}" method="POST" class="inline" onsubmit="return confirm('Delete custom order {{ $co->order_no }}?');">
                                @csrf
                                @method('DELETE')
                                <button class="text-rose-600 hover:underline px-1 py-1">Delete</button>
                            </form>
@endif
                        </div>
                    </div>
                @endforeach
            </div>
        </div>

        <div class="bg-white rounded-xl border border-slate-200 p-5">
            <h3 class="text-sm font-medium text-slate-800 mb-3">Repair & service jobs</h3>
            <div class="space-y-3 text-xs">
                @foreach($repairJobs as $rj)
                    <div class="border border-slate-200 rounded-lg p-3">
                        <div class="flex justify-between font-medium"><span class="font-mono">{{ $rj->job_no }}</span><span class="text-emerald-700">{{ $rj->status }}</span></div>
                        <div class="font-medium mt-1">{{ $rj->item_description }}</div>
                        <div class="text-slate-500">{{ $rj->customer->name ?? '' }} · Wt: {{ $rj->receiving_weight }}g · ₹{{ number_format($rj->repair_charges, 0) }}</div>
                        <div class="mt-2 flex items-center gap-1">
                            @if(auth()->user()->hasAnyPermission(['workshop.write','workshop.own']))
<form action="{{ route('workshop.repair.status', $rj) }}" method="POST" class="flex gap-1 flex-1">
                                @csrf
                                <div class="flex-1">
                                    <x-field name="status" label="Status" type="select" id="repair-status-{{ $rj->id }}">
                                        @foreach(['received','in_progress','qc','ready','delivered'] as $st)
                                            <option value="{{ $st }}" {{ $rj->status === $st ? 'selected' : '' }}>{{ ucfirst(str_replace('_', ' ', $st)) }}</option>
                                        @endforeach
                                    </x-field>
                                </div>
                                <button class="self-end bg-amber-700 hover:bg-amber-800 text-white px-3 py-2 rounded-lg text-xs font-medium transition-colors">Save</button>
                            </form>
@endif
                            @if(auth()->user()->hasPermission('workshop.delete'))
<form action="{{ route('workshop.repair.destroy', $rj) }}" method="POST" class="inline" onsubmit="return confirm('Delete repair job {{ $rj->job_no }}?');">
                                @csrf
                                @method('DELETE')
                                <button class="text-rose-600 hover:underline px-1 py-1">Delete</button>
                            </form>
@endif
                        </div>
                    </div>
                @endforeach
            </div>
        </div>
    </div>
</div>
@endsection
