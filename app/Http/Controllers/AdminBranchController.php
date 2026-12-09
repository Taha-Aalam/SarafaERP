<?php

namespace App\Http\Controllers;

use App\Models\ActivityLog;
use App\Models\ApprovalRequest;
use App\Models\Attendance;
use App\Models\Branch;
use App\Models\Counter;
use App\Models\InventoryItem;
use App\Models\Invoice;
use App\Models\InvoiceItem;
use App\Models\LeaveRequest;
use App\Models\LoginHistory;
use App\Models\MetalRate;
use App\Models\OldGoldPurchase;
use App\Models\PurchaseInvoice;
use App\Models\RolePermission;
use App\Models\SalaryPayment;
use App\Models\SalesReturn;
use App\Models\User;
use App\Services\AuditService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

class AdminBranchController extends Controller
{
    public function staff()
    {
        // User has no global branch scope (it is the auth provider); the
        // staff list is scoped explicitly for non-admin actors.
        $actor = Auth::user();
        $users = User::with('branch')
            ->when($actor->role !== 'admin', fn ($q) => $q->where('branch_id', $actor->branch_id))
            ->latest()->get();
        $branches = Branch::where('is_active', true)->get();
        $attendances = Attendance::with(['user', 'branch'])->whereDate('date', today())->get();
        $leaves = LeaveRequest::with('user')->latest()->take(15)->get();
        $salaries = SalaryPayment::with('user')->latest()->take(15)->get();

        return view('admin.staff', compact('users', 'branches', 'attendances', 'leaves', 'salaries'));
    }

    public function storeStaff(Request $request)
    {
        $data = $request->validate([
            'name' => 'required|string|max:120',
            'email' => 'required|email|max:254|unique:users,email',
            'password' => 'required|string|min:12|max:128',
            'branch_id' => 'required|exists:branches,id',
            // Server-side allow-list matching the staff form: this endpoint
            // must never mint an admin (or an arbitrary/unknown role).
            'role' => 'required|in:salesperson,cashier,manager,artisan,accountant',
            'phone' => 'nullable|string',
            'salary' => 'nullable|numeric|min:0',
            'commission_rate' => 'nullable|numeric|min:0',
            'monthly_target' => 'nullable|numeric|min:0',
        ]);

        if (Auth::user()->role !== 'admin') {
            $data['branch_id'] = Auth::user()->branch_id;
        }

        $next = (User::withTrashed()->max('id') ?? 0) + 1;
        User::create([
            'branch_id' => $data['branch_id'],
            'name' => $data['name'],
            'email' => $data['email'],
            'password' => Hash::make($data['password']),
            'role' => $data['role'],
            'phone' => $data['phone'] ?? null,
            'employee_code' => 'EMP-'.str_pad($next, 3, '0', STR_PAD_LEFT),
            'salary' => $data['salary'] ?? 0,
            'commission_rate' => $data['commission_rate'] ?? 0,
            'monthly_target' => $data['monthly_target'] ?? 0,
        ]);

        return back()->with('success', 'Employee registered.');
    }

    public function destroyStaff(User $user)
    {
        if (Auth::user()->role !== 'admin' && (int) $user->branch_id !== (int) Auth::user()->branch_id) {
            abort(404);
        }

        if (Auth::id() === $user->id) {
            return back()->withErrors(['staff' => 'Cannot delete your own active account.']);
        }

        $name = $user->name;
        $user->delete();
        AuditService::log('Staff', 'delete', "Deleted employee {$name}");

        return back()->with('success', "Employee {$name} deleted successfully.");
    }

