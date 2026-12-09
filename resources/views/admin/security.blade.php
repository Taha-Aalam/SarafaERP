@extends('layouts.app')

@section('header', 'Approvals, security and audit')

@section('content')
<div class="space-y-6">
    <!-- Pending and recent approvals -->
    <div class="bg-white rounded-xl border border-slate-200 p-5">
        <h2 class="text-base font-medium text-slate-800 mb-3">Manager approval workflows (discounts, rates, adjustments, refunds)</h2>
        <div class="overflow-x-auto">
            <table class="w-full text-xs">
                <thead class="bg-slate-50 text-slate-500">
                    <tr><th scope="col" class="px-3 py-2 text-left">Type</th><th scope="col" class="px-3 py-2 text-left">Requested by</th><th scope="col" class="px-3 py-2 text-left">Reason</th><th scope="col" class="px-3 py-2 text-center">Status</th><th scope="col" class="px-3 py-2 text-right">Action</th></tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @foreach($approvals as $ap)
                        <tr>
                            <td class="px-3 py-2 font-medium">{{ str_replace('_', ' ', $ap->type) }}</td>
                            <td class="px-3 py-2">{{ $ap->requester->name ?? '' }}</td>
                            <td class="px-3 py-2">{{ $ap->reason }}</td>
                            <td class="px-3 py-2 text-center">
                                <span class="px-2 py-1 rounded-md {{ $ap->status === 'approved' ? 'bg-emerald-100 text-emerald-700' : ($ap->status === 'rejected' ? 'bg-rose-100 text-rose-700' : 'bg-amber-100 text-amber-800') }}">{{ ucfirst($ap->status) }}</span>
                            </td>
                            <td class="px-3 py-2 text-right space-x-1">
                                @if($ap->status === 'pending')
                                    @if(auth()->user()->hasPermission('approvals.decide'))
<form action="{{ route('admin.approvals.decide', $ap) }}" method="POST" class="inline">
                                        @csrf
                                        <input type="hidden" name="status" value="approved">
                                        <button type="submit" class="inline-flex items-center gap-2 bg-amber-700 hover:bg-amber-800 min-h-11 text-white px-3 py-2 rounded-lg text-xs font-medium"><x-icon name="check" /> Approve</button>
                                    </form>
@endif
                                    @if(auth()->user()->hasPermission('approvals.decide'))
<form action="{{ route('admin.approvals.decide', $ap) }}" method="POST" class="inline">
                                        @csrf
                                        <input type="hidden" name="status" value="rejected">
                                        <button type="submit" class="inline-flex items-center gap-2 bg-white border border-slate-300 text-slate-700 hover:bg-slate-50 px-3 py-2 rounded-lg text-xs font-medium">Reject</button>
                                    </form>
@endif
                                @endif
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>

    <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
        <!-- Activity logs -->
        <div class="bg-white rounded-xl border border-slate-200 p-5">
            <h3 class="text-sm font-medium text-slate-800 mb-3">User activity and audit trail</h3>
            <div class="space-y-2 text-xs max-h-80 overflow-y-auto">
                @foreach($activityLogs as $log)
                    <div class="border-b border-slate-100 pb-2">
                        <div class="flex justify-between">
                            <span class="font-medium text-slate-800">[{{ $log->module }}] {{ $log->action }}</span>
                            <span class="text-slate-500">{{ $log->created_at->diffForHumans() }}</span>
                        </div>
                        <div class="text-slate-600">{{ $log->description }} - <span class="text-slate-500">{{ $log->user->name ?? 'System' }}</span></div>
                    </div>
                @endforeach
            </div>
        </div>

        <!-- Login history and role matrix -->
        <div class="space-y-6">
            <div class="bg-white rounded-xl border border-slate-200 p-5">
                <h3 class="text-sm font-medium text-slate-800 mb-3">Enforced role permissions matrix</h3>
                <p class="text-xs text-slate-500 mb-3">Rendered from the same <code>role_permissions</code> source the authorization middleware enforces. Levels: R read · W write · A approve · — none.</p>
                <div class="overflow-x-auto">
                    <table class="w-full text-xs">
                        <thead>
                            <tr class="text-left text-slate-500">
                                <th scope="col" class="py-1 pr-2">Area</th>
                                @foreach($roles as $role)
                                    <th scope="col" class="py-1 px-2 text-center capitalize">{{ $role }}</th>
                                @endforeach
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100">
                            @foreach($areas as $area)
                                <tr>
                                    <td class="py-1 pr-2 font-medium text-slate-800">{{ $area }}</td>
                                    @foreach($roles as $role)
                                        <td class="py-1 px-2 text-center text-slate-600">{{ $permissionMatrix[$area][$role] ?? '—' }}</td>
                                    @endforeach
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
                <div class="space-y-2 text-xs mt-4">
                    @foreach($rolePermissions as $rp)
                        <div class="flex justify-between gap-3 border-b border-slate-100 pb-1">
                            <span class="font-medium text-slate-800 shrink-0">{{ $rp->role }}</span>
                            <span class="text-slate-600 text-right">{{ implode(', ', $rp->permissions) ?: '— (default deny)' }}</span>
                        </div>
                    @endforeach
                </div>
            </div>

            <div class="bg-white rounded-xl border border-slate-200 p-5">
                <h3 class="text-sm font-medium text-slate-800 mb-3">Login history</h3>
                <div class="space-y-2 text-xs max-h-48 overflow-y-auto">
                    @foreach($loginHistories as $lh)
                        <div class="flex justify-between border-b border-slate-100 pb-1">
                            <span>{{ $lh->email }} ({{ $lh->ip_address }})</span>
                            <span class="inline-flex items-center gap-2 {{ $lh->status === 'success' ? 'text-emerald-700' : 'text-rose-600' }} font-medium">
                                <span>{{ $lh->status === 'success' ? 'Success' : 'Failed' }}</span>
                                <span>{{ $lh->logged_in_at->format('d M, H:i') }}</span>
                            </span>
                        </div>
                    @endforeach
                </div>
            </div>
        </div>
    </div>
</div>
@endsection
