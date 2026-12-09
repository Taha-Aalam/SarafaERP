<?php

namespace Tests\Feature;

use App\Models\Branch;
use App\Models\Customer;
use App\Models\FinancialAccount;
use App\Models\Invoice;
use App\Models\User;
use App\Models\Voucher;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Part D: money-record deletes are soft. Rows survive with deleted_at,
 * lists/totals exclude them by default, and voucher balance effects
 * reverse on delete and re-apply on (tinker-level) restore.
 */
class SoftDeleteTest extends TestCase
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

    public function test_deleted_invoice_disappears_from_lists_and_totals_but_row_survives(): void
    {
        $invoice = Invoice::firstOrFail();
        $totalBefore = (float) Invoice::sum('grand_total');

        $this->actingAs($this->user('admin@sarafaerp.in'))
            ->delete(route('pos.invoices.destroy', $invoice))
            ->assertRedirect();

        $this->assertSoftDeleted('invoices', ['id' => $invoice->id]);
        $this->assertEquals($totalBefore - (float) $invoice->grand_total, (float) Invoice::sum('grand_total'));

        // Visit once to consume the "deleted" flash message (which names
        // the invoice), then assert the list itself no longer shows it.
        $this->actingAs($this->user('admin@sarafaerp.in'))->get(route('pos.invoices'))->assertOk();
        $this->actingAs($this->user('admin@sarafaerp.in'))
            ->get(route('pos.invoices'))
            ->assertOk()
            ->assertDontSee($invoice->invoice_no);
    }

    public function test_deleted_customer_is_soft_deleted(): void
    {
        $customer = Customer::create([
            'customer_code' => 'CUST-SOFT-TEST',
            'name' => 'Soft Delete Probe',
            'phone' => '9998887776',
            'group_tier' => 'standard',
        ]);

        $this->actingAs($this->user('admin@sarafaerp.in'))
            ->delete(route('crm.customers.destroy', $customer))
            ->assertRedirect();

        $this->assertSoftDeleted('customers', ['id' => $customer->id]);
        $this->assertNull(Customer::find($customer->id));
        $this->assertNotNull(Customer::withTrashed()->find($customer->id));
    }

    public function test_voucher_delete_reverses_and_tinker_restore_reapplies_balance(): void
    {
        $account = FinancialAccount::where('code', '1002')->firstOrFail();
        $balanceBefore = (float) $account->balance;

        $this->actingAs($this->user('admin@sarafaerp.in'));

        $this->post(route('finance.vouchers.store'), [
            'branch_id' => Branch::firstOrFail()->id,
            'type' => 'receipt',
            'account_id' => $account->id,
            'amount' => 2500,
            'voucher_date' => now()->toDateString(),
            'narration' => 'SOFTDELETE-TEST receipt',
        ])->assertRedirect();

        $this->assertEquals($balanceBefore + 2500, (float) $account->fresh()->balance);

        $voucher = Voucher::where('narration', 'SOFTDELETE-TEST receipt')->firstOrFail();
        $this->delete(route('finance.vouchers.destroy', $voucher))->assertRedirect();

        $this->assertSoftDeleted('vouchers', ['id' => $voucher->id]);
        $this->assertEquals($balanceBefore, (float) $account->fresh()->balance);

        // Restore is tinker-level (no UI): the model's restored event
        // re-applies the balance effect.
        Voucher::onlyTrashed()->findOrFail($voucher->id)->restore();
        $this->assertEquals($balanceBefore + 2500, (float) $account->fresh()->balance);
        $this->assertNotNull(Voucher::find($voucher->id));
    }
}
