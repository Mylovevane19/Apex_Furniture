<?php

namespace Tests\Feature;

use App\Enums\OrderStage;
use App\Enums\Role;
use App\Models\Client;
use App\Models\Invoice;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\BuildsWorkshop;
use Tests\TestCase;

class ClientPortalTest extends TestCase
{
    use BuildsWorkshop, RefreshDatabase;

    public function test_client_registers_an_organisation_and_lands_in_the_portal(): void
    {
        $this->post('/register', [
            'first_name' => 'Elena', 'last_name' => 'Rostova', 'organization' => 'Meridian Legal Group',
            'email' => 'elena@meridianlegal.com', 'account_type' => 'procurement',
            'password' => 'a-long-password', 'terms' => '1',
        ])->assertRedirect('/portal');

        $user = User::where('email', 'elena@meridianlegal.com')->firstOrFail();
        $this->assertSame(Role::Client, $user->role);
        $this->assertSame('Meridian Legal Group', $user->client->organization);
        $this->assertAuthenticatedAs($user);
    }

    public function test_registration_cannot_attach_to_an_existing_client_record(): void
    {
        $existing = Client::create(['organization' => 'Sterling Financial', 'contact_name' => 'Priya Nair', 'email' => 'priya@sterling.com']);

        $this->post('/register', [
            'first_name' => 'Mallory', 'last_name' => 'X', 'organization' => 'Sterling Financial',
            'email' => $existing->email, 'account_type' => 'procurement',
            'password' => 'a-long-password', 'terms' => '1',
        ])->assertSessionHasErrors('email');

        $this->assertGuest();
        $this->assertSame(0, $existing->users()->count());
    }

    public function test_client_sees_only_their_own_orders_invoices_and_specs(): void
    {
        $bay = $this->bay();
        $mine = $this->client('Meridian Legal Group');
        $theirs = $this->client('Horizon Health Systems');
        $myOrder = $this->scheduledOrder($bay, '2026-12-07', '2026-12-11', 10, ['client_id' => $mine->id, 'stage' => OrderStage::InProduction]);
        $otherOrder = $this->scheduledOrder($bay, '2026-12-07', '2026-12-11', 10, ['client_id' => $theirs->id]);
        $myInvoice = Invoice::create(['order_id' => $myOrder->id, 'type' => 'deposit', 'amount' => 100, 'issued_on' => now(), 'due_on' => now()->addWeek()]);
        $otherInvoice = Invoice::create(['order_id' => $otherOrder->id, 'type' => 'deposit', 'amount' => 100, 'issued_on' => now(), 'due_on' => now()->addWeek()]);

        $user = $this->clientUser($mine);

        $this->actingAs($user)->get('/portal')->assertOk()->assertSee($myOrder->reference)->assertDontSee($otherOrder->reference);
        $this->actingAs($user)->get("/portal/orders/{$myOrder->id}")->assertOk();
        $this->actingAs($user)->get("/portal/orders/{$otherOrder->id}")->assertForbidden();
        $this->actingAs($user)->get("/orders/{$myOrder->id}/spec-sheet")->assertOk()->assertHeader('content-type', 'application/pdf');
        $this->actingAs($user)->get("/orders/{$otherOrder->id}/spec-sheet")->assertForbidden();
        $this->actingAs($user)->get("/invoices/{$myInvoice->id}/pdf")->assertOk();
        $this->actingAs($user)->get("/invoices/{$otherInvoice->id}/pdf")->assertForbidden();
        $this->actingAs($user)->get('/orders')->assertForbidden();
        $this->actingAs($user)->get('/dashboard')->assertRedirect('/portal');
    }

    public function test_inactive_staff_cannot_sign_in(): void
    {
        $user = User::factory()->role(Role::Craftsman)->create(['is_active' => false]);

        $this->post('/login', ['email' => $user->email, 'password' => 'password'])->assertSessionHasErrors('email');
        $this->assertGuest();
    }
}
