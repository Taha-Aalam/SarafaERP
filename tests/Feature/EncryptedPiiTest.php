<?php

namespace Tests\Feature;

use App\Models\Customer;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

/**
 * Part E.4: customer PAN/phone/email/DOB are ciphertext at rest, exact
 * phone lookup works via the sha256 blind index, duplicate phones are
 * rejected on the hash.
 */
class EncryptedPiiTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
    }

    private function manager(): User
    {
        return User::where('email', 'manager@sarafaerp.in')->firstOrFail();
    }

    public function test_customer_pii_is_ciphertext_at_rest_and_reads_back(): void
    {
        $this->actingAs($this->manager())->post(route('crm.store'), [
            'name' => 'Encrypted Pii Probe',
            'phone' => '9812345678',
            'email' => 'probe.enc@example.com',
            'pan_number' => 'ABCDE1234F',
            'dob' => '1990-05-20',
            'anniversary' => '2015-06-15',
            'group_tier' => 'standard',
        ])->assertRedirect();

        $raw = DB::table('customers')->where('phone_hash', Customer::phoneHashFor('9812345678'))->first();
        $this->assertNotNull($raw, 'blind index must be populated');
        $this->assertStringNotContainsString('9812345678', $raw->phone);
        $this->assertStringNotContainsString('ABCDE1234F', $raw->pan_number);
        $this->assertStringNotContainsString('probe.enc@example.com', $raw->email);
        $this->assertStringNotContainsString('1990-05-20', $raw->dob);

        $customer = Customer::findOrFail($raw->id);
        $this->assertSame('9812345678', $customer->phone);
        $this->assertSame('ABCDE1234F', $customer->pan_number);
        $this->assertSame('probe.enc@example.com', $customer->email);
        $this->assertSame('1990-05-20', $customer->dob->format('Y-m-d'));
        $this->assertSame('2015-06-15', $customer->anniversary->format('Y-m-d'));
    }

    public function test_crm_search_by_exact_phone_and_by_name_still_work(): void
    {
        Customer::create([
            'customer_code' => 'CUST-ENC-SEARCH',
            'name' => 'Searchable Person',
            'phone' => '+91 98123 45678',
            'group_tier' => 'gold',
        ]);

        $this->actingAs($this->manager())
            ->get(route('crm.index', ['search' => '9812345678']))
            ->assertOk()
            ->assertSee('Searchable Person');

        $this->actingAs($this->manager())
            ->get(route('crm.index', ['search' => 'Searchable']))
            ->assertOk()
            ->assertSee('Searchable Person');

        // Blind index is exact-match: a partial phone fragment no longer
        // matches by phone (name search is unaffected).
        $this->actingAs($this->manager())
            ->get(route('crm.index', ['search' => '981234']))
            ->assertOk()
            ->assertDontSee('Searchable Person');
    }

    public function test_duplicate_customer_phone_is_rejected_on_the_hash(): void
    {
        $this->actingAs($this->manager())->post(route('crm.store'), [
            'name' => 'First Probe',
            'phone' => '9812345678',
            'group_tier' => 'standard',
        ])->assertRedirect();

        $this->actingAs($this->manager())->post(route('crm.store'), [
            'name' => 'Second Probe',
            'phone' => '+91 98123 45678',
            'group_tier' => 'standard',
        ])->assertSessionHasErrors('phone');

        $this->assertDatabaseMissing('customers', ['name' => 'Second Probe']);
    }

    public function test_seeded_customers_were_encrypted_by_migration_shape(): void
    {
        $customer = Customer::where('name', 'Priya Singhania')->firstOrFail();
        $this->assertSame('9820112233', $customer->phone);
        $this->assertSame('ABCPS1234D', $customer->pan_number);
        $this->assertSame('1988-11-18', $customer->dob->format('Y-m-d'));
        $this->assertSame(Customer::phoneHashFor('9820112233'), $customer->phone_hash);
    }
}