    public function markAttendance(Request $request)
    {
        $data = $request->validate([
            'user_id' => 'required|exists:users,id',
            'shift' => 'required|string',
            'status' => 'required|in:present,absent,half_day',
        ]);

        $user = User::findOrFail($data['user_id']);

        if (Auth::user()->role !== 'admin' && (int) $user->branch_id !== (int) Auth::user()->branch_id) {
            abort(404);
        }

        Attendance::updateOrCreate(
            ['user_id' => $user->id, 'date' => today()],
            [
                'branch_id' => $user->branch_id ?? Branch::first()->id,
                'check_in' => now()->format('H:i:s'),
                'shift' => $data['shift'],
                'status' => $data['status'],
            ]
        );

        return back()->with('success', "Attendance marked for {$user->name}.");
    }

    public function branches()
    {
        $branches = Branch::withCount(['users', 'inventoryItems', 'invoices'])
            ->withSum(['invoices as total_sales' => fn ($q) => $q->where('status', '!=', 'cancelled')], 'grand_total')
            ->withSum(['inventoryItems as total_net_weight' => fn ($q) => $q->where('status', 'available')], 'net_weight')
            ->get();
        $counters = Counter::with('branch')->get();

        return view('admin.branches', compact('branches', 'counters'));
    }

    public function storeBranch(Request $request)
    {
        $data = $request->validate([
            'name' => 'required|string',
            'code' => 'required|string|unique:branches,code',
            'phone' => 'nullable|string',
            'city' => 'nullable|string',
            'state' => 'nullable|string',
            'gstin' => 'nullable|string',
            'address' => 'nullable|string',
        ]);

        Branch::create($data);

        return back()->with('success', 'Showroom branch created.');
    }

    public function destroyBranch(Branch $branch)
    {
        if ($branch->is_head_office) {
            return back()->withErrors(['branch' => 'Head Office branch cannot be deleted.']);
        }

        $name = $branch->name;
        $branch->delete();
        AuditService::log('Branch', 'delete', "Deleted branch {$name}");

        return back()->with('success', "Branch {$name} deleted successfully.");
    }

    public function approvalsIndex()
    {
        $approvals = ApprovalRequest::with(['requester', 'branch', 'subject'])
            ->where('status', 'pending')
            ->latest()
            ->get();

        return view('admin.approvals', compact('approvals'));
    }

    public function securityAndApprovals()
    {
        $approvals = ApprovalRequest::with(['requester', 'approver', 'branch'])->latest()->get();
        $loginHistories = LoginHistory::with('user')->latest('logged_in_at')->take(30)->get();
        $activityLogs = ActivityLog::with(['user', 'branch'])->latest()->take(40)->get();
        $rolePermissions = RolePermission::all();

        // Enforced matrix, built from the same role_permissions rows the
        // roleperm middleware resolves (area => level per role).
        $areas = [
            'dashboard', 'rates', 'pos', 'returns', 'oldgold', 'products',
            'inventory', 'stones', 'crm', 'schemes', 'workshop', 'purchases',
            'finance', 'staff', 'branches', 'approvals', 'security',
            'reports', 'settings',
        ];
        $roles = ['admin', 'manager', 'cashier', 'salesperson', 'artisan'];
        $permissionMatrix = [];
        foreach ($areas as $area) {
            foreach ($roles as $role) {
                $perms = $rolePermissions->firstWhere('role', $role)?->permissions ?? [];
                $permissionMatrix[$area][$role] = in_array('*', $perms, true)
                    ? 'A'
                    : (in_array("{$area}.approve", $perms, true) ? 'A'
                        : (in_array("{$area}.write", $perms, true) ? 'W'
                            : (in_array("{$area}.read", $perms, true) ? 'R' : '—')));
            }
        }

        return view('admin.security', compact('approvals', 'loginHistories', 'activityLogs', 'rolePermissions', 'permissionMatrix', 'areas', 'roles'));
    }

