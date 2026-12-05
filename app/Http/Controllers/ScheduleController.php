<?php

namespace App\Http\Controllers;

use App\Enums\OrderStage;
use App\Enums\Role;
use App\Models\Order;
use App\Models\ProductionSchedule;
use App\Models\User;
use App\Models\WorkshopBay;
use App\Services\CapacityPlanner;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class ScheduleController extends Controller
{
    public function __construct(private readonly CapacityPlanner $planner) {}

    /** Bay × week utilisation grid plus the list of allocations. */
    public function index(Request $request): View
    {
        $from = CapacityPlanner::workWeekStart();
        $weeks = collect(range(0, 5))->map(fn ($i) => $from->copy()->addWeeks($i));
        $bays = WorkshopBay::with('leadCraftsman')->orderBy('code')->get();

        $grid = $bays->map(fn (WorkshopBay $bay) => [
            'bay' => $bay,
            'weeks' => $weeks->map(function (Carbon $week) use ($bay) {
                $end = $week->copy()->addDays(4);
                $capacity = $this->planner->capacity($bay, $week, $end);
                $booked = $this->planner->booked($bay, $week, $end);

                return ['booked' => $booked, 'capacity' => $capacity, 'ratio' => $capacity ? $booked / $capacity : 0];
            }),
        ]);

        $user = $request->user();
        $schedules = ProductionSchedule::query()
            ->with(['order.client', 'order.craftsman', 'bay'])
            ->whereHas('order', function ($q) use ($user) {
                $q->whereIn('stage', array_map(fn ($s) => $s->value, array_filter(OrderStage::cases(), fn ($s) => $s->occupiesWorkshop())));
                $q->visibleTo($user);
            })
            ->orderBy('start_date')
            ->get();

        return view('schedule.index', compact('weeks', 'grid', 'schedules'));
    }

    public function edit(Order $order): View
    {
        $order->load(['schedule.bay', 'client', 'craftsman']);

        return view('schedule.edit', [
            'order' => $order,
            'bays' => WorkshopBay::with('leadCraftsman')->orderBy('code')->get(),
            'craftsmen' => User::withRole(Role::Craftsman)->orderBy('name')->get(),
            'check' => null,
        ]);
    }

    public function update(Request $request, Order $order): View|RedirectResponse
    {
        $data = $request->validate([
            'workshop_bay_id' => ['required', 'exists:workshop_bays,id'],
            'craftsman_id' => ['nullable', Rule::exists('users', 'id')->where('role', Role::Craftsman->value)],
            'start_date' => ['required', 'date'],
            'end_date' => ['required', 'date', 'after_or_equal:start_date'],
            'hours' => ['required', 'integer', 'min:1', 'max:2000'],
        ]);

        $check = $this->planner->evaluate(
            WorkshopBay::findOrFail($data['workshop_bay_id']),
            Carbon::parse($data['start_date']),
            Carbon::parse($data['end_date']),
            (float) $data['hours'],
            $order->id,
        );

        if (! $check['fits'] || $request->input('intent') === 'verify') {
            $request->flash();

            return view('schedule.edit', [
                'order' => $order->load(['schedule.bay', 'client', 'craftsman']),
                'bays' => WorkshopBay::with('leadCraftsman')->orderBy('code')->get(),
                'craftsmen' => User::withRole(Role::Craftsman)->orderBy('name')->get(),
                'check' => $check,
            ]);
        }

        $order->schedule()->updateOrCreate([], [
            'workshop_bay_id' => $data['workshop_bay_id'],
            'start_date' => $data['start_date'],
            'end_date' => $data['end_date'],
            'hours' => $data['hours'],
            'allocated_by' => $request->user()->id,
        ]);
        $order->update(['craftsman_id' => $data['craftsman_id'], 'estimated_hours' => $data['hours']]);

        return redirect()->route('schedule.index')->with('status', "{$order->reference} allocated to Bay {$check['bay']->code}.");
    }
}
