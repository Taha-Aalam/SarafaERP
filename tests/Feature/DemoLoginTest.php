<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DemoLoginTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
    }

    public function test_demo_login_panel_and_route_are_hidden_when_flag_is_off(): void
    {
        config(['app.demo_login_enabled' => false]);

        $admin = User::where('email', 'admin@sarafaerp.in')->firstOrFail();

        $this->get('/login')
            ->assertOk()
            ->assertDontSee('Explore the demo - one-click login')
            ->assertDontSee('Rajesh Zaveri');

        $this->post(route('demo.login', $admin))->assertNotFound();
        $this->assertGuest();
    }

    public function test_login_page_lists_all_demo_accounts_when_flag_is_on(): void
    {
        config(['app.demo_login_enabled' => true]);

        $this->get('/login')
            ->assertOk()
            ->assertSee('Explore the demo - one-click login')
            ->assertSee('No password needed')
            ->assertSee('Rajesh Zaveri')
            ->assertSee('Meera Deshmukh')
            ->assertSee('Vikram Kapoor')
            ->assertSee('Suresh Kulkarni')
            ->assertSee('Ananya Sharma')
            ->assertSee('Karigar Rahim Bhai')
            ->assertSee('Admin')
            ->assertSee('Artisan')
            ->assertSee('MUM-ZB');
    }

    public function test_demo_login_signs_in_demo_users_without_a_password(): void
    {
        config(['app.demo_login_enabled' => true]);

        // Artisans land on the workshop after (demo) login; others on the dashboard.
        $expectations = [
            'admin@sarafaerp.in' => 'dashboard',
            'rahim@sarafaerp.in' => 'workshop.index',
            'ananya@sarafaerp.in' => 'dashboard',
        ];

        foreach ($expectations as $email => $routeName) {
            $user = User::where('email', $email)->firstOrFail();

            $this->post(route('demo.login', $user))
                ->assertRedirect(route($routeName));

            $this->assertAuthenticatedAs($user);

            $this->post(route('logout'))->assertRedirect(route('login'));
            $this->assertGuest();
        }
    }

    public function test_demo_login_rejects_non_demo_domain_users(): void
    {
        config(['app.demo_login_enabled' => true]);

        $outsider = User::factory()->create([
            'name' => 'Outside User',
            'email' => 'outsider@example.com',
        ]);

        $this->post(route('demo.login', $outsider))->assertForbidden();
        $this->assertGuest();
    }
}
