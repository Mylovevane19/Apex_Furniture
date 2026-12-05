<?php

namespace Tests\Feature;

use App\Enums\OrderStage;
use App\Enums\Role;
use App\Models\Order;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\Concerns\BuildsWorkshop;
use Tests\TestCase;

class OrderIntakeTest extends TestCase
{
    use BuildsWorkshop, RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Carbon::setTestNow('2026-12-03 09:00'); // a Thursday
    }

    private function payload(array $overrides = []): array
    {
        return array_merge([
            'client_id' => $this->client()->id,
            'product_line_id' => $this->productLine()->id,
            'title' => '4x Floating Lobby Credenzas',
            'specifications' => 'Four 72-inch floating credenzas, soft-close hardware.',
            'quantity' => 4,
            'estimated_hours' => 36,
            'contract_value' => 16800,
            'requested_delivery_date' => '2026-12-22',
            'workshop_bay_id' => $this->bay(16)->id,
            'start_date' => '2026-12-14',
            'end_date' => '2026-12-18',
            'materials' => [],
            'intent' => 'save',
        ], $overrides);
    }

    public function test_sales_manager_creates_order_with_reservation_and_schedule(): void
    {
        $sales = $this->staff(Role::SalesManager);
        $walnut = $this->material(210);

        $response = $this->actingAs($sales)->post('/orders', $this->payload([
            'materials' => [['material_id' => $walnut->id, 'quantity' => 140]],
        ]));

        $order = Order::firstOrFail();
        $response->assertRedirect(route('orders.show', $order));
        $this->assertSame('APX-2026-001', $order->reference);
        $this->assertSame(OrderStage::DesignPending, $order->stage);
        $this->assertSame($sales->id, $order->sales_manager_id);
        $this->assertSame(36, $order->schedule->hours);
        $this->assertEquals(140, $order->materials->first()->quantity);
        $this->assertEquals(70, $walnut->fresh()->available());
        $this->assertSame(1, $order->stageUpdates()->count());
    }

    public function test_order_is_refused_when_workshop_capacity_would_be_exceeded(): void
    {
        $sales = $this->staff(Role::SalesManager);
        $payload = $this->payload();
        $bay = \App\Models\WorkshopBay::find($payload['workshop_bay_id']);
        $this->scheduledOrder($bay, '2026-12-14', '2026-12-18', 60); // 60 of 80 hrs already booked

        $this->actingAs($sales)->post('/orders', $payload)
            ->assertOk()
            ->assertSee('not saved')
            ->assertSee('Over capacity');

        $this->assertSame(1, Order::count()); // only the pre-existing order
    }

    public function test_order_is_refused_when_materials_are_short(): void
    {
        $sales = $this->staff(Role::SalesManager);
        $brass = $this->material(12, 'HDW-BRP-240');

        $this->actingAs($sales)->post('/orders', $this->payload([
            'materials' => [['material_id' => $brass->id, 'quantity' => 16]],
        ]))->assertOk()->assertSee('4 bd ft short');

        $this->assertSame(0, Order::count());
    }

    public function test_material_reserved_by_another_active_order_is_not_free(): void
    {
        $sales = $this->staff(Role::SalesManager);
        $walnut = $this->material(100);
        $other = $this->scheduledOrder($this->bay(16, 'B'), '2027-01-04', '2027-01-08', 10);
        $other->materials()->create(['material_id' => $walnut->id, 'quantity' => 80]);

        $this->actingAs($sales)->post('/orders', $this->payload([
            'materials' => [['material_id' => $walnut->id, 'quantity' => 30]],
        ]))->assertOk()->assertSee('10 bd ft short');

        $this->assertSame(1, Order::count());
    }

    public function test_verify_intent_checks_without_saving(): void
    {
        $this->actingAs($this->staff(Role::SalesManager))
            ->post('/orders', $this->payload(['intent' => 'verify']))
            ->assertOk()
            ->assertSee('Workshop capacity check')
            ->assertSee('Slot available');

        $this->assertSame(0, Order::count());
    }

    public function test_production_window_must_end_before_requested_delivery(): void
    {
        $this->actingAs($this->staff(Role::SalesManager))
            ->post('/orders', $this->payload(['end_date' => '2026-12-28']))
            ->assertSessionHasErrors('end_date');
    }

    public function test_only_sales_and_admin_can_create_orders(): void
    {
        foreach ([Role::Designer, Role::Craftsman, Role::Accountant] as $role) {
            $this->actingAs($this->staff($role))->get('/orders/create')->assertForbidden();
        }
        $this->actingAs($this->clientUser($this->client()))->post('/orders', [])->assertForbidden();
    }
}
