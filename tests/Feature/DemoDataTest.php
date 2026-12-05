<?php

namespace Tests\Feature;

use App\Models\Order;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

/** Seeds the full demo dataset and renders every main screen for every role. */
class DemoDataTest extends TestCase
{
    use RefreshDatabase;

    public function test_every_role_can_open_its_screens_on_the_demo_data(): void
    {
        Storage::fake('local');
        $this->seed();

        $order = Order::where('reference', 'APX-2026-412')->firstOrFail();
        $screens = [
            'david@apexatelier.com' => ['/dashboard', '/orders', '/orders/create', "/orders/{$order->id}", '/schedule', '/workshop', '/inventory', '/invoices', '/invoices/create', '/directory'],
            'rafael@apexatelier.com' => ['/dashboard', '/orders', "/orders/{$order->id}/edit", '/schedule', '/inventory'],
            'clara@apexatelier.com' => ['/workshop', '/workshop?order=APX-2026-412', '/schedule'],
            'samuel@apexatelier.com' => ['/workshop', '/workshop?order=APX-2026-412'],
            'hannah@apexatelier.com' => ['/dashboard', '/invoices', '/orders'],
            'elena@meridianlegal.com' => ['/portal', "/portal/orders/{$order->id}"],
        ];

        foreach ($screens as $email => $paths) {
            $user = User::where('email', $email)->firstOrFail();
            foreach ($paths as $path) {
                $this->actingAs($user)->get($path)->assertOk();
            }
        }

        $this->get('/')->assertOk()->assertSee('Bespoke commercial furniture');
    }
}
