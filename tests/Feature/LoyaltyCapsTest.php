<?php

namespace Tests\Feature;

use App\Models\Customer;
use App\Models\RolePermission;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Testing\TestResponse;
use Tests\TestCase;

/**
 * S3(b) #6: manual loyalty adjustments are capped per transaction and per
 * calendar day for cashier/salesperson actors (config/sarafa.php);
 * manager/admin exempt. Billing formula earning is unchanged.
 */
class LoyaltyCapsTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();

        // Grant the manual-adjustment capability to cashier/salesperson for
        // these tests (seeded matrix gives it to manager/admin only) —
        // must happen before the first permission check caches the map.
        foreach (['cashier', 'salesperson'] as $role) {
            $row = RolePermission::where('role', $role)->firstOrFail();
            $perms = $row->permissions;
            $perms[] = 'crm.loyalty';
            $row->update(['permissions' => array_values(array_unique($perms))]);
        }
    }

    private function user(string $email): User
    {
        return User::where('email', $email)->firstOrFail();
    }

    private function adjust(User $actor, Customer $customer, int $points): TestResponse
    {
        return $this->actingAs($actor)->post(route('crm.loyalty', $customer), [
            'type' => 'earn',
            'points' => $points,
            'description' => 'S3b loyalty cap test',
        ]);
    }

    public function test_cashier_single_adjustment_above_per_transaction_cap_is_rejected(): void
    {
        $customer = Customer::firstOrFail();
        $pointsBefore = (int) $customer->loyalty_points;

        $this->adjust($this->user('cashier@sarafaerp.in'), $customer, 1001)
            ->assertSessionHasErrors('points');

        $this->assertSame($pointsBefore, (int) $customer->fresh()->loyalty_points);
    }

    public function test_salesperson_single_adjustment_above_cap_is_rejected(): void
    {
        $customer = Customer::firstOrFail();

        $this->adjust($this->user('ananya@sarafaerp.in'), $customer, 1001)
            ->assertSessionHasErrors('points');
    }

    public function test_cashier_daily_cumulative_cap_is_enforced(): void
    {
        $customer = Customer::firstOrFail();
        $cashier = $this->user('cashier@sarafaerp.in');

        for ($i = 0; $i < 5; $i++) {
            $this->adjust($cashier, $customer, 1000)->assertRedirect()->assertSessionHasNoErrors();
        }

        // 5,000 already adjusted today: one more point breaks the cap.
        $this->adjust($cashier, $customer, 1)->assertSessionHasErrors('points');
    }

    public function test_manager_is_exempt_from_both_caps(): void
    {
        $customer = Customer::firstOrFail();
        $pointsBefore = (int) $customer->loyalty_points;

        $this->adjust($this->user('manager@sarafaerp.in'), $customer, 5001)
            ->assertRedirect()
            ->assertSessionHasNoErrors();

        $this->assertSame($pointsBefore + 5001, (int) $customer->fresh()->loyalty_points);
    }
}
