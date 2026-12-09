@extends('layouts.app')

@section('header', 'Staff and attendance')

@section('content')
<div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
    <div class="space-y-6">
        <div class="bg-white rounded-xl border border-slate-200 p-5">
            <h2 class="text-sm font-medium text-slate-800 mb-3">Register staff or employee</h2>
            @if(auth()->user()->hasPermission('staff.write'))
<form action="{{ route('admin.staff.store') }}" method="POST" class="space-y-3 text-xs">
                @csrf
                <x-field name="name" label="Full name" required />
                <div class="grid grid-cols-2 gap-2">
                    <x-field name="email" label="Email" type="email" required />
                    <x-field name="password" label="Password (min. 12 characters)" type="password" required />
                </div>
                <div class="grid grid-cols-2 gap-2">
                    <x-field name="branch_id" label="Branch" type="select">
                        @foreach($branches as $b)
                            <option value="{{ $b->id }}">{{ $b->name }}</option>
                        @endforeach
                    </x-field>
                    <x-field name="role" label="Role" type="select">
                        <option value="salesperson">Salesperson</option>
                        <option value="cashier">Cashier</option>
                        <option value="manager">Manager</option>
                        <option value="artisan">Artisan (Karigar)</option>
                        <option value="accountant">Accountant</option>
                    </x-field>
                </div>
                <div class="grid grid-cols-3 gap-2">
                    <x-field name="salary" label="Salary" type="number" />
                    <x-field name="commission_rate" label="Commission %" type="number" step="0.1" />
                    <x-field name="monthly_target" label="Monthly target" type="number" />
                </div>
                <button type="submit" class="w-full inline-flex items-center justify-center gap-2 bg-amber-700 hover:bg-amber-800 min-h-11 text-white font-medium py-2 rounded-lg">
                    <x-icon name="plus" /> Add staff
                </button>
            </form>
@endif
        </div>

        <div class="bg-white rounded-xl border border-slate-200 p-5">
            <h2 class="text-sm font-medium text-slate-800 mb-3">Mark today's attendance</h2>
            @if(auth()->user()->hasAnyPermission(['staff.attendance','staff.write']))
<form action="{{ route('admin.attendance') }}" method="POST" class="space-y-3 text-xs">
                @csrf
                <x-field name="user_id" label="Employee" type="select">
                    @foreach($users as $u)
                        <option value="{{ $u->id }}">{{ $u->name }} ({{ $u->role }})</option>
                    @endforeach
                </x-field>
                <div class="grid grid-cols-2 gap-2">
                    <x-field name="shift" label="Shift" type="select">
                        <option value="general">General shift</option>
                        <option value="morning">Morning</option>
                        <option value="evening">Evening</option>
                    </x-field>
                    <x-field name="status" label="Status" type="select">
                        <option value="present">Present</option>
                        <option value="half_day">Half day</option>
                        <option value="absent">Absent</option>
                    </x-field>
                </div>
                <button type="submit" class="w-full inline-flex items-center justify-center gap-2 bg-amber-700 hover:bg-amber-800 min-h-11 text-white font-medium py-2 rounded-lg">
                    <x-icon name="check" /> Mark attendance
                </button>
            </form>
@endif
        </div>
    </div>

    <div class="lg:col-span-2 bg-white rounded-xl border border-slate-200 p-5">
        <h2 class="text-base font-medium text-slate-800 mb-3">Staff directory and targets</h2>
        <table class="w-full text-xs">
            <thead class="bg-slate-50 text-slate-500">
                <tr><th scope="col" class="px-3 py-2 text-left">Emp code / name</th><th scope="col" class="px-3 py-2 text-left">Role and branch</th><th scope="col" class="px-3 py-2 text-right">Salary</th><th scope="col" class="px-3 py-2 text-right">Comm %</th><th scope="col" class="px-3 py-2 text-right">Target</th><th scope="col" class="px-3 py-2 text-right">Action</th></tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
                @foreach($users as $u)
                    <tr>
                        <td class="px-3 py-2">
                            <div class="font-medium">{{ $u->name }}</div>
                            <div class="text-slate-500"><span class="font-mono">{{ $u->employee_code }}</span> · {{ $u->email }}</div>
                        </td>
                        <td class="px-3 py-2 capitalize">{{ $u->role }} · <span class="font-mono">{{ $u->branch->code ?? 'HQ' }}</span></td>
                        <td class="px-3 py-2 text-right">₹{{ number_format($u->salary, 0) }}</td>
                        <td class="px-3 py-2 text-right">{{ $u->commission_rate }}%</td>
                        <td class="px-3 py-2 text-right font-medium">₹{{ number_format($u->monthly_target, 0) }}</td>
                        <td class="px-3 py-2 text-right whitespace-nowrap">
                            @if(auth()->id() !== $u->id)
                                @if(auth()->user()->hasPermission('staff.delete'))
<form action="{{ route('admin.staff.destroy', $u) }}" method="POST" class="inline" onsubmit="return confirm('Delete employee {{ $u->name }}?');">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="text-rose-600 hover:underline">Delete</button>
                                </form>
@endif
                            @else
                                <span class="text-slate-500">Current</span>
                            @endif
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>

        <h3 class="text-sm font-medium text-slate-800 mt-6 mb-2">Today's attendance</h3>
        <div class="grid grid-cols-2 sm:grid-cols-3 gap-2 text-xs">
            @forelse($attendances as $att)
                <div class="border rounded-lg p-2 flex justify-between">
                    <span>{{ $att->user->name ?? '' }}</span>
                    <span class="font-medium text-emerald-700">{{ $att->status }}</span>
                </div>
            @empty
                <div class="text-slate-500 col-span-3">No attendance marked today</div>
            @endforelse
        </div>
    </div>
</div>
@endsection
