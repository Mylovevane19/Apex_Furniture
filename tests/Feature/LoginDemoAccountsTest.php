<?php

namespace Tests\Feature;

use App\Enums\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class LoginDemoAccountsTest extends TestCase
{
    use RefreshDatabase;

    public function test_login_page_lists_active_demo_accounts_when_enabled(): void
    {
        config(['app.demo_logins' => true]);
        User::factory()->role(Role::Admin)->create(['email' => 'david@apexatelier.com']);
        User::factory()->role(Role::Craftsman)->create(['email' => 'gone@apexatelier.com', 'is_active' => false]);
        User::factory()->create(['email' => 'stranger@example.com']);

        $this->get('/login')->assertOk()
            ->assertSee('Test accounts')
            ->assertSee('david@apexatelier.com')
            ->assertDontSee('gone@apexatelier.com')
            ->assertDontSee('stranger@example.com');

        // The home page stays free of logins.
        $this->get('/')->assertOk()->assertDontSee('david@apexatelier.com');
    }

    public function test_demo_accounts_are_hidden_when_disabled(): void
    {
        config(['app.demo_logins' => false]);
        User::factory()->role(Role::Admin)->create(['email' => 'david@apexatelier.com']);

        $this->get('/login')->assertOk()->assertDontSee('Test accounts')->assertDontSee('david@apexatelier.com');
    }
}
