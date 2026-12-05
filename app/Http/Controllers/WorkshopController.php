<?php

namespace App\Http\Controllers;

use App\Enums\OrderStage;
use App\Enums\Role;
use App\Models\Order;
use App\Services\OrderWorkflow;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class WorkshopController extends Controller
{
    public function index(Request $request, OrderWorkflow $workflow): View
    {
        $user = $request->user();
        $request->validate(['stage' => ['nullable', Rule::enum(OrderStage::class)]]);

        $base = Order::query()->visibleTo($user)->where('stage', '!=', OrderStage::Delivered->value);
        $counts = (clone $base)->selectRaw('stage, count(*) as total')->groupBy('stage')->pluck('total', 'stage');

        $queue = (clone $base)
            ->with(['client', 'latestRevision'])
            ->when($request->query('stage'), fn ($q, $stage) => $q->where('stage', $stage))
            ->orderBy('requested_delivery_date')
            ->get();

        $selected = null;
        if ($request->filled('order')) {
            $selected = Order::where('reference', $request->query('order'))->firstOrFail();
            Gate::authorize('view-order', $selected);
        } else {
            $selected = $queue->first();
        }

        $selected?->load(['client', 'designer', 'craftsman', 'revisions.uploader', 'schedule.bay', 'materials.material', 'productLine']);

        return view('workshop.index', [
            'queue' => $queue,
            'counts' => $counts,
            'total' => $counts->sum(),
            'selected' => $selected,
            'targets' => $selected ? $workflow->allowedTargets($selected, $user) : [],
            'canUpload' => $selected && Gate::allows('upload-revision', $selected),
            'activeStage' => $request->query('stage'),
            'isDesigner' => $user->role === Role::Designer,
        ]);
    }

    public function updateStage(Request $request, Order $order, OrderWorkflow $workflow): RedirectResponse
    {
        Gate::authorize('view-order', $order);

        $data = $request->validate([
            'stage' => ['required', Rule::enum(OrderStage::class)],
            'note' => ['nullable', 'string', 'max:255'],
        ]);

        $to = OrderStage::from($data['stage']);
        $workflow->transition($order, $to, $request->user(), $data['note'] ?? null);

        return back()->with('status', "{$order->reference} moved to {$to->label()}.");
    }
}
