<?php

namespace Tests\Concerns;

use App\Enums\OrderStage;
use App\Enums\Role;
use App\Models\Client;
use App\Models\Material;
use App\Models\Order;
use App\Models\ProductLine;
use App\Models\User;
use App\Models\WorkshopBay;
use Illuminate\Support\Carbon;

/** Small, explicit fixtures for feature tests. */
trait BuildsWorkshop
{
    protected function staff(Role $role): User
    {
        return User::factory()->role($role)->create();
    }

    protected function clientUser(Client $client): User
    {
        return User::factory()->create(['role' => Role::Client, 'client_id' => $client->id]);
    }

    protected function client(string $org = 'Meridian Legal Group'): Client
    {
        return Client::create(['organization' => $org, 'contact_name' => 'Elena Rostova', 'email' => fake()->unique()->safeEmail()]);
    }

    protected function productLine(): ProductLine
    {
        return ProductLine::create(['name' => 'Boardroom Tables '.fake()->unique()->numberBetween(1, 9999), 'icon' => 'fa-table']);
    }

    protected function bay(int $dailyHours = 16, string $code = 'A'): WorkshopBay
    {
        return WorkshopBay::create(['code' => $code, 'name' => 'CNC & Milling', 'daily_capacity_hours' => $dailyHours]);
    }

    protected function material(float $onHand = 100, string $sku = 'MAT-WNT-084'): Material
    {
        return Material::create([
            'sku' => $sku, 'name' => 'American Black Walnut 8/4', 'category' => 'Hardwood',
            'unit' => 'bd ft', 'on_hand' => $onHand, 'reorder_level' => 10, 'unit_cost' => 18,
        ]);
    }

    /** An order with a schedule on $bay from $start to $end. */
    protected function scheduledOrder(WorkshopBay $bay, string $start, string $end, int $hours, array $attributes = []): Order
    {
        $order = Order::create([
            'client_id' => $attributes['client_id'] ?? $this->client('Client '.fake()->unique()->numberBetween(1, 9999))->id,
            'product_line_id' => $attributes['product_line_id'] ?? $this->productLine()->id,
            'title' => 'Walnut boardroom table',
            'specifications' => 'Spec',
            'quantity' => 1,
            'estimated_hours' => $hours,
            'contract_value' => $attributes['contract_value'] ?? 10000,
            'requested_delivery_date' => Carbon::parse($end)->addWeek(),
            'stage' => $attributes['stage'] ?? OrderStage::DesignPending,
            'designer_id' => $attributes['designer_id'] ?? null,
            'craftsman_id' => $attributes['craftsman_id'] ?? null,
        ]);
        $order->schedule()->create(['workshop_bay_id' => $bay->id, 'start_date' => $start, 'end_date' => $end, 'hours' => $hours]);

        return $order;
    }
}
