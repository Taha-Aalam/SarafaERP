<?php

namespace App\Http\Controllers;

use App\Models\ApprovalRequest;
use App\Models\Branch;
use App\Models\Customer;
use App\Models\CustomOrder;
use App\Models\GoldScheme;
use App\Models\InventoryItem;
use App\Models\Invoice;
use App\Models\InvoiceItem;
use App\Models\InvoiceModification;
use App\Models\InvoicePayment;
use App\Models\LoyaltyTransaction;
use App\Models\MetalRate;
use App\Models\OldGoldPurchase;
use App\Models\SalesReturn;
use App\Models\StockMovement;
use App\Models\User;
use App\Services\AuditService;
use App\Services\JewelleryPriceCalculator;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class PosController extends Controller
{
    public function index()
    {
        $branchId = Auth::user()->branch_id ?? Branch::first()?->id;
        $branches = Branch::where('is_active', true)->get();
        $customers = Customer::orderBy('name')->get();
        $salespersons = User::whereIn('role', ['salesperson', 'manager', 'admin'])->get();
        $availableItems = InventoryItem::with('product')
            ->where('status', 'available')
            ->get()
            ->map(function ($item) {
                $metal = $item->product->metal_type ?? 'Gold';
                $rateRow = MetalRate::latestApprovedRow($metal, $item->purity, $item->branch_id);
                $rate = $rateRow ? (float) $rateRow->rate_per_gram : 0.0;

                return [
                    'id' => $item->id,
                    'item_code' => $item->item_code,
                    'barcode' => $item->barcode,
                    'huid' => $item->huid,
                    'name' => $item->product->name ?? $item->item_code,
                    'metal_type' => $metal,
                    'purity' => $item->purity,
                    'gross_weight' => (float) $item->gross_weight,
                    'stone_weight' => (float) $item->stone_weight,
                    'net_weight' => (float) $item->net_weight,
                    'metal_rate' => $rate,
                    'rate_effective_at' => $rateRow?->effective_at?->timezone('Asia/Kolkata')->format('d M, h:i A'),
                    'making_charge_type' => $item->product->making_charge_type ?? 'per_gram',
                    'making_charge_rate' => (float) ($item->product->making_charge_value ?? 600),
                    'wastage_pct' => (float) ($item->product->wastage_pct ?? 0),
                    'stone_charge' => (float) $item->stone_charge,
                    'diamond_charge' => (float) $item->diamond_charge,
                    'hallmark_charge' => (float) $item->hallmark_charge,
                    'other_charge' => (float) $item->other_charge,
                    'gst_rate' => (float) ($item->product->gst_rate ?? 3.0),
                ];
            });

        $recentInvoices = Invoice::with(['customer', 'branch'])->latest('billed_at')->take(10)->get();
        $oldGoldAvailable = OldGoldPurchase::with('customer')->where('status', 'approved')->whereNull('invoice_id')->get();

        // Per-customer settlement credits the cashier may draw on at this
        // checkout, with remaining balances derived from prior (non-
        // estimate, non-trashed) invoices. Convenience data only — the
        // server re-validates every reference at checkout/preview.
        $consumedBy = fn (string $refColumn, string $amountColumn) => Invoice::query()
            ->whereNotNull($refColumn)
            ->where('invoice_type', '!=', 'estimate')
            ->selectRaw("{$refColumn} as ref_id, SUM({$amountColumn}) as used")
            ->groupBy($refColumn)
            ->pluck('used', 'ref_id');
        $oldGoldUsed = $consumedBy('old_gold_purchase_id', 'old_gold_deduction');
        $advanceUsed = $consumedBy('advance_custom_order_id', 'advance_adjusted');
        $schemeUsed = $consumedBy('gold_scheme_id', 'scheme_adjusted');

        $adjustmentCatalog = [];
        foreach (OldGoldPurchase::where('status', 'approved')->whereNotNull('customer_id')->get() as $purchase) {
            $available = round((float) $purchase->valuation_amount - (float) ($oldGoldUsed[$purchase->id] ?? 0), 2);
            if ($available > 0) {
                $adjustmentCatalog[$purchase->customer_id]['oldGold'][] = [
                    'id' => $purchase->id,
                    'label' => "{$purchase->receipt_no} · {$purchase->item_description} · available ₹".number_format($available, 2),
                    'available' => $available,
                ];
            }
        }
        foreach (CustomOrder::where('status', '!=', 'cancelled')->where('advance_paid', '>', 0)->get() as $order) {
            $available = round((float) $order->advance_paid - (float) ($advanceUsed[$order->id] ?? 0), 2);
            if ($available > 0) {
                $adjustmentCatalog[$order->customer_id]['advances'][] = [
                    'id' => $order->id,
                    'label' => "{$order->order_no} · {$order->title} · advance available ₹".number_format($available, 2),
                    'available' => $available,
                ];
            }
        }
        foreach (GoldScheme::whereIn('status', ['active', 'matured'])->get() as $scheme) {
            $available = round((float) $scheme->total_paid - (float) ($schemeUsed[$scheme->id] ?? 0), 2);
            if ($available > 0) {
                $adjustmentCatalog[$scheme->customer_id]['schemes'][] = [
                    'id' => $scheme->id,
                    'label' => "{$scheme->scheme_no} · {$scheme->scheme_name} · available ₹".number_format($available, 2),
                    'available' => $available,
                ];
            }
        }
        $canOverrideRate = Auth::user()->canOverrideMetalRate();
        $gold22kRow = MetalRate::latestApprovedRow('Gold', '22K', $branchId);
        $default22kRate = $gold22kRow ? (float) $gold22kRow->rate_per_gram : 0.0;
        $default22kEffectiveAt = $gold22kRow?->effective_at?->timezone('Asia/Kolkata')->format('d M, h:i A');

        return view('pos.index', compact(
            'branchId', 'branches', 'customers', 'salespersons',
            'availableItems', 'recentInvoices', 'oldGoldAvailable', 'adjustmentCatalog',
            'canOverrideRate', 'default22kRate', 'default22kEffectiveAt'
        ));
    }

    public function calculatePreview(Request $request, JewelleryPriceCalculator $calculator)
    {
        $data = $request->validate([
            'items' => 'nullable|array|max:50',
            'items.*' => 'array',
            'items.*.gross_weight' => 'nullable|numeric|min:0',
            'items.*.stone_weight' => 'nullable|numeric|min:0',
            'items.*.net_weight' => 'nullable|numeric|min:0',
            'items.*.metal_rate' => 'nullable|numeric|min:0',
            'items.*.making_charge_type' => 'nullable|in:per_gram,percentage,fixed',
            'items.*.making_charge_rate' => 'nullable|numeric|min:0',
            'items.*.wastage_weight' => 'nullable|numeric|min:0',
            'items.*.wastage_pct' => 'nullable|numeric|min:0|max:100',
            'items.*.stone_charge' => 'nullable|numeric|min:0',
            'items.*.diamond_charge' => 'nullable|numeric|min:0',
            'items.*.hallmark_charge' => 'nullable|numeric|min:0',
            'items.*.other_charge' => 'nullable|numeric|min:0',
            'items.*.discount' => 'nullable|numeric|min:0',
            'items.*.gst_rate' => 'nullable|numeric|min:0|max:28',
            'discount_amount' => 'nullable|numeric|min:0',
            'gst_type' => 'nullable|in:intra,inter',
            'rounding_mode' => 'nullable|in:nearest_rupee,nearest_5,nearest_10,none',
            'old_gold_deduction' => 'nullable|numeric|min:0',
            'advance_adjusted' => 'nullable|numeric|min:0',
            'scheme_adjusted' => 'nullable|numeric|min:0',
            'customer_id' => 'nullable|exists:customers,id',
            'old_gold_purchase_id' => 'nullable|integer',
            'advance_custom_order_id' => 'nullable|integer',
            'gold_scheme_id' => 'nullable|integer',
        ]);

        // Preview must apply the same reference/balance rules as checkout.
        $this->validatePosAdjustments($request, lock: false);

        return response()->json($calculator->calculateInvoice(
            $data['items'] ?? [],
            $request->only(['discount_amount', 'gst_type', 'rounding_mode', 'old_gold_deduction', 'advance_adjusted', 'scheme_adjusted'])
        ));
    }

    /**
     * S3(b): every settlement adjustment must consume a real record owned
     * by the billed customer, resolved through the normal branch-scoped
     * queries (cross-branch ids simply do not resolve → 422). Remaining
     * balance = record value minus what prior non-estimate, non-trashed
     * invoices already consumed from it. Returns the validated references
     * to persist on the invoice (null when no amount was claimed).
     *
     * @return array{old_gold_purchase_id: int|null, advance_custom_order_id: int|null, gold_scheme_id: int|null}
     *
     * @throws ValidationException
     */
    private function validatePosAdjustments(Request $request, bool $lock): array
    {
        $customerId = $request->input('customer_id') ? (int) $request->input('customer_id') : null;
        $refs = [
            'old_gold_purchase_id' => null,
            'advance_custom_order_id' => null,
            'gold_scheme_id' => null,
        ];
        $errors = [];

        $consumed = fn (string $refColumn, string $amountColumn, int $refId) => (float) Invoice::query()
            ->where($refColumn, $refId)
            ->where('invoice_type', '!=', 'estimate')
            ->sum($amountColumn);

        $resolve = function (string $modelClass, mixed $id) use ($lock) {
            if (! $id) {
                return null;
            }
            $query = $modelClass::whereKey($id);
            if ($lock) {
                $query->lockForUpdate();
            }

            return $query->first();
        };

        // Old-gold exchange purchase.
        $oldGoldAmount = (float) $request->input('old_gold_deduction', 0);
        if ($oldGoldAmount > 0) {
            $purchase = $resolve(OldGoldPurchase::class, $request->input('old_gold_purchase_id'));
            if (! $purchase) {
                $errors['old_gold_purchase_id'] = 'Select the approved old-gold purchase this deduction is against.';
            } elseif (! $customerId || (int) $purchase->customer_id !== $customerId) {
                $errors['old_gold_purchase_id'] = 'The selected old-gold purchase does not belong to the billed customer.';
            } elseif ($purchase->status !== 'approved') {
                $errors['old_gold_purchase_id'] = 'Only an approved old-gold purchase can be used as a deduction.';
            } else {
                $available = round((float) $purchase->valuation_amount - $consumed('old_gold_purchase_id', 'old_gold_deduction', $purchase->id), 2);
                if ($oldGoldAmount > $available) {
                    $errors['old_gold_deduction'] = 'Old-gold deduction exceeds the available value of ₹'.number_format(max(0, $available), 2).' on the selected purchase.';
                } else {
                    $refs['old_gold_purchase_id'] = $purchase->id;
                }
            }
        }

        // Advance paid on a custom-order booking.
        $advanceAmount = (float) $request->input('advance_adjusted', 0);
        if ($advanceAmount > 0) {
            $order = $resolve(CustomOrder::class, $request->input('advance_custom_order_id'));
            if (! $order) {
                $errors['advance_custom_order_id'] = 'Select the custom order whose advance this adjustment is against.';
            } elseif (! $customerId || (int) $order->customer_id !== $customerId) {
                $errors['advance_custom_order_id'] = 'The selected advance booking does not belong to the billed customer.';
            } elseif ($order->status === 'cancelled') {
                $errors['advance_custom_order_id'] = 'A cancelled order\'s advance cannot be adjusted.';
            } else {
                $available = round((float) $order->advance_paid - $consumed('advance_custom_order_id', 'advance_adjusted', $order->id), 2);
                if ($advanceAmount > $available) {
                    $errors['advance_adjusted'] = 'Advance adjustment exceeds the available advance of ₹'.number_format(max(0, $available), 2).' on the selected booking.';
                } else {
                    $refs['advance_custom_order_id'] = $order->id;
                }
            }
        }

        // Gold savings scheme balance.
        $schemeAmount = (float) $request->input('scheme_adjusted', 0);
        if ($schemeAmount > 0) {
            $scheme = $resolve(GoldScheme::class, $request->input('gold_scheme_id'));
            if (! $scheme) {
                $errors['gold_scheme_id'] = 'Select the gold scheme this adjustment is against.';
            } elseif (! $customerId || (int) $scheme->customer_id !== $customerId) {
                $errors['gold_scheme_id'] = 'The selected scheme does not belong to the billed customer.';
            } elseif (! in_array($scheme->status, ['active', 'matured'], true)) {
                $errors['gold_scheme_id'] = 'Only an active or matured scheme balance can be adjusted.';
            } else {
                $available = round((float) $scheme->total_paid - $consumed('gold_scheme_id', 'scheme_adjusted', $scheme->id), 2);
                if ($schemeAmount > $available) {
                    $errors['scheme_adjusted'] = 'Scheme adjustment exceeds the available scheme balance of ₹'.number_format(max(0, $available), 2).'.';
                } else {
                    $refs['gold_scheme_id'] = $scheme->id;
                }
            }
        }

        if ($errors !== []) {
            throw ValidationException::withMessages($errors);
        }

        return $refs;
    }

    public function store(Request $request, JewelleryPriceCalculator $calculator)
    {
        $request->validate([
            'branch_id' => 'required|exists:branches,id',
            'customer_id' => 'nullable|exists:customers,id',
            'salesperson_id' => 'nullable|exists:users,id',
            'items' => 'required|array|min:1|max:50',
            'items.*.inventory_item_id' => 'nullable|integer|distinct|exists:inventory_items,id',
            'payment_method' => 'required|in:upi,cash,card,bank_transfer,bank',
            'paid_amount' => 'required|numeric|min:0',
            'old_gold_deduction' => 'nullable|numeric|min:0',
            'advance_adjusted' => 'nullable|numeric|min:0',
            'scheme_adjusted' => 'nullable|numeric|min:0',
            'old_gold_purchase_id' => 'nullable|integer',
            'advance_custom_order_id' => 'nullable|integer',
            'gold_scheme_id' => 'nullable|integer',
        ]);

        return DB::transaction(function () use ($request, $calculator) {
            // Metal rates always come from the latest approved rate. Only
            // admin/manager users may override, for this bill only; every
            // override is recorded below (invoice notes + audit log).
            $canOverrideRate = Auth::user()->canOverrideMetalRate();

            // A stocked piece may be sold once, from the branch that holds
            // it. Lock the rows so parallel checkouts cannot sell the same
            // piece twice.
            if ($request->input('invoice_type', 'sale') !== 'estimate') {
                foreach (collect($request->input('items', []))->pluck('inventory_item_id')->filter() as $invId) {
                    $stock = InventoryItem::whereKey($invId)->lockForUpdate()->first();
                    abort_if(
                        ! $stock || $stock->status !== 'available' || (int) $stock->branch_id !== (int) $request->input('branch_id'),
                        422,
                        'One of the selected items is no longer available at this branch.'
                    );
                }
            }

            // Settlement adjustments must consume a real, customer-owned
            // record with enough remaining balance (rows locked so two
            // parallel checkouts cannot spend the same balance twice).
            $adjustmentRefs = $this->validatePosAdjustments($request, lock: true);

            $rateOverrides = [];
            $items = collect($request->input('items', []))->map(function ($item) use ($request, $canOverrideRate, &$rateOverrides) {
                $latestRate = MetalRate::latestRate(
                    $item['metal_type'] ?? 'Gold',
                    $item['purity'] ?? '22K',
                    (int) $request->input('branch_id') ?: null
                );
                $submittedRate = (float) ($item['metal_rate'] ?? 0);
                if ($latestRate > 0 && abs($submittedRate - $latestRate) > 0.005) {
                    $rateOverrides[] = [
                        'product_name' => $item['product_name'] ?? 'Item',
                        'purity' => $item['purity'] ?? '22K',
                        'approved_rate' => $latestRate,
                        'used_rate' => $canOverrideRate ? $submittedRate : $latestRate,
                    ];
                    if (! $canOverrideRate) {
                        $item['metal_rate'] = $latestRate;
                    }
                }

                return $item;
            })->all();

            $calc = $calculator->calculateInvoice(
                $items,
                $request->only(['discount_amount', 'gst_type', 'rounding_mode', 'old_gold_deduction', 'advance_adjusted', 'scheme_adjusted'])
            );

            $paidAmount = (float) $request->input('paid_amount', 0);
            $grandTotal = (float) $calc['grand_total'];
            $balanceDue = max(0, round($grandTotal - $paidAmount, 2));
            $invoiceType = $request->input('invoice_type', 'sale');
            $status = $invoiceType === 'estimate' ? 'estimate' : ($balanceDue <= 0 ? 'paid' : ($paidAmount > 0 ? 'partial' : 'credit'));

            // Invoice numbers are globally unique: the sequence must be
            // computed unscoped, not from the actor-branch-local max.
            $nextId = (Invoice::withTrashed()->withoutGlobalScope('actorBranch')->max('id') ?? 0) + 1;
            $invoiceNo = 'INV-'.date('Y').'-'.str_pad($nextId, 4, '0', STR_PAD_LEFT);

            $invoice = Invoice::create([
                'invoice_no' => $invoiceNo,
                'branch_id' => $request->branch_id,
                'customer_id' => $request->customer_id ?: null,
                'salesperson_id' => $request->salesperson_id ?: Auth::id(),
                'cashier_id' => Auth::id(),
                'invoice_type' => $invoiceType,
                'gst_type' => $request->input('gst_type', 'intra'),
                'subtotal' => $calc['subtotal'],
                'making_total' => $calc['making_total'],
                'stone_total' => $calc['stone_total'],
                'discount_amount' => $calc['discount_amount'],
                'cgst_amount' => $calc['cgst_amount'],
                'sgst_amount' => $calc['sgst_amount'],
                'igst_amount' => $calc['igst_amount'],
                'round_off' => $calc['round_off'],
                'old_gold_deduction' => $calc['old_gold_deduction'],
                'old_gold_purchase_id' => $adjustmentRefs['old_gold_purchase_id'],
                'advance_adjusted' => $calc['advance_adjusted'],
                'advance_custom_order_id' => $adjustmentRefs['advance_custom_order_id'],
                'scheme_adjusted' => $calc['scheme_adjusted'],
                'gold_scheme_id' => $adjustmentRefs['gold_scheme_id'],
                'grand_total' => $grandTotal,
                'paid_amount' => $paidAmount,
                'balance_due' => $balanceDue,
                'status' => $status,
                'notes' => collect([$request->notes, $canOverrideRate && $rateOverrides ? 'Rate override: '.collect($rateOverrides)->map(fn ($o) => "{$o['product_name']} ({$o['purity']}) approved ₹{$o['approved_rate']}/g → used ₹{$o['used_rate']}/g")->implode('; ') : null])
                    ->filter()->implode("\n") ?: null,
                'billed_at' => now(),
            ]);

            if ($adjustmentRefs['old_gold_purchase_id']) {
                OldGoldPurchase::whereKey($adjustmentRefs['old_gold_purchase_id'])
                    ->whereNull('invoice_id')
                    ->update(['invoice_id' => $invoice->id]);
            }

            foreach ($items as $idx => $rawItem) {
                $ci = $calc['items'][$idx];
                $invItemId = $rawItem['inventory_item_id'] ?? null;

                InvoiceItem::create([
                    'invoice_id' => $invoice->id,
                    'inventory_item_id' => $invItemId,
                    'product_name' => $rawItem['product_name'] ?? 'Jewellery Item',
                    'metal_type' => $rawItem['metal_type'] ?? 'Gold',
                    'purity' => $rawItem['purity'] ?? '22K',
                    'gross_weight' => $ci['gross_weight'],
                    'stone_weight' => $ci['stone_weight'],
                    'net_weight' => $ci['net_weight'],
                    'metal_rate' => $ci['metal_rate'],
                    'metal_value' => $ci['metal_value'],
                    'wastage_pct' => $ci['wastage_pct'],
                    'wastage_weight' => $ci['wastage_weight'],
                    'wastage_value' => $ci['wastage_value'],
                    'making_charge_type' => $ci['making_charge_type'],
                    'making_charge_rate' => $ci['making_charge_rate'],
                    'making_charge_amount' => $ci['making_charge_amount'],
                    'stone_charge' => $ci['stone_charge'],
                    'diamond_charge' => $ci['diamond_charge'],
                    'hallmark_charge' => $ci['hallmark_charge'],
                    'other_charge' => $ci['other_charge'],
                    'discount' => $ci['discount'],
                    'taxable_value' => $ci['taxable_value'],
                    'gst_rate' => $ci['gst_rate'],
                    'gst_amount' => $ci['gst_amount'],
                    'line_total' => $ci['line_total'],
                ]);

                if ($invItemId && $invoiceType !== 'estimate') {
                    InventoryItem::where('id', $invItemId)->update(['status' => 'sold']);
                    StockMovement::create([
                        'inventory_item_id' => $invItemId,
                        'branch_id' => $request->branch_id,
                        'type' => 'sale',
                        'reference' => $invoiceNo,
                        'notes' => "Sold via POS {$invoiceNo}",
                        'user_id' => Auth::id(),
                    ]);
                }
            }

            if ($paidAmount > 0) {
                InvoicePayment::create([
                    'invoice_id' => $invoice->id,
                    'method' => $request->payment_method,
                    'amount' => $paidAmount,
                    'reference_no' => $request->payment_reference,
                    'paid_at' => now(),
                    'received_by' => Auth::id(),
                ]);
            }

            if ($request->customer_id && $invoiceType !== 'estimate') {
                $customer = Customer::find($request->customer_id);
                if ($customer) {
                    if ($balanceDue > 0) {
                        $customer->increment('outstanding_balance', $balanceDue);
                    }
                    $earnedPoints = (int) floor($grandTotal / 500);
                    if ($earnedPoints > 0) {
                        $customer->increment('loyalty_points', $earnedPoints);
                        LoyaltyTransaction::create([
                            'customer_id' => $customer->id,
                            'user_id' => Auth::id(),
                            'points' => $earnedPoints,
                            'type' => 'earn',
                            'reference' => $invoiceNo,
                            'description' => "Earned on invoice {$invoiceNo}",
                        ]);
                    }
                }
            }

            AuditService::log('POS', 'create_invoice', "Generated invoice {$invoiceNo} for ₹{$grandTotal}", $invoice);

            foreach ($rateOverrides as $override) {
                AuditService::log('POS', 'metal_rate_override', sprintf(
                    'Invoice %s: %s (%s) approved rate ₹%s/g, %s ₹%s/g by %s',
                    $invoiceNo, $override['product_name'], $override['purity'],
                    number_format((float) $override['approved_rate'], 2),
                    $canOverrideRate ? 'override used' : 'auto rate enforced',
                    number_format((float) $override['used_rate'], 2),
                    Auth::user()->name
                ), $invoice);
            }

            return redirect()->route('pos.invoice', ['invoice' => $invoice->id])
                ->with('success', "Invoice {$invoiceNo} generated successfully!");
        });
    }

    public function showInvoice(Invoice $invoice, Request $request)
    {
        $invoice->load(['branch', 'customer', 'salesperson', 'cashier', 'items.inventoryItem', 'payments']);
        $format = $request->get('format', 'a4');

        return view('pos.invoice', compact('invoice', 'format'));
    }

    public function invoices(Request $request)
    {
        $invoices = Invoice::with(['customer', 'branch', 'salesperson'])
            ->when($request->status, fn ($q, $s) => $q->where('status', $s))
            ->when($request->search, fn ($q, $s) => $q->where('invoice_no', 'like', "%{$s}%"))
            ->latest('billed_at')
            ->paginate(25);

        $returns = SalesReturn::with(['invoice', 'customer', 'branch'])->latest()->take(15)->get();

        return view('pos.invoices_list', compact('invoices', 'returns'));
    }

    public function cancelInvoice(Invoice $invoice, Request $request)
    {
        $invoice->update(['status' => 'cancelled']);
        foreach ($invoice->items as $item) {
            if ($item->inventory_item_id) {
                InventoryItem::where('id', $item->inventory_item_id)->update(['status' => 'available']);
            }
        }
        InvoiceModification::create([
            'invoice_id' => $invoice->id,
            'user_id' => Auth::id(),
            'action' => 'cancelled',
            'details' => $request->input('reason', 'Cancelled by user'),
        ]);
        AuditService::log('POS', 'cancel', "Cancelled invoice {$invoice->invoice_no}", $invoice);

        return back()->with('success', "Invoice {$invoice->invoice_no} cancelled and stock restored.");
    }

    public function storeReturn(Request $request)
    {
        $data = $request->validate([
            'invoice_id' => 'required|exists:invoices,id',
            'return_type' => 'required|in:return,exchange,refund',
            'return_weight' => 'required|numeric|min:0',
            'tested_purity' => 'nullable|string',
            'return_value' => 'required|numeric|min:0',
            'refund_amount' => 'required|numeric|min:0',
            'condition' => 'required|string',
            'reason' => 'required|string',
        ]);

        $invoice = Invoice::findOrFail($data['invoice_id']);

        // Only the admin (owner) auto-approves at creation. Everyone else
        // (manager included) creates a pending return that a *different*
        // approver must approve via the approvals workflow (SoD).
        $isAdmin = Auth::user()->hasRole('admin');

        $ret = SalesReturn::create($data + [
            'return_no' => 'RET-'.strtoupper(Str::random(6)),
            'customer_id' => $invoice->customer_id,
            'branch_id' => $invoice->branch_id,
            'status' => $isAdmin ? 'approved' : 'pending_approval',
            'approved_by' => $isAdmin ? Auth::id() : null,
        ]);

        if ($ret->status === 'approved') {
            $invoice->update(['status' => 'returned']);
        } else {
            ApprovalRequest::create([
                'branch_id' => $invoice->branch_id,
                'type' => 'sales_return',
                'subject_type' => SalesReturn::class,
                'subject_id' => $ret->id,
                'requested_by' => Auth::id(),
                'reason' => "Sales return {$ret->return_no} ({$data['return_type']}) refund ₹{$data['refund_amount']} against {$invoice->invoice_no}",
                'payload' => ['return_id' => $ret->id, 'refund_amount' => $data['refund_amount']],
            ]);
        }

        AuditService::log('SalesReturn', 'create', "Registered {$data['return_type']} {$ret->return_no}", $ret);

        return back()->with('success', "Sales return {$ret->return_no} recorded.");
    }

    public function destroyInvoice(Invoice $invoice)
    {
        $invNo = $invoice->invoice_no;
        foreach ($invoice->items as $item) {
            if ($item->inventory_item_id) {
                InventoryItem::where('id', $item->inventory_item_id)->update(['status' => 'available']);
            }
        }
        // Soft delete only: line items/payments stay in the DB as financial
        // history behind the trashed invoice.
        $invoice->delete();

        AuditService::log('POS', 'delete_invoice', "Deleted invoice {$invNo}");

        return back()->with('success', "Invoice {$invNo} deleted and stock restored.");
    }

    public function destroyReturn(SalesReturn $salesReturn)
    {
        $retNo = $salesReturn->return_no;
        $salesReturn->delete();

        AuditService::log('SalesReturn', 'delete', "Deleted return {$retNo}");

        return back()->with('success', "Sales return {$retNo} deleted.");
    }
}
