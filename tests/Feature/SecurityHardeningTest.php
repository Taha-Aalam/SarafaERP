<?php

namespace Tests\Feature;

use App\Models\ApprovalRequest;
use App\Models\Branch;
use App\Models\Customer;
use App\Models\FinancialAccount;
use App\Models\GoldScheme;
use App\Models\InventoryItem;
use App\Models\Invoice;
use App\Models\ManufacturingOrder;
use App\Models\MetalRate;
use App\Models\OldGoldPurchase;
use App\Models\PurchaseInvoice;
use App\Models\SchemeInstallment;
use App\Models\User;
use App\Models\Voucher;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Regression tests for the security-hardening pass: privilege-escalation
 * guards, ledger/stock integrity invariants, and browser security headers.
 */
class SecurityHardeningTest extends TestCase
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

    public function test_web_responses_carry_security_headers(): void
    {
        $this->get('/login')
            ->assertOk()
            ->assertHeader('X-Content-Type-Options', 'nosniff')
            ->assertHeader('X-Frame-Options', 'DENY')
            ->assertHeader('Referrer-Policy', 'strict-origin-when-cross-origin');
    }

    public function test_staff_creation_cannot_mint_admin_or_weak_password(): void
    {
        $this->actingAs($this->user('admin@sarafaerp.in'));

        $this->post('/staff', [
            'name' => 'Escalation Probe',
            'email' => 'escalation.probe@example.com',
            'password' => 'a-very-long-password',
            'branch_id' => Branch::firstOrFail()->id,
            'role' => 'admin',
        ])->assertSessionHasErrors('role');

        $this->assertDatabaseMissing('users', ['email' => 'escalation.probe@example.com']);

        $this->post('/staff', [
            'name' => 'Weak Password Probe',
            'email' => 'weak.probe@example.com',
            'password' => 'password',
            'branch_id' => Branch::firstOrFail()->id,
            'role' => 'cashier',
        ])->assertSessionHasErrors('password');

        $this->assertDatabaseMissing('users', ['email' => 'weak.probe@example.com']);
    }

    public function test_approval_cannot_be_decided_twice(): void
    {
        $approval = ApprovalRequest::where('status', 'pending')->firstOrFail();

        $this->actingAs($this->user('manager@sarafaerp.in'))
            ->post(route('admin.approvals.decide', $approval), ['status' => 'approved'])
            ->assertRedirect();
        $this->assertSame('approved', $approval->refresh()->status);

        $this->actingAs($this->user('admin@sarafaerp.in'))
            ->post(route('admin.approvals.decide', $approval), ['status' => 'rejected'])
            ->assertStatus(409);

        $this->assertSame('approved', $approval->refresh()->status);
    }

    public function test_deleting_a_voucher_reverses_its_balance_effect(): void
    {
        $account = FinancialAccount::where('code', '1002')->firstOrFail();
        $balanceBefore = (float) $account->balance;

        $this->actingAs($this->user('admin@sarafaerp.in'));

        $this->post(route('finance.vouchers.store'), [
            'branch_id' => Branch::firstOrFail()->id,
            'type' => 'receipt',
            'account_id' => $account->id,
            'amount' => 1000,
            'voucher_date' => now()->toDateString(),
            'narration' => 'SECURITY-TEST receipt',
        ])->assertRedirect();

        $this->assertEquals($balanceBefore + 1000, (float) $account->fresh()->balance);

        $voucher = Voucher::where('narration', 'SECURITY-TEST receipt')->firstOrFail();
        $this->delete(route('finance.vouchers.destroy', $voucher))->assertRedirect();

        $this->assertEquals($balanceBefore, (float) $account->fresh()->balance);
        $this->assertDatabaseMissing('vouchers', ['id' => $voucher->id]);
    }

    public function test_supplier_payment_cannot_exceed_outstanding_balance(): void
    {
        $invoice = PurchaseInvoice::firstOrFail();
        $paidBefore = (float) $invoice->paid_amount;

        $this->actingAs($this->user('admin@sarafaerp.in'));

        $this->post(route('suppliers.pay'), [
            'purchase_invoice_id' => $invoice->id,
            'amount' => 999999999,
            'method' => 'bank_transfer',
            'payment_date' => now()->toDateString(),
        ])->assertStatus(422);

        $this->assertEquals($paidBefore, (float) $invoice->fresh()->paid_amount);
    }

    public function test_scheme_installment_cannot_be_collected_twice(): void
    {
        $installment = SchemeInstallment::where('status', 'pending')->orderBy('id')->firstOrFail();
        $scheme = GoldScheme::findOrFail($installment->gold_scheme_id);
        $paidBefore = (float) $scheme->total_paid;

        $this->actingAs($this->user('cashier@sarafaerp.in'));

        $this->post(route('schemes.pay', $installment))->assertRedirect();
        $this->assertEquals($paidBefore + (float) $installment->amount, (float) $scheme->fresh()->total_paid);

        $this->post(route('schemes.pay', $installment))->assertRedirect();
        $this->assertEquals($paidBefore + (float) $installment->amount, (float) $scheme->fresh()->total_paid);
    }

    public function test_pending_old_gold_cannot_be_transferred_to_refinery(): void
    {
        $record = OldGoldPurchase::create([
            'receipt_no' => 'OGP-SECURITY-TEST',
            'branch_id' => Branch::firstOrFail()->id,
            'item_description' => 'Security test scrap',
            'gross_weight' => 5,
            'net_weight' => 5,
            'tested_purity' => '22K',
            'purity_pct' => 91.6,
            'fine_gold_weight' => 4.58,
            'applied_rate' => 7500,
            'valuation_amount' => 34350,
            'settlement_type' => 'cash',
            'customer_declaration' => true,
            'status' => 'pending_approval',
        ]);

        $this->actingAs($this->user('manager@sarafaerp.in'));

        $this->post(route('old_gold.refinery', $record), ['refinery_name' => 'Probe Refinery'])
            ->assertStatus(422);

        $this->assertSame('pending_approval', $record->refresh()->status);
    }

    public function test_only_available_stock_can_be_transferred(): void
    {
        $item = InventoryItem::firstOrFail();
        $item->update(['status' => 'sold']);
        $branchBefore = $item->branch_id;
        $otherBranch = Branch::whereKeyNot($branchBefore)->firstOrFail();

        $this->actingAs($this->user('manager@sarafaerp.in'));

        $this->post(route('inventory.transfer'), [
            'inventory_item_id' => $item->id,
            'to_branch_id' => $otherBranch->id,
        ])->assertStatus(422);

        $this->assertSame($branchBefore, $item->fresh()->branch_id);
    }

    public function test_pos_checkout_cannot_resell_a_sold_item(): void
    {
        $item = InventoryItem::with('product')->where('status', 'available')->firstOrFail();
        $item->update(['status' => 'sold']);
        $invoicesBefore = Invoice::count();

        $this->actingAs($this->user('admin@sarafaerp.in'));

        $this->post(route('pos.store'), [
            'branch_id' => $item->branch_id,
            'customer_id' => Customer::firstOrFail()->id,
            'invoice_type' => 'sale',
            'gst_type' => 'intra',
            'payment_method' => 'upi',
            'paid_amount' => 1000,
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
        ])->assertStatus(422);

        $this->assertSame($invoicesBefore, Invoice::count());
    }

    public function test_approved_rate_cannot_be_approved_again(): void
    {
        $this->actingAs($this->user('admin@sarafaerp.in'));

        $this->post('/rates', [
            'branch_id' => Branch::firstOrFail()->id,
            'metal_type' => 'Silver',
            'purity' => '999',
            'rate_per_gram' => 123.45,
            'notes' => 'SECURITY-TEST admin rate',
        ])->assertRedirect();

        $rate = MetalRate::where('notes', 'SECURITY-TEST admin rate')->firstOrFail();
        $this->assertSame('approved', $rate->status);

        $this->post(route('rates.approve', $rate))->assertStatus(409);
    }

    public function test_workshop_rejects_unknown_stage_and_hides_custom_orders_from_artisans(): void
    {
        $artisan = $this->user('rahim@sarafaerp.in');
        $own = ManufacturingOrder::where('artisan_id', $artisan->id)->firstOrFail();

        $this->actingAs($artisan);

        $this->post(route('workshop.mfg.stage', $own), ['stage' => 'pwned'])
            ->assertSessionHasErrors('stage');
        $this->assertNotSame('pwned', $own->refresh()->stage);

        $this->get('/workshop')->assertOk()->assertDontSee('ORD-2026-001');
    }

    public function test_demo_login_rejects_inactive_users(): void
    {
        config(['app.demo_login_enabled' => true]);

        $user = $this->user('ananya@sarafaerp.in');
        $user->update(['is_active' => false]);

        $this->post(route('demo.login', $user))->assertForbidden();
        $this->assertGuest();
    }
}
