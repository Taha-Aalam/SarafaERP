@extends('layouts.app')

@section('header', 'Barcodes & jewellery tags')

@section('content')
<div class="space-y-4">
    <div class="no-print flex items-center justify-between">
        <p class="text-sm text-slate-600">Bulk jewellery hang-tags with item code, barcode, purity, gross/net weight and HUID.</p>
        <button onclick="window.print()" class="bg-amber-700 hover:bg-amber-800 min-h-11 text-white px-4 py-2 rounded-lg text-xs font-medium inline-flex items-center gap-2"><x-icon name="printer" /> Print all tags</button>
    </div>

    <div class="grid grid-cols-1 sm:grid-cols-2 md:grid-cols-3 lg:grid-cols-4 gap-4">
        @foreach($items as $item)
            <div class="bg-white border-2 border-dashed border-slate-300 rounded-xl p-4 text-xs space-y-2">
                <div class="flex justify-between items-center border-b border-slate-100 pb-1">
                    <span class="flex items-center gap-1.5 font-medium text-slate-900"><x-brand-mark variant="light" :size="18" class="text-slate-900" />{{ strtoupper($businessName ?? 'SARAFAERP') }}</span>
                    <span class="px-2 py-1 rounded-md bg-slate-100 text-slate-700 font-medium text-xs">{{ $item->purity }} {{ $item->product->metal_type ?? '' }}</span>
                </div>
                <div class="font-medium text-slate-800 truncate">{{ $item->product->name ?? $item->item_code }}</div>
                <div class="grid grid-cols-2 gap-1 text-xs text-slate-600">
                    <div>GW: <span class="font-medium text-slate-900">{{ number_format($item->gross_weight, 3) }}g</span></div>
                    <div>NW: <span class="font-medium text-slate-900">{{ number_format($item->net_weight, 3) }}g</span></div>
                    <div>SKU: <span class="font-mono">{{ $item->product->sku ?? '' }}</span></div>
                    <div>HUID: <span class="font-mono">{{ $item->huid ?? 'N/A' }}</span></div>
                </div>
                <div class="pt-1 border-t border-slate-100 flex items-center justify-between gap-2">
                    <div class="font-mono text-xs text-slate-600">{{ $item->barcode }}</div>
                    <div class="w-10 h-10 border border-slate-300 rounded-md flex items-center justify-center text-xs font-mono text-slate-600 bg-slate-50 text-center break-all leading-tight">
                        QR<br>{{ $item->item_code }}
                    </div>
                </div>
            </div>
        @endforeach
    </div>
</div>
@endsection
