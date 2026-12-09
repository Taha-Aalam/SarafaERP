<?php

namespace App\Http\Controllers;

use App\Models\ApprovalRequest;
use App\Models\Branch;
use App\Models\Customer;
use App\Models\MetalRate;
use App\Models\OldGoldPurchase;
use App\Services\AuditService;
use App\Services\JewelleryPriceCalculator;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;

class OldGoldController extends Controller
{
    public function index()
    {
        $purchases = OldGoldPurchase::with(['customer', 'branch'])->latest()->paginate(20);
        $customers = Customer::orderBy('name')->get();
        $branches = Branch::where('is_active', true)->get();
        $rate24kRow = MetalRate::latestApprovedRow('Gold', '24K');
        $rate24k = $rate24kRow ? (float) $rate24kRow->rate_per_gram : 0.0;
        $rate24kEffectiveAt = $rate24kRow?->effective_at?->timezone('Asia/Kolkata')->format('d M, h:i A');
        $canOverrideRate = Auth::user()->canOverrideMetalRate();

        return view('old_gold.index', compact('purchases', 'customers', 'branches', 'rate24k', 'rate24kEffectiveAt', 'canOverrideRate'));
    }

    public function store(Request $request, JewelleryPriceCalculator $calculator)
    {
        $data = $request->validate([
            'branch_id' => 'required|exists:branches,id',
            'customer_id' => 'nullable|exists:customers,id',
            'item_description' => 'required|string',
            'gross_weight' => 'required|numeric|min:0.01',
            'stone_weight' => 'nullable|numeric|min:0',
            'tested_purity' => 'required|string',
            'purity_pct' => 'required|numeric|min:1|max:100',
            'applied_rate' => 'required|numeric|min:1',
            'deduction_pct' => 'nullable|numeric|min:0|max:50',
            'melting_loss_pct' => 'nullable|numeric|min:0|max:25',
            'settlement_type' => 'required|in:exchange,cash,bank',
            'customer_declaration' => 'accepted',
        ]);

        // Applied 24K rate always comes from the latest approved rate; only
        // admin/manager may override (recorded in the audit log).
        $approvedRate = MetalRate::latestRate('Gold', '24K', (int) $data['branch_id'] ?: null);
        $submittedRate = (float) $data['applied_rate'];
        $canOverrideRate = Auth::user()->canOverrideMetalRate();
        if ($approvedRate > 0 && abs($submittedRate - $approvedRate) > 0.005) {
            if (! $canOverrideRate) {
                $data['applied_rate'] = $approvedRate;
                $submittedRate = $approvedRate;
            }
        }

        $calc = $calculator->calculateOldGold($data);

        if ($approvedRate > 0 && abs((float) $calc['applied_rate'] - $approvedRate) > 0.005) {
            AuditService::log('OldGold', 'metal_rate_override', sprintf(
                'Old gold valuation: approved 24K rate ₹%s/g, manager override ₹%s/g by %s',
                number_format($approvedRate, 2), number_format((float) $calc['applied_rate'], 2), Auth::user()->name
            ));
        }
        // Only the admin (owner) auto-approves at creation; everyone else
        // (cashier, manager) creates a pending purchase for a different
        // approver to approve via the approvals workflow (SoD).
        $isAdmin = Auth::user()->hasRole('admin');

        $record = OldGoldPurchase::create([
            'receipt_no' => 'OGP-'.strtoupper(Str::random(6)),
            'branch_id' => $data['branch_id'],
            'customer_id' => $data['customer_id'] ?? null,
            'item_description' => $data['item_description'],
            'gross_weight' => $calc['gross_weight'],
            'stone_weight' => $calc['stone_weight'],
            'net_weight' => $calc['net_weight'],
            'tested_purity' => $data['tested_purity'],
            'purity_pct' => $calc['purity_pct'],
            'fine_gold_weight' => $calc['fine_gold_weight'],
            'applied_rate' => $calc['applied_rate'],
            'deduction_pct' => $calc['deduction_pct'],
            'melting_loss_pct' => $calc['melting_loss_pct'],
            'valuation_amount' => $calc['valuation_amount'],
            'settlement_type' => $data['settlement_type'],
            'customer_declaration' => true,
            'status' => $isAdmin ? 'approved' : 'pending_approval',
            'approved_by' => $isAdmin ? Auth::id() : null,
        ]);

        if (! $isAdmin) {
            ApprovalRequest::create([
                'branch_id' => $record->branch_id,
                'type' => 'old_gold',
                'subject_type' => OldGoldPurchase::class,
                'subject_id' => $record->id,
                'requested_by' => Auth::id(),
                'reason' => "Old gold purchase {$record->receipt_no} valuation ₹{$record->valuation_amount}",
                'payload' => ['old_gold_purchase_id' => $record->id, 'valuation_amount' => $record->valuation_amount],
            ]);
        }

        AuditService::log('OldGold', 'create', "Registered old gold purchase {$record->receipt_no} (₹{$record->valuation_amount})", $record);

        return back()->with('success', "Old gold receipt {$record->receipt_no} created (Valuation: ₹".number_format($record->valuation_amount, 2).').');
    }

    public function transferRefinery(OldGoldPurchase $oldGoldPurchase, Request $request)
    {
        $data = $request->validate(['refinery_name' => 'required|string|max:120']);

        // Only an approved purchase may leave the premises for a refinery;
        // pending or already-transferred records must not move again.
        abort_unless($oldGoldPurchase->status === 'approved', 422, 'Only approved old-gold purchases can be transferred to a refinery.');

        $oldGoldPurchase->update([
            'status' => 'refinery_transferred',
            'refinery_name' => $data['refinery_name'],
            'refinery_transfer_date' => now(),
        ]);

        AuditService::log('OldGold', 'refinery_transfer', "Transferred {$oldGoldPurchase->receipt_no} to refinery {$data['refinery_name']}", $oldGoldPurchase);

        return back()->with('success', "{$oldGoldPurchase->receipt_no} transferred to {$data['refinery_name']}.");
    }

    public function destroy(OldGoldPurchase $oldGoldPurchase)
    {
        $rcpt = $oldGoldPurchase->receipt_no;
        $oldGoldPurchase->delete();

        AuditService::log('OldGold', 'delete', "Deleted old gold purchase {$rcpt}");

        return back()->with('success', "Old gold record {$rcpt} deleted.");
    }
}
