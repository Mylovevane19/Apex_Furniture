<?php

namespace Tests\Feature;

use App\Enums\OrderStage;
use App\Services\CapacityPlanner;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\Concerns\BuildsWorkshop;
use Tests\TestCase;

class CapacityPlannerTest extends TestCase
{
    use BuildsWorkshop, RefreshDatabase;

    public function test_working_days_skip_weekends(): void
    {
        // Mon Dec 7 – Sun Dec 13, 2026: five working days.
        $this->assertSame(5, CapacityPlanner::workingDays(Carbon::parse('2026-12-07'), Carbon::parse('2026-12-13')));
        $this->assertSame(0, CapacityPlanner::workingDays(Carbon::parse('2026-12-12'), Carbon::parse('2026-12-13')));
        $this->assertSame(0, CapacityPlanner::workingDays(Carbon::parse('2026-12-10'), Carbon::parse('2026-12-07')));
    }

    public function test_booked_hours_are_prorated_by_overlap(): void
    {
        $bay = $this->bay(16);
        // 100 hrs over 10 working days (Dec 7–18) = 10 hrs per day.
        $this->scheduledOrder($bay, '2026-12-07', '2026-12-18', 100);

        $planner = new CapacityPlanner;
        $this->assertEquals(50.0, $planner->booked($bay, Carbon::parse('2026-12-07'), Carbon::parse('2026-12-11')));
        $this->assertEquals(20.0, $planner->booked($bay, Carbon::parse('2026-12-17'), Carbon::parse('2026-12-20')));
        $this->assertEquals(0.0, $planner->booked($bay, Carbon::parse('2026-12-21'), Carbon::parse('2026-12-25')));
    }

    public function test_delivered_and_ready_orders_free_their_capacity(): void
    {
        $bay = $this->bay(16);
        $this->scheduledOrder($bay, '2026-12-07', '2026-12-11', 80, ['stage' => OrderStage::ReadyForDelivery]);
        $this->scheduledOrder($bay, '2026-12-07', '2026-12-11', 80, ['stage' => OrderStage::Delivered]);

        $this->assertEquals(0.0, (new CapacityPlanner)->booked($bay, Carbon::parse('2026-12-07'), Carbon::parse('2026-12-11')));
    }

    public function test_evaluate_refuses_allocations_above_capacity(): void
    {
        $bay = $this->bay(16); // 80 hrs per working week
        $this->scheduledOrder($bay, '2026-12-07', '2026-12-11', 60);
        $planner = new CapacityPlanner;
        $start = Carbon::parse('2026-12-07');
        $end = Carbon::parse('2026-12-11');

        $fits = $planner->evaluate($bay, $start, $end, 20);
        $this->assertTrue($fits['fits']);
        $this->assertSame('tight', $fits['status']); // exactly 100% is allowed but flagged

        $over = $planner->evaluate($bay, $start, $end, 21);
        $this->assertFalse($over['fits']);
        $this->assertSame('over', $over['status']);
    }

    public function test_an_order_is_not_counted_against_itself_when_rescheduling(): void
    {
        $bay = $this->bay(16);
        $order = $this->scheduledOrder($bay, '2026-12-07', '2026-12-11', 80);

        $check = (new CapacityPlanner)->evaluate($bay, Carbon::parse('2026-12-07'), Carbon::parse('2026-12-11'), 80, $order->id);
        $this->assertTrue($check['fits']);
    }
}
