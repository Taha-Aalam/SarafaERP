<?php

namespace Tests\Feature;

use App\Models\ApprovalRequest;
use App\Models\Branch;
use App\Models\Customer;
use App\Models\Invoice;
use App\Models\ManufacturingOrder;
use App\Models\MetalRate;
use App\Models\OldGoldPurchase;
use App\Models\SalesReturn;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Encodes the owner-decided RBAC matrix (role_permissions source of
 * truth): GET surface per role plus the money probes — pending
 * lifecycle for cashier-created requests, segregation of duties on
 * approvals, and hard denials for admin-only actions.
 */
class RbacMatrixTest extends TestCase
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

    /**
     * @return array<string, array<string, int>>
     */
    private function pageMatrix(): array
    {
        // path => [admin, manager, cashier, salesperson, artisan] expected status
        return [
            '/rates' => [200, 200, 200, 200, 200],
            '/pos' => [200, 200, 200, 200, 403],
            '/invoices' => [200, 200, 200, 200, 403],
            '/old-gold' => [200, 200, 200, 200, 403],
            '/products' => [200, 200, 403, 200, 403],
            '/inventory' => [200, 200, 200, 200, 200],
            '/inventory/labels' => [200, 200, 200, 200, 200],
            '/stones-hallmark' => [200, 200, 403, 200, 200],
            '/customers' => [200, 200, 200, 200, 403],
            '/schemes' => [200, 200, 200, 200, 403],
            '/workshop' => [200, 200, 200, 200, 200],
            '/purchases' => [200, 200, 403, 403, 403],
            '/finance' => [200, 200, 200, 403, 403],
            '/staff' => [200, 200, 403, 403, 403],
            '/branches' => [200, 200, 403, 403, 403],
            '/security' => [200, 403, 403, 403, 403],
            '/reports' => [200, 200, 403, 403, 403],
            '/settings' => [200, 403, 403, 403, 403],
        ];
    }

    public function test_role_page_matrix_matches_decided_permissions(): void
    {
        $users = [
            $this->user('admin@sarafaerp.in'),
            $this->user('manager@sarafaerp.in'),
            $this->user('cashier@sarafaerp.in'),
            $this->user('ananya@sarafaerp.in'),
            $this->user('rahim@sarafaerp.in'),
        ];

        foreach ($this->pageMatrix() as $path => $expected) {
            foreach ($users as $i => $user) {
                $this->actingAs($user);
                $response = $this->get($path);
                $this->assertSame(
                    $expected[$i],
                    $response->status(),
                    "{$user->role} GET {$path} expected {$expected[$i]}, got {$response->status()}"
                );
            }
        }
    }

    public function test_home_dashboard_access_and_artisan_redirect(): void
    {
        $this->actingAs($this->user('admin@sarafaerp.in'))->get('/')->assertOk();
        $this->actingAs($this->user('manager@sarafaerp.in'))->get('/')->assertOk();
        $this->actingAs($this->user('cashier@sarafaerp.in'))->get('/')->assertOk();
        $this->actingAs($this->user('ananya@sarafaerp.in'))->get('/')->assertOk();

        $this->actingAs($this->user('rahim@sarafaerp.in'))
            ->get('/')
            ->assertRedirect(route('workshop.index'));
    }

    public function test_artisan_password_login_lands_on_workshop(): void
    {
        auth()->logout();

        $this->post('/login', [
            'email' => 'rahim@sarafaerp.in',
            'password' => 'password',
        ])->assertRedirect(route('workshop.index'));
    }

    public function test_has_role_and_permission_semantics(): void
    {
        $cashier = $this->user('cashier@sarafaerp.in');
        $manager = $this->user('manager@sarafaerp.in');
        $admin = $this->user('admin@sarafaerp.in');

        $this->assertTrue($cashier->hasRole('cashier'));
        $this->assertFalse($cashier->hasRole(['admin', 'manager']));
        $this->assertTrue($manager->hasRole(['admin', 'manager']));
        $this->assertTrue($cashier->hasPermission('pos.write'));
        $this->assertFalse($cashier->hasPermission('pos.approve'));
        $this->assertFalse($cashier->hasPermission('staff.write'));
        $this->assertTrue($admin->hasPermission('anything.at.all'));
    }

    public function test_accountant_role_defaults_to_deny_without_error(): void
    {
        $accountant = User::create([
            'branch_id' => Branch::firstOrFail()->id,
            'name' => 'Accountant Probe',
            'email' => 'accountant.probe@example.com',
            'password' => bcrypt('password'),
            'role' => 'accountant',
            'employee_code' => 'EMP-ACCT-1',
            'is_active' => true,
        ]);

        $this->actingAs($accountant);
        $this->get('/')->assertForbidden();
        $this->get('/rates')->assertForbidden();
        $this->get('/finance')->assertForbidden();
    }

    public function test_cashier_rate_lands_pending_and_manager_approves_it(): void
    {
        $cashier = $this->user('cashier@sarafaerp.in');
        $manager = $this->user('manager@sarafaerp.in');

        $this->actingAs($cashier);
        $this->post('/rates', [
            'branch_id' => 1,
            'metal_type' => 'Silver',
            'purity' => '999',
            'rate_per_gram' => 999.99,
            'notes' => 'RBAC-TEST cashier rate',
        ])->assertRedirect();

        $rate = MetalRate::where('notes', 'RBAC-TEST cashier rate')->latest('id')->firstOrFail();
        $this->assertSame('pending', $rate->status);
        $this->assertNull($rate->approved_by);
        $this->assertDatabaseHas('approval_requests', [
            'type' => 'rate_change',
            'subject_type' => MetalRate::class,
            'subject_id' => $rate->id,
            'requested_by' => $cashier->id,
            'status' => 'pending',
        ]);

        $this->actingAs($manager);
        $this->post(route('rates.approve', $rate))->assertRedirect();
        $this->assertSame('approved', $rate->refresh()->status);
        $this->assertSame($manager->id, (int) $rate->approved_by);
    }

    public function test_manager_cannot_approve_his_own_rate(): void
    {
        $manager = $this->user('manager@sarafaerp.in');

        $this->actingAs($manager);
        $this->post('/rates', [
            'branch_id' => 1,
            'metal_type' => 'Silver',
            'purity' => '999',
            'rate_per_gram' => 888.88,
            'notes' => 'RBAC-TEST manager rate',
        ])->assertRedirect();

        $rate = MetalRate::where('notes', 'RBAC-TEST manager rate')->latest('id')->firstOrFail();
        // Manager-created rates land pending too (no self-approval at creation).
        $this->assertSame('pending', $rate->status);

        $this->post(route('rates.approve', $rate))->assertForbidden();
        $this->assertSame('pending', $rate->refresh()->status);
    }

    public function test_cashier_sales_return_pending_then_manager_decides(): void
    {
        $cashier = $this->user('cashier@sarafaerp.in');
        $manager = $this->user('manager@sarafaerp.in');
        $invoice = Invoice::firstOrFail();
        $this->assertSame('paid', $invoice->status);

        $this->actingAs($cashier);
        $this->post('/sales-returns', [
            'invoice_id' => $invoice->id,
            'return_type' => 'refund',
            'return_weight' => 0,
            'return_value' => 1,
            'refund_amount' => 1,
            'condition' => 'RBAC-TEST',
            'reason' => 'RBAC-TEST return',
        ])->assertRedirect();

        $return = SalesReturn::where('reason', 'RBAC-TEST return')->latest('id')->firstOrFail();
        $this->assertSame('pending_approval', $return->status);
        $this->assertSame('paid', $invoice->refresh()->status);

        $approval = ApprovalRequest::where('subject_type', SalesReturn::class)
            ->where('subject_id', $return->id)->firstOrFail();
        $this->assertSame($cashier->id, (int) $approval->requested_by);

        $this->actingAs($manager);
        $this->post(route('admin.approvals.decide', $approval), ['status' => 'approved'])->assertRedirect();

        $this->assertSame('approved', $return->refresh()->status);
        $this->assertSame($manager->id, (int) $return->approved_by);
        $this->assertSame('returned', $invoice->refresh()->status);
    }

    public function test_manager_cannot_decide_his_own_return_request(): void
    {
        $manager = $this->user('manager@sarafaerp.in');
        $admin = $this->user('admin@sarafaerp.in');
        $invoice = Invoice::firstOrFail();

        $this->actingAs($manager);
        $this->post('/sales-returns', [
            'invoice_id' => $invoice->id,
            'return_type' => 'refund',
            'return_weight' => 0,
            'return_value' => 1,
            'refund_amount' => 1,
            'condition' => 'RBAC-TEST',
            'reason' => 'RBAC-TEST manager return',
        ])->assertRedirect();

        $managerReturn = SalesReturn::where('reason', 'RBAC-TEST manager return')->firstOrFail();
        $approval = ApprovalRequest::where('subject_type', SalesReturn::class)
            ->where('subject_id', $managerReturn->id)->firstOrFail();

        $this->post(route('admin.approvals.decide', $approval), ['status' => 'approved'])->assertForbidden();

        $this->actingAs($admin);
        $this->post(route('admin.approvals.decide', $approval), ['status' => 'approved'])->assertRedirect();
        $this->assertSame('approved', $approval->refresh()->status);
    }

    public function test_cashier_old_gold_lands_pending(): void
    {
        $cashier = $this->user('cashier@sarafaerp.in');

        $this->actingAs($cashier);
        $this->post('/old-gold', [
            'branch_id' => 1,
            'customer_id' => Customer::firstOrFail()->id,
            'item_description' => 'RBAC-TEST old gold',
            'gross_weight' => 10,
            'stone_weight' => 0,
            'tested_purity' => '22K',
            'purity_pct' => 91.6,
            'applied_rate' => 7850,
            'deduction_pct' => 2,
            'melting_loss_pct' => 1,
            'settlement_type' => 'exchange',
            'customer_declaration' => 'on',
        ])->assertRedirect();

        $record = OldGoldPurchase::where('item_description', 'RBAC-TEST old gold')->firstOrFail();
        $this->assertSame('pending_approval', $record->status);
        $this->assertNull($record->approved_by);
        $this->assertDatabaseHas('approval_requests', [
            'type' => 'old_gold',
            'subject_id' => $record->id,
            'requested_by' => $cashier->id,
        ]);
    }

    public function test_cashier_cannot_create_staff_change_settings_or_delete_invoice(): void
    {
        $cashier = $this->user('cashier@sarafaerp.in');
        $invoice = Invoice::firstOrFail();

        $this->actingAs($cashier);

        $this->post('/staff', [
            'name' => 'RBAC Probe Staff',
            'email' => 'rbac.probe.staff@example.com',
            'password' => 'probe12345',
            'branch_id' => 1,
            'role' => 'cashier',
        ])->assertForbidden();
        $this->assertDatabaseMissing('users', ['email' => 'rbac.probe.staff@example.com']);

        $this->post('/settings', [
            'business_name' => 'RBAC Probe Tampered',
        ])->assertForbidden();

        $this->delete(route('pos.invoices.destroy', $invoice))->assertForbidden();
        $this->assertDatabaseHas('invoices', ['id' => $invoice->id]);
    }

    public function test_artisan_advances_only_own_jobs(): void
    {
        $artisan = $this->user('rahim@sarafaerp.in');
        $own = ManufacturingOrder::where('artisan_id', $artisan->id)->firstOrFail();

        $otherArtisan = User::create([
            'branch_id' => 1,
            'name' => 'Other Artisan',
            'email' => 'other.artisan@example.com',
            'password' => bcrypt('password'),
            'role' => 'artisan',
            'employee_code' => 'EMP-ART-2',
        ]);
        $others = ManufacturingOrder::create([
            'job_no' => 'MFG-RBAC-TEST',
            'branch_id' => 1,
            'artisan_id' => $otherArtisan->id,
            'design_name' => 'RBAC-TEST other job',
            'metal_type' => 'Gold',
            'purity' => '22K',
            'issued_weight' => 1,
            'stage' => 'metal_issued',
            'status' => 'in_progress',
        ]);

        $this->actingAs($artisan);

        $this->post(route('workshop.mfg.stage', $own), ['stage' => 'casting'])->assertRedirect();
        $this->assertSame('casting', $own->refresh()->stage);

        $this->post(route('workshop.mfg.stage', $others), ['stage' => 'casting'])->assertForbidden();
        $this->assertSame('metal_issued', $others->refresh()->stage);

        // Artisans never create manufacturing orders.
        $this->post('/manufacturing', [
            'branch_id' => 1,
            'design_name' => 'RBAC-TEST artisan create',
            'metal_type' => 'Gold',
            'purity' => '22K',
            'issued_weight' => 1,
        ])->assertForbidden();
    }

    public function test_crm_sub_capabilities(): void
    {
        $cashier = $this->user('cashier@sarafaerp.in');
        $salesperson = $this->user('ananya@sarafaerp.in');
        $manager = $this->user('manager@sarafaerp.in');
        $customer = Customer::firstOrFail();

        // Cashier may register a customer at billing (create_customer only).
        $this->actingAs($cashier);
        $this->post('/customers', [
            'name' => 'RBAC-TEST Customer',
            'phone' => '9999990001',
            'group_tier' => 'standard',
        ])->assertRedirect();
        // Phone is ciphertext at rest: assert via the blind index + model.
        $this->assertSame('9999990001', Customer::where('phone_hash', Customer::phoneHashFor('9999990001'))->first()?->phone);

        // ...but cannot adjust loyalty; neither can the salesperson.
        $loyalty = ['type' => 'earn', 'points' => 10, 'description' => 'RBAC-TEST'];
        $this->post(route('crm.loyalty', $customer), $loyalty)->assertForbidden();

        $this->actingAs($salesperson);
        $this->post(route('crm.loyalty', $customer), $loyalty)->assertForbidden();
        $this->post(route('crm.campaigns.direct'), [
            'customer_id' => $customer->id,
            'occasion' => 'birthday',
            'channel' => 'whatsapp',
            'message' => 'RBAC-TEST greeting',
        ])->assertForbidden();

        $this->actingAs($manager);
        $this->post(route('crm.loyalty', $customer), $loyalty)->assertRedirect();
    }

    public function test_sidebar_links_differ_per_role(): void
    {
        $cashier = $this->user('cashier@sarafaerp.in');
        $admin = $this->user('admin@sarafaerp.in');

        $cashierHtml = $this->actingAs($cashier)->get('/pos')->assertOk()->getContent();
        $this->assertStringNotContainsString(route('admin.security'), $cashierHtml);

        $cashierDashHtml = $this->actingAs($cashier)->get('/')->assertOk()->getContent();
        $this->assertStringNotContainsString(route('admin.security'), $cashierDashHtml);
        $this->assertStringNotContainsString(route('settings.index'), $cashierHtml);
        $this->assertStringNotContainsString(route('admin.reports'), $cashierHtml);
        $this->assertStringNotContainsString(route('admin.staff'), $cashierHtml);
        $this->assertStringContainsString(route('pos.index'), $cashierHtml);

        $adminHtml = $this->actingAs($admin)->get('/')->assertOk()->getContent();
        $this->assertStringContainsString(route('admin.security'), $adminHtml);
        $this->assertStringContainsString(route('settings.index'), $adminHtml);
    }

    public function test_security_page_renders_enforced_matrix(): void
    {
        $this->actingAs($this->user('admin@sarafaerp.in'))
            ->get('/security')
            ->assertOk()
            ->assertSee('Enforced role permissions matrix')
            ->assertSee('rates.write')
            ->assertSee('pos.approve');
    }

    public function test_cashier_dashboard_scoped_to_own_branch(): void
    {
        $cashier = $this->user('cashier@sarafaerp.in');

        $this->actingAs($cashier)
            ->get('/')
            ->assertOk()
            ->assertViewHas('branchId', $cashier->branch_id);
    }

    public function test_admin_retains_full_access(): void
    {
        $admin = $this->user('admin@sarafaerp.in');

        $this->actingAs($admin);
        $this->get('/security')->assertOk();
        $this->get('/settings')->assertOk();
        $this->get('/staff')->assertOk();
        $this->get('/reports')->assertOk();
        $this->get('/finance')->assertOk();

        $invoice = Invoice::create([
            'invoice_no' => 'INV-RBAC-TEST',
            'branch_id' => 1,
            'invoice_type' => 'sale',
            'gst_type' => 'intra',
            'subtotal' => 100,
            'making_total' => 0,
            'stone_total' => 0,
            'discount_amount' => 0,
            'cgst_amount' => 0,
            'sgst_amount' => 0,
            'igst_amount' => 0,
            'round_off' => 0,
            'grand_total' => 100,
            'paid_amount' => 100,
            'balance_due' => 0,
            'status' => 'paid',
            'billed_at' => now(),
        ]);

        $this->delete(route('pos.invoices.destroy', $invoice))->assertRedirect();
        $this->assertSoftDeleted('invoices', ['id' => $invoice->id]);
    }

    public function test_approvals_queue_lists_pending_and_manager_decides_from_it(): void
    {
        $cashier = $this->user('cashier@sarafaerp.in');
        $manager = $this->user('manager@sarafaerp.in');

        $this->actingAs($cashier);
        $this->post('/rates', [
            'branch_id' => 1,
            'metal_type' => 'Silver',
            'purity' => '999',
            'rate_per_gram' => 777.77,
            'notes' => 'RBAC-TEST2 queue rate',
        ])->assertRedirect();

        $rate = MetalRate::where('notes', 'RBAC-TEST2 queue rate')->firstOrFail();
        $approval = ApprovalRequest::where('subject_type', MetalRate::class)
            ->where('subject_id', $rate->id)->firstOrFail();

        $this->actingAs($manager);
        $this->get('/approvals')
            ->assertOk()
            ->assertSee('Silver 999')
            ->assertSee('777.77')
            ->assertSee($cashier->name)
            ->assertSee('cashier');

        // Deciding through the existing endpoint takes effect on the subject.
        $this->post(route('admin.approvals.decide', $approval), ['status' => 'approved'])->assertRedirect();
        $this->assertSame('approved', $rate->refresh()->status);

        $this->get('/approvals')->assertDontSee('777.77');
    }

    public function test_manager_own_request_buttons_disabled_and_decide_still_forbidden(): void
    {
        $manager = $this->user('manager@sarafaerp.in');

        $this->actingAs($manager);
        $this->post('/rates', [
            'branch_id' => 1,
            'metal_type' => 'Silver',
            'purity' => '999',
            'rate_per_gram' => 666.66,
            'notes' => 'RBAC-TEST2 manager queue rate',
        ])->assertRedirect();

        $rate = MetalRate::where('notes', 'RBAC-TEST2 manager queue rate')->firstOrFail();
        $approval = ApprovalRequest::where('subject_type', MetalRate::class)
            ->where('subject_id', $rate->id)->firstOrFail();

        $this->get('/approvals')
            ->assertOk()
            ->assertSee('666.66')
            ->assertSee('your own request — another approver must decide')
            ->assertSee('disabled', false);

        $this->post(route('admin.approvals.decide', $approval), ['status' => 'approved'])->assertForbidden();
        $this->assertSame('pending', $rate->refresh()->status);
    }

    public function test_approvals_queue_denied_for_non_deciders_and_hidden_from_cashier_dashboard(): void
    {
        foreach (['cashier@sarafaerp.in', 'ananya@sarafaerp.in', 'rahim@sarafaerp.in'] as $email) {
            $this->actingAs($this->user($email));
            $this->get('/approvals')->assertForbidden();
        }

        $this->actingAs($this->user('cashier@sarafaerp.in'));
        $this->get('/')->assertOk()->assertDontSee(route('approvals.index'), false);

        $this->actingAs($this->user('manager@sarafaerp.in'));
        $this->get('/')->assertOk()->assertSee(route('approvals.index'), false);
        $this->get('/approvals')->assertOk();

        $this->actingAs($this->user('admin@sarafaerp.in'));
        $this->get('/approvals')->assertOk();
    }

    public function test_cashier_finance_excludes_chart_of_accounts_server_side(): void
    {
        $chartNames = ['Showroom Cash Counter', 'HDFC Current Account', 'Jewellery Sales Account', 'Bullion Purchase Account'];

        $cashier = $this->user('cashier@sarafaerp.in');
        $response = $this->actingAs($cashier)->get('/finance')->assertOk();

        // Server-side: the accounts collection is never loaded/passed.
        $response->assertViewHas('accounts', fn ($accounts) => $accounts->isEmpty());
        $response->assertViewHas('showAccountsChart', false);
        foreach ($chartNames as $name) {
            $response->assertDontSee($name);
        }

        foreach (['manager@sarafaerp.in', 'admin@sarafaerp.in'] as $email) {
            $response = $this->actingAs($this->user($email))->get('/finance')->assertOk();
            $response->assertViewHas('accounts', fn ($accounts) => $accounts->isNotEmpty());
            foreach ($chartNames as $name) {
                $response->assertSee($name);
            }
        }
    }
}
