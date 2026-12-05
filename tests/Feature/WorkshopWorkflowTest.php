<?php

namespace Tests\Feature;

use App\Enums\OrderStage;
use App\Enums\Role;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\Concerns\BuildsWorkshop;
use Tests\TestCase;

class WorkshopWorkflowTest extends TestCase
{
    use BuildsWorkshop, RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('local');
    }

    public function test_designer_must_upload_a_blueprint_before_approving(): void
    {
        $designer = $this->staff(Role::Designer);
        $order = $this->scheduledOrder($this->bay(), '2026-12-07', '2026-12-11', 40, ['designer_id' => $designer->id]);

        $this->actingAs($designer)->post("/orders/{$order->id}/stage", ['stage' => 'design_approved'])
            ->assertSessionHasErrors('stage');
        $this->assertSame(OrderStage::DesignPending, $order->fresh()->stage);

        $this->actingAs($designer)->post("/orders/{$order->id}/revisions", [
            'summary' => 'Initial shop drawing',
            'dimensions' => '3650 × 1400 × 760 mm',
            'blueprint' => UploadedFile::fake()->create('table.pdf', 120, 'application/pdf'),
        ])->assertRedirect();

        $revision = $order->revisions()->first();
        $this->assertSame(1, $revision->revision);
        Storage::disk('local')->assertExists($revision->file_path);

        $this->actingAs($designer)->post("/orders/{$order->id}/stage", ['stage' => 'design_approved'])
            ->assertSessionHasNoErrors();
        $this->assertSame(OrderStage::DesignApproved, $order->fresh()->stage);
        $this->assertNotNull($revision->fresh()->approved_at);
    }

    public function test_starting_production_consumes_reserved_materials(): void
    {
        $craftsman = $this->staff(Role::Craftsman);
        $walnut = $this->material(200);
        $order = $this->scheduledOrder($this->bay(), '2026-12-07', '2026-12-11', 40, [
            'craftsman_id' => $craftsman->id, 'stage' => OrderStage::DesignApproved,
        ]);
        $order->materials()->create(['material_id' => $walnut->id, 'quantity' => 140]);
        $order->revisions()->create(['revision' => 1, 'summary' => 'Rev 1']);

        $this->assertEquals(60, $walnut->fresh()->available());

        $this->actingAs($craftsman)->post("/orders/{$order->id}/stage", ['stage' => 'in_production'])->assertSessionHasNoErrors();

        $walnut->refresh();
        $this->assertEquals(60, $walnut->on_hand);
        $this->assertEquals(0, $walnut->reserved());
        $this->assertNotNull($order->materials()->first()->consumed_at);
    }

    public function test_craftsman_moves_through_quality_check_and_can_send_back(): void
    {
        $craftsman = $this->staff(Role::Craftsman);
        $order = $this->scheduledOrder($this->bay(), '2026-12-07', '2026-12-11', 40, [
            'craftsman_id' => $craftsman->id, 'stage' => OrderStage::InProduction,
        ]);
        $order->revisions()->create(['revision' => 1, 'summary' => 'Rev 1']);

        $this->actingAs($craftsman)->post("/orders/{$order->id}/stage", ['stage' => 'quality_check']);
        $this->assertSame(OrderStage::QualityCheck, $order->fresh()->stage);

        $this->actingAs($craftsman)->post("/orders/{$order->id}/stage", ['stage' => 'in_production', 'note' => 'Finish blemish on leg 3']);
        $this->assertSame(OrderStage::InProduction, $order->fresh()->stage);
        $this->assertSame('Finish blemish on leg 3', $order->stageUpdates()->first()->note);

        // Craftsmen cannot mark an order delivered or skip ahead.
        $this->actingAs($craftsman)->post("/orders/{$order->id}/stage", ['stage' => 'delivered'])->assertSessionHasErrors('stage');
    }

    public function test_staff_cannot_touch_orders_not_assigned_to_them(): void
    {
        $craftsman = $this->staff(Role::Craftsman);
        $order = $this->scheduledOrder($this->bay(), '2026-12-07', '2026-12-11', 40, ['stage' => OrderStage::DesignApproved]);

        $this->actingAs($craftsman)->post("/orders/{$order->id}/stage", ['stage' => 'in_production'])->assertForbidden();
        $this->actingAs($craftsman)->get('/workshop?order='.$order->reference)->assertForbidden();
        $this->actingAs($this->staff(Role::Designer))->post("/orders/{$order->id}/revisions", [
            'summary' => 'x', 'blueprint' => UploadedFile::fake()->create('a.pdf', 10, 'application/pdf'),
        ])->assertForbidden();
    }

    public function test_sales_manager_marks_ready_orders_delivered(): void
    {
        $sales = $this->staff(Role::SalesManager);
        $order = $this->scheduledOrder($this->bay(), '2026-12-07', '2026-12-11', 40, ['stage' => OrderStage::ReadyForDelivery]);
        $order->revisions()->create(['revision' => 1, 'summary' => 'Rev 1']);

        $this->actingAs($sales)->post("/orders/{$order->id}/stage", ['stage' => 'delivered'])->assertSessionHasNoErrors();
        $this->assertSame(OrderStage::Delivered, $order->fresh()->stage);
        $this->assertNotNull($order->fresh()->delivered_at);
    }
}
