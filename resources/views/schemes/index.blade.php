@extends('layouts.app')

@section('header', 'Gold savings schemes')

@section('content')
<div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
    <div class="bg-white rounded-xl border border-slate-200 p-5 h-fit">
        <h2 class="text-base font-medium text-slate-800 mb-3">Enroll customer in gold scheme</h2>
        @if(auth()->user()->hasPermission('schemes.write'))
<form action="{{ route('schemes.store') }}" method="POST" class="space-y-3 text-xs">
            @csrf
            <x-field name="branch_id" label="Branch" type="select">
                @foreach($branches as $b)<option value="{{ $b->id }}">{{ $b->name }}</option>@endforeach
            </x-field>
            <x-field name="customer_id" label="Customer" type="select" required>
                @foreach($customers as $c)<option value="{{ $c->id }}">{{ $c->name }} ({{ $c->phone }})</option>@endforeach
            </x-field>
            <x-field name="scheme_name" label="Scheme name" type="text" value="Jewel Dhan 11+1 Plan" required />
            <div class="grid grid-cols-2 gap-2">
                <x-field name="monthly_amount" label="Monthly amount (₹)" type="number" value="5000" required />
                <x-field name="duration_months" label="Duration (months)" type="number" value="11" required />
            </div>
            <div class="grid grid-cols-2 gap-2">
                <x-field name="bonus_amount" label="Maturity bonus (₹)" type="number" value="5000" />
                <x-field name="start_date" label="Start date" type="date" value="{{ date('Y-m-d') }}" required />
            </div>
            <button class="w-full bg-amber-700 hover:bg-amber-800 min-h-11 text-white font-medium py-2 rounded-lg">Enroll & generate installments</button>
        </form>
@endif
    </div>

    <div class="lg:col-span-2 space-y-6">
        @foreach($schemes as $scheme)
            <div class="bg-white rounded-xl border border-slate-200 p-5">
                <div class="flex flex-wrap items-center justify-between gap-2 border-b border-slate-100 pb-3 mb-3">
                    <div>
                        <div class="font-medium text-slate-900"><span class="font-mono">{{ $scheme->scheme_no }}</span>: {{ $scheme->scheme_name }}</div>
                        <div class="text-xs text-slate-500">{{ $scheme->customer->name ?? '' }} · ₹{{ number_format($scheme->monthly_amount, 0) }}/mo × {{ $scheme->duration_months }} mos · Bonus: ₹{{ number_format($scheme->bonus_amount, 0) }}</div>
                    </div>
                    <div class="text-right">
                        <div class="text-sm font-medium text-emerald-700">Paid: ₹{{ number_format($scheme->total_paid, 0) }}</div>
                        <div class="text-xs text-slate-500">Matures: {{ $scheme->maturity_date->format('d M Y') }}</div>
                        @if(auth()->user()->hasPermission('schemes.delete'))
<form action="{{ route('schemes.destroy', $scheme) }}" method="POST" class="inline" onsubmit="return confirm('Delete scheme {{ $scheme->scheme_no }} and all installment records?');">
                            @csrf
                            @method('DELETE')
                            <button class="text-xs text-rose-600 hover:underline">Delete scheme</button>
                        </form>
@endif
                    </div>
                </div>
                <div class="grid grid-cols-2 sm:grid-cols-4 md:grid-cols-6 gap-2">
                    @foreach($scheme->installments as $inst)
                        <div class="border rounded-lg p-2 text-center text-xs {{ $inst->status === 'paid' ? 'bg-emerald-50 border-emerald-200' : 'bg-slate-50 border-slate-200' }}">
                            <div class="font-medium"><span class="font-mono">Inst #{{ $inst->installment_no }}</span></div>
                            <div class="text-xs text-slate-500">{{ $inst->due_date->format('M Y') }}</div>
                            @if($inst->status === 'paid')
                                <div class="inline-flex items-center gap-2 text-xs text-emerald-700 mt-1"><x-icon name="check" /> Paid</div>
                            @else
                                @if(auth()->user()->hasAnyPermission(['schemes.collect','schemes.write']))
<form action="{{ route('schemes.pay', $inst) }}" method="POST" class="mt-1">
                                    @csrf
                                    <button class="bg-amber-700 hover:bg-amber-800 min-h-11 text-white px-2 py-1 rounded-lg text-xs font-medium transition-colors">Collect ₹{{ number_format($inst->amount, 0) }}</button>
                                </form>
@endif
                            @endif
                        </div>
                    @endforeach
                </div>
            </div>
        @endforeach
    </div>
</div>
@endsection