    public function decideApproval(ApprovalRequest $approval, Request $request)
    {
        // Segregation of duties: nobody decides their own request (admin exempt).
        if ((int) $approval->requested_by === Auth::id() && ! Auth::user()->hasRole('admin')) {
            abort(403, 'You cannot decide your own approval request. Segregation of duties requires a different approver.');
        }

        $status = $request->validate([
            'status' => 'required|in:approved,rejected',
            'decision_notes' => 'nullable|string|max:2000',
        ])['status'];

        // A decision is final: re-deciding a settled request would re-apply
        // side effects to the underlying rate/return/purchase.
        abort_unless($approval->status === 'pending', 409, 'This request has already been decided.');

        DB::transaction(function () use ($approval, $status, $request) {
            $approval->update([
                'status' => $status,
                'approved_by' => Auth::id(),
                'decision_notes' => $request->input('decision_notes'),
                'decided_at' => now(),
            ]);

            $this->applyApprovalDecision($approval, $status);
        });

        AuditService::log('Approvals', $status, "Approval #{$approval->id} ({$approval->type}) {$status}", $approval);

        return back()->with('success', "Request #{$approval->id} {$status}.");
    }

    /**
     * Apply an approval decision to the subject record (rate / sales
     * return / old-gold purchase) so the pending→approved lifecycle
     * completes when the generic approvals workflow decides.
     */
    protected function applyApprovalDecision(ApprovalRequest $approval, string $status): void
    {
        $approved = $status === 'approved';

        if ($approval->subject_type === MetalRate::class && $approval->subject_id) {
            MetalRate::find($approval->subject_id)?->update([
                'status' => $approved ? 'approved' : 'rejected',
                'approved_by' => Auth::id(),
            ]);
        }

        if ($approval->subject_type === SalesReturn::class && $approval->subject_id) {
            $salesReturn = SalesReturn::find($approval->subject_id);
            $salesReturn?->update([
                'status' => $approved ? 'approved' : 'rejected',
                'approved_by' => Auth::id(),
            ]);

            if ($approved && $salesReturn) {
                $salesReturn->invoice?->update(['status' => 'returned']);
            }
        }

        if ($approval->subject_type === OldGoldPurchase::class && $approval->subject_id) {
            OldGoldPurchase::find($approval->subject_id)?->update([
                'status' => $approved ? 'approved' : 'rejected',
                'approved_by' => Auth::id(),
            ]);
        }
    }

    public function reports(Request $request)
    {
        $dailySales = Invoice::where('status', '!=', 'cancelled')->whereDate('billed_at', today())->sum('grand_total');
        $monthlySales = Invoice::where('status', '!=', 'cancelled')->whereMonth('billed_at', now()->month)->sum('grand_total');

        $puritySales = InvoiceItem::select('purity', DB::raw('SUM(net_weight) as weight'), DB::raw('SUM(line_total) as total'))
            ->groupBy('purity')->get();

        $metalStock = InventoryItem::join('products', 'inventory_items.product_id', '=', 'products.id')
            ->where('inventory_items.status', 'available')
            ->select('products.metal_type', 'inventory_items.purity', DB::raw('COUNT(*) as pieces'), DB::raw('SUM(inventory_items.net_weight) as net_weight'))
            ->groupBy('products.metal_type', 'inventory_items.purity')
            ->get();

        $branchComparison = Branch::withSum(['invoices as sales' => fn ($q) => $q->where('status', '!=', 'cancelled')], 'grand_total')
            ->withSum(['invoices as making_revenue' => fn ($q) => $q->where('status', '!=', 'cancelled')], 'making_total')
            ->get();

        $staffPerformance = User::whereIn('role', ['salesperson', 'manager', 'admin'])
            ->withCount(['salesInvoices as invoice_count' => fn ($q) => $q->where('status', '!=', 'cancelled')])
            ->withSum(['salesInvoices as total_sales' => fn ($q) => $q->where('status', '!=', 'cancelled')], 'grand_total')
            ->get();

        $oldGoldTotal = OldGoldPurchase::sum('valuation_amount');
        $purchaseTotal = PurchaseInvoice::sum('total_amount');

        return view('admin.reports', compact(
            'dailySales', 'monthlySales', 'puritySales', 'metalStock',
            'branchComparison', 'staffPerformance', 'oldGoldTotal', 'purchaseTotal'
        ));
    }
}
