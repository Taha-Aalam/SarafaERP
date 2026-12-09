@extends('layouts.app')

@section('header', 'Pending approvals')

@section('content')
<div class="space-y-6">
    <div class="bg-white rounded-xl border border-slate-200 p-5">
        <h2 class="text-base font-medium text-slate-800 mb-3">Requests awaiting your decision</h2>
        <div class="overflow-x-auto">
            <table class="w-full text-xs">
                <thead class="bg-slate-50 text-slate-500">
                    <tr><th scope="col" class="px-3 py-2 text-left">Type</th><th scope="col" class="px-3 py-2 text-left">Subject</th><th scope="col" class="px-3 py-2 text-left">Requested by</th><th scope="col" class="px-3 py-2 text-left">Branch</th><th scope="col" class="px-3 py-2 text-left">Requested</th><th scope="col" class="px-3 py-2 text-right">Action</th></tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse($approvals as $ap)
                        @php($subject = $ap->subject)
                        @php($isOwnRequest = (int) $ap->requested_by === auth()->id() && ! auth()->user()->hasRole('admin'))
                        <tr>
                            <td class="px-3 py-2 font-medium">{{ str_replace('_', ' ', $ap->type) }}</td>
                            <td class="px-3 py-2">
                                @if($ap->subject_type === \App\Models\MetalRate::class && $subject)
                                    {{ $subject->metal_type }} {{ $subject->purity }} @ ₹{{ number_format((float) $subject->rate_per_gram, 2) }}/g
                                    <a href="{{ route('rates.index') }}" class="text-amber-700 hover:underline">View rates</a>
                                @elseif($ap->subject_type === \App\Models\SalesReturn::class && $subject)
                                    {{ $subject->return_no }} · {{ $subject->return_type }} · refund ₹{{ number_format((float) $subject->refund_amount, 2) }}
                                    @if($subject->invoice_id)
                                        <a href="{{ route('pos.invoice', $subject->invoice_id) }}" class="text-amber-700 hover:underline">View invoice</a>
                                    @endif
                                @elseif($ap->subject_type === \App\Models\OldGoldPurchase::class && $subject)
                                    {{ $subject->receipt_no }} · valuation ₹{{ number_format((float) $subject->valuation_amount, 2) }}
                                    <a href="{{ route('old_gold.index') }}" class="text-amber-700 hover:underline">View old gold</a>
                                @else
                                    {{ $ap->reason }}
                                @endif
                            </td>
                            <td class="px-3 py-2">{{ $ap->requester->name ?? '' }} <span class="text-slate-500 capitalize">({{ $ap->requester->role ?? '' }})</span></td>
                            <td class="px-3 py-2">{{ $ap->branch->code ?? '—' }}</td>
                            <td class="px-3 py-2 whitespace-nowrap">{{ $ap->created_at?->format('d M Y, h:i A') }}</td>
                            <td class="px-3 py-2 text-right whitespace-nowrap">
                                @if($isOwnRequest)
                                    <button type="button" disabled class="inline-flex items-center gap-2 bg-slate-200 text-slate-400 px-3 py-2 rounded-lg text-xs font-medium cursor-not-allowed">Approve</button>
                                    <button type="button" disabled class="inline-flex items-center gap-2 bg-slate-200 text-slate-400 px-3 py-2 rounded-lg text-xs font-medium cursor-not-allowed">Reject</button>
                                    <span class="block text-slate-400 mt-1">your own request — another approver must decide</span>
                                @else
                                    <form action="{{ route('admin.approvals.decide', $ap) }}" method="POST" class="inline">
                                        @csrf
                                        <input type="hidden" name="status" value="approved">
                                        <button type="submit" class="inline-flex items-center gap-2 bg-amber-700 hover:bg-amber-800 min-h-11 text-white px-3 py-2 rounded-lg text-xs font-medium"><x-icon name="check" /> Approve</button>
                                    </form>
                                    <form action="{{ route('admin.approvals.decide', $ap) }}" method="POST" class="inline">
                                        @csrf
                                        <input type="hidden" name="status" value="rejected">
                                        <button type="submit" class="inline-flex items-center gap-2 bg-white border border-slate-300 text-slate-700 hover:bg-slate-50 px-3 py-2 rounded-lg text-xs font-medium">Reject</button>
                                    </form>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="6" class="px-3 py-4 text-slate-500">No requests are waiting for a decision.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>
@endsection
