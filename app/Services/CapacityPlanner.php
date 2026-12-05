<?php

namespace App\Services;

use App\Enums\OrderStage;
use App\Models\ProductionSchedule;
use App\Models\WorkshopBay;
use Carbon\CarbonInterface;
use Carbon\CarbonPeriod;
use Illuminate\Support\Carbon;

/**
 * Workshop capacity model.
 *
 * Each bay offers `daily_capacity_hours` on every working day (Mon–Fri).
 * A production schedule spreads its hours evenly across the working days of its
 * window, so the load a schedule puts on any date range is prorated by overlap.
 * An allocation is refused when it would push the bay above 100% for its window.
 */
class CapacityPlanner
{
    public const WARNING_THRESHOLD = 0.9;

    public static function workingDays(CarbonInterface $start, CarbonInterface $end): int
    {
        if ($end->lt($start)) {
            return 0;
        }

        $days = 0;
        foreach (CarbonPeriod::create($start->copy()->startOfDay(), $end->copy()->startOfDay()) as $day) {
            if (! $day->isWeekend()) {
                $days++;
            }
        }

        return $days;
    }

    public function capacity(WorkshopBay $bay, CarbonInterface $start, CarbonInterface $end): float
    {
        return $bay->daily_capacity_hours * self::workingDays($start, $end);
    }

    /** Hours already booked on the bay inside [start, end], prorated by working-day overlap. */
    public function booked(WorkshopBay $bay, CarbonInterface $start, CarbonInterface $end, ?int $exceptOrderId = null): float
    {
        $schedules = ProductionSchedule::query()
            ->where('workshop_bay_id', $bay->id)
            ->whereDate('start_date', '<=', $end)
            ->whereDate('end_date', '>=', $start)
            ->when($exceptOrderId, fn ($q) => $q->where('order_id', '!=', $exceptOrderId))
            ->whereHas('order', fn ($q) => $q->whereIn('stage', array_map(
                fn (OrderStage $s) => $s->value,
                array_filter(OrderStage::cases(), fn (OrderStage $s) => $s->occupiesWorkshop()),
            )))
            ->get();

        $total = 0.0;
        foreach ($schedules as $schedule) {
            $span = self::workingDays($schedule->start_date, $schedule->end_date);
            if ($span === 0) {
                continue;
            }
            $overlapStart = $schedule->start_date->max($start);
            $overlapEnd = $schedule->end_date->min($end);
            $total += $schedule->hours * self::workingDays($overlapStart, $overlapEnd) / $span;
        }

        return round($total, 1);
    }

    /**
     * Evaluate adding `$hours` to a bay over a window.
     *
     * @return array{bay: WorkshopBay, start: Carbon, end: Carbon, working_days: int, capacity: float,
     *               booked: float, requested: float, after: float, open: float, utilization_before: float,
     *               utilization_after: float, fits: bool, status: string}
     */
    public function evaluate(WorkshopBay $bay, CarbonInterface $start, CarbonInterface $end, float $hours, ?int $exceptOrderId = null): array
    {
        $capacity = $this->capacity($bay, $start, $end);
        $booked = $this->booked($bay, $start, $end, $exceptOrderId);
        $after = $booked + $hours;
        $before = $capacity > 0 ? $booked / $capacity : 1.0;
        $afterRatio = $capacity > 0 ? $after / $capacity : INF;
        $fits = $capacity > 0 && $after <= $capacity + 0.0001;

        return [
            'bay' => $bay,
            'start' => Carbon::parse($start),
            'end' => Carbon::parse($end),
            'working_days' => self::workingDays($start, $end),
            'capacity' => $capacity,
            'booked' => $booked,
            'requested' => $hours,
            'after' => $after,
            'open' => max(0, $capacity - $booked),
            'utilization_before' => $before,
            'utilization_after' => $afterRatio,
            'fits' => $fits,
            'status' => ! $fits ? 'over' : ($afterRatio > self::WARNING_THRESHOLD ? 'tight' : 'available'),
        ];
    }

    /** Monday of the working week containing $anchor (or the next one, on weekends). */
    public static function workWeekStart(?CarbonInterface $anchor = null): Carbon
    {
        $anchor = Carbon::parse($anchor ?? now());

        return $anchor->isWeekend()
            ? $anchor->copy()->next(Carbon::MONDAY)->startOfDay()
            : $anchor->copy()->startOfWeek(Carbon::MONDAY)->startOfDay();
    }

    /** Working-week load of every bay, for dashboards. */
    public function weeklyLoad(?CarbonInterface $anchor = null): array
    {
        $start = self::workWeekStart($anchor);
        $end = $start->copy()->addDays(4);

        return WorkshopBay::with('leadCraftsman')->orderBy('code')->get()->map(function (WorkshopBay $bay) use ($start, $end) {
            $capacity = $this->capacity($bay, $start, $end);
            $booked = $this->booked($bay, $start, $end);

            return [
                'bay' => $bay,
                'capacity' => $capacity,
                'booked' => $booked,
                'ratio' => $capacity > 0 ? min($booked / $capacity, 1.5) : 0,
            ];
        })->all();
    }
}
