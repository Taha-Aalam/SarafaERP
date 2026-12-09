<?php

namespace Tests\Feature;

use App\Models\Branch;
use App\Models\Customer;
use App\Models\CustomOrder;
use App\Models\GoldScheme;
use App\Models\InventoryItem;
use App\Models\Invoice;
use App\Models\OldGoldPurchase;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * S3(b): POS settlement adjustments must consume real, customer-owned
 * records with derived remaining balances — in checkout AND preview.
 */
class PosAdjustmentsTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
    }

    private function user(string $email): User
    {
        return User::where('email', $email)->firstOrFail();
    }

    private function checkoutPayload(array $overrides = []): array
    {
        $item = InventoryItem::with('product')
            ->where('status', 'available')
            ->where('branch_id', Branch::firstOrFail()->id)
            ->latest('id')
            ->firstOrFail();

        return array_merge([
            'branch_id' => 1,
            'customer_id' => Customer::firstOrFail()->id,
            'invoice_type' => 'sale',
            'gst_type' => 'intra',
            'payment_method' => 'upi',
            'paid_amount' => 100000,
            'items' => [[
                'inventory_item_id' => $item->id,
                'product_name' => $item->product->name,
                'metal_type' => $item->product->metal_type,
                'purity' => $item->purity,
                'gross_weight' => $item->gross_weight,
                'stone_weight' => $item->stone_weight,
                'net_weight' => $item->net_weight,
                'metal_rate' => 7200,
                'making_charge_type' => 'per_gram',
                'making_charge_rate' => 600,
                'wastage_pct' => 2,
                'stone_charge' => 0,
                'diamond_charge' => 0,
                'hallmark_charge' => 45,
                'other_charge' => 0,
                'discount' => 0,
                'gst_rate' => 3,
            ]],
        ], $overrides);
    }

    private function makeOldGold(int $customerId, float $valuation, int $branchId = 1, string $receipt = 'OGP-TEST-1'): OldGoldPurchase
    {
        return OldGoldPurchase::create([
            'receipt_no' => $receipt,
            'branch_id' => $branchId,
            'customer_id' => $customerId,
            'item_description' => 'S3b test old gold',
            'gross_weight' => 10,
            'net_weight' => 10,
            'tested_purity' => '22K',
            'purity_pct' => 91.6,
            'fine_gold_weight' => 9.16,
            'applied_rate' => $valuation / 10,
            'deduction_pct' => 2,
            'melting_loss_pct' => 1,
            'valuation_amount' => $valuation,
            'settlement_type' => 'exchange',
            'customer_declaration' => true,
            'status' => 'approved',
        ]);
    }

    public function test_fabricated_old_gold_deduction_without_reference_is_rejected(): void
    {
        $invoicesBefore = Invoice::count();

        $this->actingAs($this->user('cashier@sarafaerp.in'))
            ->post(route('pos.store'), $this->checkoutPayload(['old_gold_deduction' => 500]))
            ->assertSessionHasErrors('old_gold_purchase_id');

        $this->assertSame($invoicesBefore, Invoice::count());
    }

    public function test_old_gold_deduction_exceeding_available_value_is_rejected(): void
    {
        $customer = Customer::firstOrFail();
        $purchase = $this->makeOldGold($customer->id, 10000);

        $this->actingAs($this->user('cashier@sarafaerp.in'))
            ->post(route('pos.store'), $this->checkoutPayload([
                'old_gold_purchase_id' => $purchase->id,
                'old_gold_deduction' => 10001,
            ]))
            ->assertSessionHasErrors('old_gold_deduction');
    }

    public function test_valid_old_gold_deduction_consumes_balance_for_later_invoices(): void
    {
        $customer = Customer::firstOrFail();
        $purchase = $this->makeOldGold($customer->id, 10000);
        $cashier = $this->user('cashier@sarafaerp.in');

        $this->actingAs($cashier)
            ->post(route('pos.store'), $this->checkoutPayload([
                'old_gold_purchase_id' => $purchase->id,
                'old_gold_deduction' => 4000,
            ]))
            ->assertRedirect();

        $invoice = Invoice::where('old_gold_purchase_id', $purchase->id)->firstOrFail();
        $this->assertEquals(4000, (float) $invoice->old_gold_deduction);
        $this->assertSame($invoice->id, $purchase->fresh()->invoice_id);

        // Remainder is 6,000: claiming 6,001 on a second bill is rejected.
        $this->actingAs($cashier)
            ->post(route('pos.store'), $this->checkoutPayload([
                'old_gold_purchase_id' => $purchase->id,
                'old_gold_deduction' => 6001,
            ]))
            ->assertSessionHasErrors('old_gold_deduction');

        // Claiming exactly the remainder works, after which nothing remains.
        $this->actingAs($cashier)
            ->post(route('pos.store'), $this->checkoutPayload([
                'old_gold_purchase_id' => $purchase->id,
                'old_gold_deduction' => 6000,
            ]))
            ->assertRedirect();

        $this->actingAs($cashier)
            ->post(route('pos.store'), $this->checkoutPayload([
                'old_gold_purchase_id' => $purchase->id,
                'old_gold_deduction' => 1,
            ]))
            ->assertSessionHasErrors('old_gold_deduction');
    }

    public function test_old_gold_purchase_of_another_customer_and_other_branch_are_rejected(): void
    {
        $customer = Customer::firstOrFail();
        $otherCustomer = Customer::skip(1)->firstOrFail();
        $wrongCustomer = $this->makeOldGold($otherCustomer->id, 10000, receipt: 'OGP-TEST-WRONG-CUST');
        $otherBranch = $this->makeOldGold($customer->id, 10000, branchId: 2, receipt: 'OGP-TEST-XBRANCH');

        $cashier = $this->user('cashier@sarafaerp.in');

        $this->actingAs($cashier)
            ->post(route('pos.store'), $this->checkoutPayload([
                'old_gold_purchase_id' => $wrongCustomer->id,
                'old_gold_deduction' => 100,
            ]))
            ->assertSessionHasErrors('old_gold_purchase_id');

        $this->actingAs($cashier)
            ->post(route('pos.store'), $this->checkoutPayload([
                'old_gold_purchase_id' => $otherBranch->id,
                'old_gold_deduction' => 100,
            ]))
            ->assertSessionHasErrors('old_gold_purchase_id');
    }

    public function test_advance_adjustment_requires_valid_custom_order_reference(): void
    {
        $customer = Customer::firstOrFail();
        $order = CustomOrder::create([
            'order_no' => 'ORD-S3B-ADV-1',
            'branch_id' => 1,
            'customer_id' => $customer->id,
            'title' => 'S3b advance booking',
            'metal_type' => 'Gold',
            'purity' => '22K',
            'estimated_weight' => 10,
            'estimated_amount' => 80000,
            'advance_paid' => 8000,
            'status' => 'in_production',
        ]);
        $cashier = $this->user('cashier@sarafaerp.in');

        // No reference.
        $this->actingAs($cashier)
            ->post(route('pos.store'), $this->checkoutPayload(['advance_adjusted' => 100]))
            ->assertSessionHasErrors('advance_custom_order_id');

        // Over-claim.
        $this->actingAs($cashier)
            ->post(route('pos.store'), $this->checkoutPayload([
                'advance_custom_order_id' => $order->id,
                'advance_adjusted' => 8001,
            ]))
            ->assertSessionHasErrors('advance_adjusted');

        // Valid claim consumes the advance.
        $this->actingAs($cashier)
            ->post(route('pos.store'), $this->checkoutPayload([
                'advance_custom_order_id' => $order->id,
                'advance_adjusted' => 8000,
            ]))
            ->assertRedirect();

        $invoice = Invoice::where('advance_custom_order_id', $order->id)->firstOrFail();
        $this->assertEquals(8000, (float) $invoice->advance_adjusted);

        $this->actingAs($cashier)
            ->post(route('pos.store'), $this->checkoutPayload([
                'advance_custom_order_id' => $order->id,
                'advance_adjusted' => 1,
            ]))
            ->assertSessionHasErrors('advance_adjusted');
    }

    public function test_scheme_adjustment_requires_valid_scheme_and_derives_balance(): void
    {
        $customer = Customer::firstOrFail();
        $scheme = GoldScheme::create([
            'scheme_no' => 'SCH-S3B-1',
            'branch_id' => 1,
            'customer_id' => $customer->id,
            'scheme_name' => 'S3b test scheme',
            'monthly_amount' => 10000,
            'duration_months' => 11,
            'bonus_amount' => 10000,
            'start_date' => now()->subMonths(2)->startOfMonth(),
            'maturity_date' => now()->addMonths(9)->startOfMonth(),
            'total_paid' => 20000,
            'status' => 'active',
        ]);
        $cashier = $this->user('cashier@sarafaerp.in');

        $this->actingAs($cashier)
            ->post(route('pos.store'), $this->checkoutPayload(['scheme_adjusted' => 100]))
            ->assertSessionHasErrors('gold_scheme_id');

        $this->actingAs($cashier)
            ->post(route('pos.store'), $this->checkoutPayload([
                'gold_scheme_id' => $scheme->id,
                'scheme_adjusted' => 20001,
            ]))
            ->assertSessionHasErrors('scheme_adjusted');

        $this->actingAs($cashier)
            ->post(route('pos.store'), $this->checkoutPayload([
                'gold_scheme_id' => $scheme->id,
                'scheme_adjusted' => 5000,
            ]))
            ->assertRedirect();

        $invoice = Invoice::where('gold_scheme_id', $scheme->id)->firstOrFail();
        $this->assertEquals(5000, (float) $invoice->scheme_adjusted);

        // 15,000 remains: 15,001 must be rejected on the next bill.
        $this->actingAs($cashier)
            ->post(route('pos.store'), $this->checkoutPayload([
                'gold_scheme_id' => $scheme->id,
                'scheme_adjusted' => 15001,
            ]))
            ->assertSessionHasErrors('scheme_adjusted');
    }

    public function test_calculate_preview_applies_the_same_adjustment_rules(): void
    {
        $customer = Customer::firstOrFail();
        $purchase = $this->makeOldGold($customer->id, 10000);

        $this->actingAs($this->user('admin@sarafaerp.in'));

        // Fabricated amount, no reference.
        $this->postJson(route('pos.calculate'), $this->checkoutPayload(['old_gold_deduction' => 500]))
            ->assertStatus(422);

        // Over-claim against the referenced purchase.
        $this->postJson(route('pos.calculate'), $this->checkoutPayload([
            'old_gold_purchase_id' => $purchase->id,
            'old_gold_deduction' => 10001,
        ]))->assertStatus(422);

        // Fabricated advance + scheme amounts are rejected in preview too.
        $this->postJson(route('pos.calculate'), $this->checkoutPayload(['advance_adjusted' => 100]))
            ->assertStatus(422);
        $this->postJson(route('pos.calculate'), $this->checkoutPayload(['scheme_adjusted' => 100]))
            ->assertStatus(422);

        // Valid linked deduction previews successfully.
        $this->postJson(route('pos.calculate'), $this->checkoutPayload([
            'old_gold_purchase_id' => $purchase->id,
            'old_gold_deduction' => 1000,
        ]))->assertOk()->assertJsonStructure(['grand_total']);
    }
}
