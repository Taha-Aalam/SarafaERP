<?php

namespace Tests\Feature;

use App\Models\Customer;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AccessibilityContractTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
    }

    public function test_form_controls_have_associated_labels(): void
    {
        $admin = User::where('email', 'admin@sarafaerp.in')->firstOrFail();
        $this->actingAs($admin);

        $this->get('/rates')
            ->assertOk()
            ->assertSee('for="rate_per_gram"', false)
            ->assertSee('id="rate_per_gram"', false);

        $this->get('/invoices')
            ->assertOk()
            ->assertSee('for="invoice_id"', false);

        $this->get('/customers')
            ->assertOk()
            ->assertSee('for="campaign-message"', false);

        $customer = Customer::firstOrFail();
        $this->get('/customers/'.$customer->id)
            ->assertOk()
            ->assertSee('for="points"', false);
    }

    public function test_shell_and_charts_expose_accessible_state(): void
    {
        $admin = User::where('email', 'admin@sarafaerp.in')->firstOrFail();
        $this->actingAs($admin);

        $this->get('/')
            ->assertOk()
            ->assertSee('aria-current="page"', false)
            ->assertSee('for="branch_id"', false)
            ->assertSee('role="img"', false);
    }

    public function test_page_titles_contain_no_em_dash(): void
    {
        $response = $this->get('/login');
        $response->assertOk();
        $this->assertStringNotContainsString("\u{2014}", $response->getContent());
        $this->assertStringNotContainsString("\u{2013}", $response->getContent());

        $admin = User::where('email', 'admin@sarafaerp.in')->firstOrFail();
        $this->actingAs($admin);
        $response = $this->get('/');
        $this->assertStringNotContainsString('SarafaERP '."\u{2014}", $response->getContent());
    }

    public function test_login_links_branded_favicon(): void
    {
        $this->get('/login')
            ->assertOk()
            ->assertSee('rel="icon"', false)
            ->assertSee('favicon.svg', false);
    }

    public function test_login_shows_new_brand_mark_and_tagline(): void
    {
        $this->get('/login')
            ->assertOk()
            ->assertSee('Every gram, accounted for.')
            ->assertSee('viewBox="0 0 100 100"', false)
            ->assertDontSee('M6 3h12l4 6-10 12', false);
    }

    public function test_shell_shows_new_brand_mark_and_tagline(): void
    {
        $admin = User::where('email', 'admin@sarafaerp.in')->firstOrFail();
        $this->actingAs($admin);

        $this->get('/')
            ->assertOk()
            ->assertSee('Every gram, accounted for.')
            ->assertSee('viewBox="0 0 100 100"', false)
            ->assertDontSee('m9 3 2 6 1 12 1-12 2-6', false);
    }

    public function test_settings_defaults_to_new_tagline(): void
    {
        $admin = User::where('email', 'admin@sarafaerp.in')->firstOrFail();
        $this->actingAs($admin);

        $this->get('/settings')
            ->assertOk()
            ->assertSee('Every gram, accounted for.');
    }

    public function test_labels_show_brand_mark(): void
    {
        $admin = User::where('email', 'admin@sarafaerp.in')->firstOrFail();
        $this->actingAs($admin);

        $this->get('/inventory/labels')
            ->assertOk()
            ->assertSee('viewBox="0 0 100 100"', false);
    }

    public function test_shell_has_skip_link_to_main_content(): void
    {
        $admin = User::where('email', 'admin@sarafaerp.in')->firstOrFail();
        $this->actingAs($admin);

        $this->get('/')
            ->assertOk()
            ->assertSee('Skip to main content')
            ->assertSee('id="main-content"', false)
            ->assertSee('min-h-[100dvh]', false);
    }

    public function test_unknown_route_renders_branded_404(): void
    {
        $this->get('/definitely-not-a-route')
            ->assertNotFound()
            ->assertSee('Page not found');
    }

    public function test_pos_checkout_button_guards_double_submit(): void
    {
        $admin = User::where('email', 'admin@sarafaerp.in')->firstOrFail();
        $this->actingAs($admin);

        $this->get('/pos')
            ->assertOk()
            ->assertSee('cart.length === 0 || submitting', false);
    }
}
