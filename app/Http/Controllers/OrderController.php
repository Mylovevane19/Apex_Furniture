<?php

namespace App\Http\Controllers;

use App\Enums\OrderStage;
use App\Enums\Role;
use App\Models\Client;
use App\Models\Material;
use App\Models\Order;
use App\Models\ProductLine;
use App\Models\StageUpdate;
use App\Models\User;
use App\Models\WorkshopBay;
use App\Services\CapacityPlanner;
use App\Services\MaterialChecker;
use App\Services\OrderWorkflow;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class OrderController extends Controller
{
    public function __construct(
        private readonly CapacityPlanner $planner,
        private readonly MaterialChecker $materials,
    ) {}

    public function index(Request $request): View
    {
        $filters = $request->validate([
            'q' => ['nullable', 'string', 'max:100'],
            'stage' => ['nullable', Rule::enum(OrderStage::class)],
            'mine' => ['nullable', 'boolean'],
        ]);

        $orders = Order::query()
            ->with(['client', 'productLine', 'salesManager', 'schedule.bay'])
            ->when($filters['q'] ?? null, function ($q, $term) {
                $q->where(fn ($w) => $w->where('reference', 'like', "%{$term}%")
                    ->orWhere('title', 'like', "%{$term}%")
                    ->orWhereHas('client', fn ($c) => $c->where('organization', 'like', "%{$term}%")));
            })
            ->when($filters['stage'] ?? null, fn ($q, $stage) => $q->where('stage', $stage))
            ->when($request->boolean('mine'), fn ($q) => $q->where('sales_manager_id', $request->user()->id))
            ->orderByRaw("case when stage = 'delivered' then 1 else 0 end")
            ->orderBy('requested_delivery_date')
            ->paginate(12)
            ->withQueryString();

        $stageCounts = Order::selectRaw('stage, count(*) as total')->groupBy('stage')->pluck('total', 'stage');

        return view('orders.index', compact('orders', 'stageCounts', 'filters'));
    }

    public function create(Request $request): View
    {
        return view('orders.form', $this->formData(new Order([
            'quantity' => 1,
            'client_id' => $request->integer('client') ?: null,
        ])));
    }

    public function store(Request $request): View|RedirectResponse
    {
        $data = $this->validated($request);
        [$capacity, $materialRows] = $this->runChecks($data);

        if ($request->input('intent') === 'verify' || ! $this->checksPass($capacity, $materialRows)) {
            $request->flash();

            return view('orders.form', $this->formData(new Order, $capacity, $materialRows, $request->input('intent') !== 'verify'));
        }

        $order = DB::transaction(function () use ($data, $request) {
            $order = Order::create([
                ...$this->orderAttributes($data),
                'sales_manager_id' => $request->user()->role === Role::SalesManager
                    ? $request->user()->id
                    : ($data['sales_manager_id'] ?? null),
                'stage' => OrderStage::DesignPending,
            ]);

            $this->syncMaterials($order, $data['materials']);
            $order->schedule()->create([
                'workshop_bay_id' => $data['workshop_bay_id'],
                'start_date' => $data['start_date'],
                'end_date' => $data['end_date'],
                'hours' => $data['estimated_hours'],
                'allocated_by' => $request->user()->id,
            ]);

            StageUpdate::create([
                'order_id' => $order->id,
                'user_id' => $request->user()->id,
                'to_stage' => OrderStage::DesignPending,
                'note' => 'Order created; materials reserved and workshop slot allocated.',
            ]);

            return $order;
        });

        return redirect()->route('orders.show', $order)
            ->with('status', "{$order->reference} created — materials reserved and Bay {$order->schedule->bay->code} allocated.");
    }

    public function show(Request $request, Order $order, OrderWorkflow $workflow): View
    {
        Gate::authorize('view-order', $order);

        if ($request->user()->role === Role::Client) {
            abort(404);
        }

        $order->load([
            'client', 'productLine', 'salesManager', 'designer', 'craftsman',
            'materials.material', 'schedule.bay', 'revisions.uploader',
            'stageUpdates.user', 'invoices.payments',
        ]);

        return view('orders.show', [
            'order' => $order,
            'targets' => $workflow->allowedTargets($order, $request->user()),
        ]);
    }

    public function edit(Order $order): View
    {
        return view('orders.form', $this->formData($order->load(['materials.material', 'schedule'])));
    }

    public function update(Request $request, Order $order): View|RedirectResponse
    {
        $data = $this->validated($request, $order);
        [$capacity, $materialRows] = $this->runChecks($data, $order);

        if ($request->input('intent') === 'verify' || ! $this->checksPass($capacity, $materialRows)) {
            $request->flash();

            return view('orders.form', $this->formData($order->load(['materials.material', 'schedule']), $capacity, $materialRows, $request->input('intent') !== 'verify'));
        }

        DB::transaction(function () use ($order, $data, $request) {
            $order->update($this->orderAttributes($data));

            if (! $this->materialsLocked($order)) {
                $this->syncMaterials($order, $data['materials']);
            }

            $order->schedule()->updateOrCreate([], [
                'workshop_bay_id' => $data['workshop_bay_id'],
                'start_date' => $data['start_date'],
                'end_date' => $data['end_date'],
                'hours' => $data['estimated_hours'],
                'allocated_by' => $request->user()->id,
            ]);
        });

        return redirect()->route('orders.show', $order)->with('status', "{$order->reference} updated.");
    }

    // ------------------------------------------------------------------ helpers

    private function validated(Request $request, ?Order $order = null): array
    {
        $data = $request->validate([
            'client_id' => ['required', 'exists:clients,id'],
            'product_line_id' => ['required', Rule::exists('product_lines', 'id')->where('is_active', true)],
            'title' => ['required', 'string', 'max:160'],
            'specifications' => ['required', 'string', 'max:4000'],
            'quantity' => ['required', 'integer', 'min:1', 'max:500'],
            'estimated_hours' => ['required', 'integer', 'min:1', 'max:2000'],
            'contract_value' => ['required', 'numeric', 'min:1', 'max:10000000'],
            'requested_delivery_date' => ['required', 'date', $order ? 'after_or_equal:2000-01-01' : 'after:today'],
            'designer_id' => ['nullable', Rule::exists('users', 'id')->where('role', Role::Designer->value)],
            'craftsman_id' => ['nullable', Rule::exists('users', 'id')->where('role', Role::Craftsman->value)],
            'sales_manager_id' => ['nullable', Rule::exists('users', 'id')->where('role', Role::SalesManager->value)],
            'workshop_bay_id' => ['required', 'exists:workshop_bays,id'],
            'start_date' => ['required', 'date', $order ? 'after_or_equal:2000-01-01' : 'after_or_equal:today'],
            'end_date' => ['required', 'date', 'after_or_equal:start_date', 'before_or_equal:requested_delivery_date'],
            'materials' => ['array', 'max:12'],
            'materials.*.material_id' => ['nullable', 'exists:materials,id', 'distinct'],
            'materials.*.quantity' => ['nullable', 'numeric', 'min:0.01', 'required_with:materials.*.material_id'],
        ], [
            'end_date.before_or_equal' => 'The production window must finish on or before the requested delivery date.',
            'materials.*.material_id.distinct' => 'Each material may only be listed once.',
        ]);

        $data['materials'] = collect($data['materials'] ?? [])
            ->filter(fn ($row) => ! empty($row['material_id']) && ! empty($row['quantity']))
            ->mapWithKeys(fn ($row) => [(int) $row['material_id'] => (float) $row['quantity']])
            ->all();

        return $data;
    }

    private function runChecks(array $data, ?Order $order = null): array
    {
        $bay = WorkshopBay::findOrFail($data['workshop_bay_id']);
        $capacity = $this->planner->evaluate(
            $bay,
            Carbon::parse($data['start_date']),
            Carbon::parse($data['end_date']),
            (float) $data['estimated_hours'],
            $order?->id,
        );

        $materialRows = $order && $this->materialsLocked($order)
            ? []
            : $this->materials->check($data['materials'], $order?->id);

        return [$capacity, $materialRows];
    }

    private function checksPass(array $capacity, array $materialRows): bool
    {
        return $capacity['fits'] && collect($materialRows)->every(fn ($row) => $row['ok']);
    }

    private function materialsLocked(Order $order): bool
    {
        return $order->exists && $order->materials()->whereNotNull('consumed_at')->exists();
    }

    private function orderAttributes(array $data): array
    {
        return collect($data)->only([
            'client_id', 'product_line_id', 'title', 'specifications', 'quantity', 'estimated_hours',
            'contract_value', 'requested_delivery_date', 'designer_id', 'craftsman_id',
        ])->all();
    }

    private function syncMaterials(Order $order, array $materials): void
    {
        $order->materials()->whereNull('consumed_at')->whereNotIn('material_id', array_keys($materials))->delete();

        foreach ($materials as $materialId => $qty) {
            $order->materials()->updateOrCreate(['material_id' => $materialId], ['quantity' => $qty]);
        }
    }

    private function formData(Order $order, ?array $capacity = null, ?array $materialRows = null, bool $blocked = false): array
    {
        return [
            'order' => $order,
            'clients' => Client::orderBy('organization')->get(['id', 'organization']),
            'productLines' => ProductLine::where('is_active', true)->orderBy('name')->get(),
            'bays' => WorkshopBay::with('leadCraftsman')->orderBy('code')->get(),
            'designers' => User::withRole(Role::Designer)->orderBy('name')->get(),
            'craftsmen' => User::withRole(Role::Craftsman)->orderBy('name')->get(),
            'salesManagers' => User::withRole(Role::SalesManager)->orderBy('name')->get(),
            'materialOptions' => Material::orderBy('category')->orderBy('name')->get(),
            'bayLoad' => $this->planner->weeklyLoad(now()->addWeek()),
            'capacity' => $capacity,
            'materialRows' => $materialRows,
            'blocked' => $blocked,
            'materialsLocked' => $this->materialsLocked($order),
            'draftReference' => $order->exists ? $order->reference : Order::nextReference(),
        ];
    }
}
