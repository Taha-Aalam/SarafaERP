<?php

namespace App\Http\Controllers;

use App\Models\Branch;
use App\Models\Customer;
use App\Models\CustomOrder;
use App\Models\ManufacturingOrder;
use App\Models\MetalRate;
use App\Models\RepairJob;
use App\Models\User;
use App\Services\AuditService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class WorkshopController extends Controller
{
    public function index()
    {
        // Artisans see only their own jobs (assigned manufacturing/repairs).
        $isArtisan = Auth::user()->hasRole('artisan');
        $manufacturingOrders = ManufacturingOrder::with(['branch', 'artisan'])
            ->when($isArtisan, fn ($q) => $q->where('artisan_id', Auth::id()))
            ->latest()->get();
        // Custom orders have no artisan assignment, so artisans (who only
        // ever need their own manufacturing/repair jobs) see none of them.
        $customOrders = $isArtisan
            ? collect()
            : CustomOrder::with(['branch', 'customer'])->latest()->get();
        $repairJobs = RepairJob::with(['branch', 'customer', 'artisan'])
            ->when($isArtisan, fn ($q) => $q->where('artisan_id', Auth::id()))
            ->latest()->get();
        $branches = Branch::where('is_active', true)->get();
        $customers = Customer::orderBy('name')->get();
        $artisans = User::where('role', 'artisan')->get();
        $rate22kRow = MetalRate::latestApprovedRow('Gold', '22K');
        $rate22k = $rate22kRow ? (float) $rate22kRow->rate_per_gram : 0.0;
        $rate22kEffectiveAt = $rate22kRow?->effective_at?->timezone('Asia/Kolkata')->format('d M, h:i A');
        $canOverrideRate = Auth::user()->canOverrideMetalRate();

        return view('workshop.index', compact(
            'manufacturingOrders', 'customOrders', 'repairJobs',
            'branches', 'customers', 'artisans', 'rate22k', 'rate22kEffectiveAt', 'canOverrideRate'
        ));
    }

    public function storeManufacturing(Request $request)
    {
        $data = $request->validate([
            'branch_id' => 'required|exists:branches,id',
            'artisan_id' => ['nullable', Rule::exists('users', 'id')->where('role', 'artisan')],
            'design_name' => 'required|string',
            'metal_type' => 'required|string',
            'purity' => 'required|string',
            'issued_weight' => 'required|numeric|min:0.1',
            'expected_weight' => 'nullable|numeric|min:0',
            'labour_charge' => 'nullable|numeric|min:0',
            'expected_date' => 'nullable|date',
        ]);

        $order = ManufacturingOrder::create($data + [
            'job_no' => 'MFG-'.strtoupper(Str::random(6)),
            'stage' => 'metal_issued',
            'status' => 'in_progress',
        ]);

        AuditService::log('Manufacturing', 'create', "Issued {$order->issued_weight}g for {$order->design_name}", $order);

        return back()->with('success', "Manufacturing job {$order->job_no} created.");
    }

    public function updateManufacturingStage(ManufacturingOrder $order, Request $request)
    {
        // Artisans (workshop.own, no workshop.write) may advance only their own jobs.
        if (! Auth::user()->hasPermission('workshop.write') && (int) $order->artisan_id !== Auth::id()) {
            abort(403, 'Artisans can advance only their own jobs.');
        }
        $data = $request->validate([
            'stage' => 'required|in:metal_issued,casting,stone_setting,polishing,finishing,qc,completed',
            'actual_weight' => 'nullable|numeric|min:0',
        ]);

        $updates = ['stage' => $data['stage']];
        if (isset($data['actual_weight'])) {
            $updates['actual_weight'] = $data['actual_weight'];
            $updates['metal_loss'] = max(0, round((float) $order->issued_weight - (float) $data['actual_weight'], 3));
        }
        if ($data['stage'] === 'completed') {
            $updates['status'] = 'completed';
            $updates['completed_date'] = now();
        }
        $order->update($updates);

        return back()->with('success', "Job {$order->job_no} moved to {$data['stage']}.");
    }

    public function storeCustomOrder(Request $request)
    {
        $data = $request->validate([
            'branch_id' => 'required|exists:branches,id',
            'customer_id' => 'required|exists:customers,id',
            'title' => 'required|string',
            'metal_type' => 'required|string',
            'purity' => 'required|string',
            'estimated_weight' => 'required|numeric|min:0.1',
            'locked_rate' => 'nullable|numeric|min:0',
            'estimated_amount' => 'required|numeric|min:1',
            'advance_paid' => 'nullable|numeric|min:0',
            'expected_delivery' => 'nullable|date',
            'design_notes' => 'nullable|string',
        ]);

        // Locked rate always comes from the latest approved rate for the
        // chosen metal/purity; only admin/manager may override (audited).
        $approvedRate = MetalRate::latestRate($data['metal_type'], $data['purity'], (int) $data['branch_id'] ?: null);
        if ($approvedRate <= 0) {
            $approvedRate = MetalRate::latestRate('Gold', '22K');
        }
        $canOverrideRate = Auth::user()->canOverrideMetalRate();
        $submittedRate = isset($data['locked_rate']) ? (float) $data['locked_rate'] : 0.0;
        if ($approvedRate > 0 && abs($submittedRate - $approvedRate) > 0.005) {
            if (! $canOverrideRate) {
                $data['locked_rate'] = $approvedRate;
            } else {
                AuditService::log('Workshop', 'metal_rate_override', sprintf(
                    'Custom order locked rate: approved %s %s rate ₹%s/g, manager override ₹%s/g by %s',
                    $data['metal_type'], $data['purity'], number_format($approvedRate, 2),
                    number_format($submittedRate, 2), Auth::user()->name
                ));
            }
        } elseif ($approvedRate > 0 && empty($data['locked_rate'])) {
            $data['locked_rate'] = $approvedRate;
        }

        $order = CustomOrder::create($data + [
            'order_no' => 'ORD-'.strtoupper(Str::random(6)),
            'status' => 'in_production',
        ]);

        return back()->with('success', "Custom order {$order->order_no} created.");
    }

    public function updateCustomOrderStatus(CustomOrder $order, Request $request)
    {
        // Custom orders carry no artisan assignment; status changes need workshop.write.
        if (! Auth::user()->hasPermission('workshop.write')) {
            abort(403, 'You do not have permission to update custom orders.');
        }
        $order->update(['status' => $request->validate([
            'status' => 'required|in:pending_approval,approved,in_production,ready,delivered,cancelled',
        ])['status']]);

        return back()->with('success', "Custom order {$order->order_no} updated.");
    }

    public function storeRepair(Request $request)
    {
        $data = $request->validate([
            'branch_id' => 'required|exists:branches,id',
            'customer_id' => 'required|exists:customers,id',
            'item_description' => 'required|string',
            'receiving_weight' => 'required|numeric|min:0.01',
            'artisan_id' => ['nullable', Rule::exists('users', 'id')->where('role', 'artisan')],
            'repair_charges' => 'required|numeric|min:0',
            'expected_delivery' => 'nullable|date',
            'notes' => 'nullable|string',
        ]);

        $job = RepairJob::create($data + [
            'job_no' => 'REP-'.strtoupper(Str::random(6)),
            'status' => 'received',
        ]);

        return back()->with('success', "Repair job {$job->job_no} registered.");
    }

    public function updateRepairStatus(RepairJob $repairJob, Request $request)
    {
        // Artisans (workshop.own, no workshop.write) may advance only their own jobs.
        if (! Auth::user()->hasPermission('workshop.write') && (int) $repairJob->artisan_id !== Auth::id()) {
            abort(403, 'Artisans can advance only their own jobs.');
        }
        $data = $request->validate([
            'status' => 'required|in:received,in_progress,qc,ready,delivered',
            'paid_amount' => 'nullable|numeric|min:0',
        ]);

        $repairJob->update($data);

        return back()->with('success', "Repair {$repairJob->job_no} updated.");
    }

    public function destroyManufacturing(ManufacturingOrder $order)
    {
        $jobNo = $order->job_no;
        $order->delete();

        AuditService::log('Manufacturing', 'delete', "Deleted manufacturing order {$jobNo}");

        return back()->with('success', "Manufacturing order {$jobNo} deleted.");
    }

    public function destroyCustomOrder(CustomOrder $order)
    {
        $orderNo = $order->order_no;
        $order->delete();

        AuditService::log('CustomOrder', 'delete', "Deleted custom order {$orderNo}");

        return back()->with('success', "Custom order {$orderNo} deleted.");
    }

    public function destroyRepair(RepairJob $repairJob)
    {
        $jobNo = $repairJob->job_no;
        $repairJob->delete();

        AuditService::log('RepairJob', 'delete', "Deleted repair job {$jobNo}");

        return back()->with('success', "Repair job {$jobNo} deleted.");
    }
}
