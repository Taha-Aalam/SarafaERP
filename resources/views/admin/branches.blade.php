@extends('layouts.app')

@section('header', 'Multi-branch showrooms')

@section('content')
<div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
    <div class="bg-white rounded-xl border border-slate-200 p-5 h-fit">
        <h2 class="text-base font-medium text-slate-800 mb-3">Register new showroom</h2>
        @if(auth()->user()->hasPermission('branches.write'))
<form action="{{ route('admin.branches.store') }}" method="POST" class="space-y-3 text-xs">
            @csrf
            <x-field name="name" label="Showroom name" required />
            <div class="grid grid-cols-2 gap-2">
                <x-field name="code" label="Code" hint="e.g. DEL-CP" required />
                <x-field name="phone" label="Phone" type="tel" />
            </div>
            <div class="grid grid-cols-2 gap-2">
                <x-field name="city" label="City" />
                <x-field name="state" label="State" :value="'Maharashtra'" />
            </div>
            <x-field name="gstin" label="Branch GSTIN" class="font-mono" />
            <x-field name="address" label="Address" type="textarea" rows="2" />
            <button type="submit" class="w-full inline-flex items-center justify-center gap-2 bg-amber-700 hover:bg-amber-800 min-h-11 text-white font-medium py-2 rounded-lg">
                <x-icon name="plus" /> Add branch
            </button>
        </form>
@endif
    </div>

    <div class="lg:col-span-2 space-y-4">
        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
            @foreach($branches as $b)
                <div class="bg-white rounded-xl border border-slate-200 p-5">
                    <div class="flex justify-between items-start">
                        <div>
                            <div class="font-medium text-slate-900">{{ $b->name }}</div>
                            <div class="text-xs text-slate-500"><span class="font-mono">{{ $b->code }}</span> · {{ $b->city }}, {{ $b->state }}</div>
                        </div>
                        <div class="flex items-center gap-2">
                            @if($b->is_head_office)
                                <span class="px-2 py-1 text-xs rounded-md bg-amber-100 text-amber-800 font-medium">Head office</span>
                            @else
                                @if(auth()->user()->hasPermission('branches.delete'))
<form action="{{ route('admin.branches.destroy', $b) }}" method="POST" class="inline" onsubmit="return confirm('Delete branch {{ $b->name }}?');">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="text-xs text-rose-600 hover:underline">Delete</button>
                                </form>
@endif
                            @endif
                        </div>
                    </div>
                    <div class="grid grid-cols-3 gap-2 mt-4 pt-3 border-t border-slate-100 text-xs">
                        <div><div class="text-slate-500">Sales</div><div class="font-medium">₹{{ number_format($b->total_sales ?? 0, 0) }}</div></div>
                        <div><div class="text-slate-500">Stock wt</div><div class="font-medium">{{ number_format($b->total_net_weight ?? 0, 2) }}g</div></div>
                        <div><div class="text-slate-500">Staff</div><div class="font-medium">{{ $b->users_count }}</div></div>
                    </div>
                </div>
            @endforeach
        </div>
    </div>
</div>
@endsection
