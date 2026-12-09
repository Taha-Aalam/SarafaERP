<?php

namespace Tests\Feature;

use App\Models\Branch;
use App\Models\GoldScheme;
use App\Models\Invoice;
use App\Models\Product;
use App\Models\PurchaseInvoice;
use App\Models\SchemeInstallment;
use App\Models\Supplier;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Part C: non-admin users are scoped to their own branch for reads and
 * writes. Cross-branch records by id resolve as 404 (route-model binding
 * ignores them via the actorBranch global scope). Seeded geography:
 * branch 1 = HQ (admin/manager/cashier/salesperson/artisan),
 * branch 2 = Bandra (vikram, manager).
 */
class BranchIsolationTest extends TestCase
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

    public function test_manager_cannot_open_or_cancel_another_branchs_invoice(): void
    {
        $invoice = Invoice::firstOrFail();
        $this->assertSame(1, (int) $invoice->branch_id);

        $vikram = $this->user('vikram@sarafaerp.in');
        $this->assertSame(2, (int) $vikram->branch_id);

        $this->actingAs($vikram)->get(route('pos.invoice', $invoice))->assertNotFound();
        $this->actingAs($vikram)->post(route('pos.cancel', $invoice))->assertNotFound();
        $this->assertNotSame('cancelled', $invoice->fresh()->status);

        // The invoice list does not leak the other branch's invoices.
        $this->actingAs($vikram)->get(route('pos.invoices'))->assertOk()->assertDontSee('INV-2026-0001');

        // Same-branch access still works for the HQ cashier, and admin is global.
        $cashier = $this->user('cashier@sarafaerp.in');
        $this->actingAs($cashier)->get(route('pos.invoice', $invoice))->assertOk();
        $this->actingAs($this->user('admin@sarafaerp.in'))->get(route('pos.invoice', $invoice))->assertOk();
    }

    public function test_inventory_is_branch_scoped(): void
    {
        $vikram = $this->user('vikram@sarafaerp.in');

        // Bandra's piece is JW-00005; HQ pieces (JW-00001…) must not appear.
        $this->actingAs($vikram)->get(route('inventory.index'))
            ->assertOk()
            ->assertSee('JW-00005')
            ->assertDontSee('JW-00001');
    }

    public function test_cross_branch_purchase_invoice_cannot_be_deleted_but_same_branch_can(): void
    {
        $hqBill = PurchaseInvoice::create([
            'bill_no' => 'PUR-BRANCH-TEST-A',
            'supplier_id' => Supplier::firstOrFail()->id,
            'branch_id' => 1,
            'bill_date' => now(),
            'metal_type' => 'Gold',
            'purity' => '22K',
            'metal_weight' => 10,
            'total_amount' => 100000,
            'paid_amount' => 0,
            'status' => 'unpaid',
        ]);
        $bandraBill = PurchaseInvoice::create([
            'bill_no' => 'PUR-BRANCH-TEST-B',
            'supplier_id' => Supplier::firstOrFail()->id,
            'branch_id' => 2,
            'bill_date' => now(),
            'metal_type' => 'Gold',
            'purity' => '22K',
            'metal_weight' => 10,
            'total_amount' => 100000,
            'paid_amount' => 0,
            'status' => 'unpaid',
        ]);

        $vikram = $this->user('vikram@sarafaerp.in');

        $this->actingAs($vikram)->delete(route('purchases.destroy', $hqBill))->assertNotFound();
        $this->assertDatabaseHas('purchase_invoices', ['id' => $hqBill->id, 'deleted_at' => null]);

        $this->actingAs($vikram)->delete(route('purchases.destroy', $bandraBill))->assertRedirect();
        $this->assertSoftDeleted('purchase_invoices', ['id' => $bandraBill->id]);
    }

    public function test_creating_inventory_forces_actor_branch_over_input(): void
    {
        $vikram = $this->user('vikram@sarafaerp.in');

        $this->actingAs($vikram)->post(route('inventory.store'), [
            'product_id' => Product::firstOrFail()->id,
            'branch_id' => 1, // HQ input must be ignored for a Bandra actor
            'gross_weight' => 10,
            'purity' => '22K',
            'huid' => 'HUID-BRANCH-TEST-1',
        ])->assertRedirect();

        $this->assertDatabaseHas('inventory_items', [
            'huid' => 'HUID-BRANCH-TEST-1',
            'branch_id' => 2,
        ]);
    }

    public function test_finance_and_workshop_lists_are_branch_scoped(): void
    {
        $vikram = $this->user('vikram@sarafaerp.in');

        // Seeded HQ voucher and manufacturing job must not surface.
        $this->actingAs($vikram)->get(route('finance.index'))->assertOk()->assertDontSee('VCH-2026-001');
        $this->actingAs($vikram)->get(route('workshop.index'))->assertOk()->assertDontSee('MFG-2026-001');
    }

    public function test_cross_branch_scheme_installment_cannot_be_collected(): void
    {
        $installment = SchemeInstallment::where('status', 'pending')->orderBy('id')->firstOrFail();
        $scheme = GoldScheme::findOrFail($installment->gold_scheme_id);
        $this->assertSame(1, (int) $scheme->branch_id);
        $paidBefore = (float) $scheme->total_paid;

        $vikram = $this->user('vikram@sarafaerp.in');

        $this->actingAs($vikram)->post(route('schemes.pay', $installment))->assertNotFound();

        $this->assertEquals($paidBefore, (float) GoldScheme::withoutGlobalScopes()->findOrFail($scheme->id)->total_paid);
        $this->assertSame('pending', $installment->fresh()->status);
    }

    public function test_branches_list_shows_only_own_branch_to_non_admin(): void
    {
        $hq = Branch::firstOrFail();
        $bandra = Branch::findOrFail(2);

        $this->actingAs($this->user('vikram@sarafaerp.in'))->get(route('admin.branches'))
            ->assertOk()
            ->assertSee($bandra->name)
            ->assertDontSee($hq->name);
    }
}
