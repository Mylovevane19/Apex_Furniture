@php
    $editing = $order->exists;
    $schedule = $order->schedule;
    $val = fn (string $key, $default = null) => old($key, $default);
    $materialRowsInput = old('materials', $editing
        ? $order->materials->map(fn ($m) => ['material_id' => $m->material_id, 'quantity' => $m->quantity + 0])->values()->all()
        : []);
    while (count($materialRowsInput) < 3) { $materialRowsInput[] = ['material_id' => null, 'quantity' => null]; }
    $selectedLine = $productLines->firstWhere('id', (int) $val('product_line_id', $order->product_line_id)) ?? $productLines->first();
    $artKind = ['fa-table' => 'table', 'fa-layer-group' => 'panel', 'fa-ruler-combined' => 'desk'][$selectedLine?->icon] ?? 'credenza';
@endphp
<x-app-layout :title="$editing ? 'Edit '.$order->reference : 'Sales order & capacity intake'"
              subtitle="Verify material stock and workshop bay capacity before locking a commercial order">
    <div class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-start">
        {{-- Order intake form --}}
        <section class="lg:col-span-7 card p-6 flex flex-col gap-6">
            <header class="flex items-center justify-between gap-4 pb-4 border-b border-outline-variant">
                <div class="flex flex-col gap-1">
                    <h2 class="font-headline text-title-lg text-on-surface">{{ $editing ? 'Commercial order specification' : 'New commercial order specification' }}</h2>
                    <p class="font-body text-body-sm text-on-surface-variant">{{ $editing ? 'Order' : 'Draft' }} ID: <span class="font-mono tabular-nums">{{ $draftReference }}</span></p>
                </div>
                @if ($capacity)
                    @php $ok = $capacity['fits'] && collect($materialRows)->every(fn ($r) => $r['ok']); @endphp
                    <span role="status" class="chip {{ $ok ? 'bg-success-container text-on-success-container' : 'bg-error-container text-on-error-container' }}">{{ $ok ? 'Pre-check passed' : 'Pre-check failed' }}</span>
                @else
                    <span role="status" class="chip bg-tertiary-container text-on-tertiary-container">Pre-check pending</span>
                @endif
            </header>

            @if ($blocked)
                <div role="alert" class="flex items-start gap-3 p-4 rounded-md bg-error-container text-on-error-container">
                    <i class="fa-solid fa-ban mt-0.5" aria-hidden="true"></i>
                    @php
                        $reasons = array_filter([
                            ! $capacity['fits'] ? 'Bay '.$capacity['bay']->code.' does not have enough capacity in this window' : null,
                            collect($materialRows)->contains(fn ($r) => ! $r['ok']) ? 'some materials cannot be reserved from free stock' : null,
                        ]);
                    @endphp
                    <p class="font-body text-body-md">The order was <strong>not saved</strong>: {{ implode(', and ', $reasons) }}. Adjust the schedule or materials and verify again.</p>
                </div>
            @endif

            <form method="POST" action="{{ $editing ? route('orders.update', $order) : route('orders.store') }}" class="flex flex-col gap-5">
                @csrf
                @if ($editing) @method('PUT') @endif

                <div class="grid grid-cols-1 md:grid-cols-2 gap-5">
                    <label class="flex flex-col gap-1.5">
                        <span class="field-label">Client organization</span>
                        <select name="client_id" required class="field">
                            <option value="">Select a client…</option>
                            @foreach ($clients as $client)
                                <option value="{{ $client->id }}" @selected((int) $val('client_id', $order->client_id) === $client->id)>{{ $client->organization }}</option>
                            @endforeach
                        </select>
                        @error('client_id')<span class="field-error">{{ $message }}</span>@enderror
                    </label>
                    <label class="flex flex-col gap-1.5">
                        <span class="field-label">Product line &amp; category</span>
                        <select name="product_line_id" required class="field">
                            @foreach ($productLines as $line)
                                <option value="{{ $line->id }}" @selected((int) $val('product_line_id', $order->product_line_id) === $line->id)>{{ $line->name }}</option>
                            @endforeach
                        </select>
                    </label>
                </div>

                <label class="flex flex-col gap-1.5">
                    <span class="field-label">Piece / order title</span>
                    <input type="text" name="title" required maxlength="160" value="{{ $val('title', $order->title) }}" placeholder="4x 72-inch floating lobby credenzas" class="field">
                    @error('title')<span class="field-error">{{ $message }}</span>@enderror
                </label>

                <div class="grid grid-cols-1 md:grid-cols-3 gap-5">
                    <label class="flex flex-col gap-1.5">
                        <span class="field-label">Quantity (units)</span>
                        <input type="number" name="quantity" min="1" required value="{{ $val('quantity', $order->quantity) }}" class="field tabular-nums">
                    </label>
                    <label class="flex flex-col gap-1.5">
                        <span class="field-label">Estimated workshop hrs</span>
                        <input type="number" name="estimated_hours" min="1" required value="{{ $val('estimated_hours', $order->estimated_hours) }}" class="field tabular-nums">
                        @error('estimated_hours')<span class="field-error">{{ $message }}</span>@enderror
                    </label>
                    <label class="flex flex-col gap-1.5">
                        <span class="field-label">Contract value ($)</span>
                        <input type="number" name="contract_value" min="1" step="0.01" required value="{{ $val('contract_value', $order->contract_value) }}" class="field tabular-nums">
                    </label>
                </div>

                <label class="flex flex-col gap-1.5">
                    <span class="field-label">Client design specifications</span>
                    <textarea name="specifications" rows="3" required class="field" placeholder="Dimensions, timber, finish, hardware, power/data requirements…">{{ $val('specifications', $order->specifications) }}</textarea>
                    @error('specifications')<span class="field-error">{{ $message }}</span>@enderror
                </label>

                {{-- Schedule --}}
                <div class="flex flex-col gap-4 pt-5 border-t border-outline-variant">
                    <h3 class="font-headline text-title-md text-on-surface">Workshop allocation</h3>
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-5">
                        <label class="flex flex-col gap-1.5">
                            <span class="field-label">Workshop bay</span>
                            <select name="workshop_bay_id" required class="field">
                                @foreach ($bays as $bay)
                                    <option value="{{ $bay->id }}" @selected((int) $val('workshop_bay_id', $schedule?->workshop_bay_id) === $bay->id)>Bay {{ $bay->code }} • {{ $bay->name }} ({{ $bay->daily_capacity_hours }} hrs/day)</option>
                                @endforeach
                            </select>
                        </label>
                        <label class="flex flex-col gap-1.5">
                            <span class="field-label">Requested delivery date</span>
                            <input type="date" name="requested_delivery_date" required value="{{ $val('requested_delivery_date', $order->requested_delivery_date?->toDateString()) }}" class="field tabular-nums">
                            @error('requested_delivery_date')<span class="field-error">{{ $message }}</span>@enderror
                        </label>
                        <label class="flex flex-col gap-1.5">
                            <span class="field-label">Production start</span>
                            <input type="date" name="start_date" required value="{{ $val('start_date', $schedule?->start_date?->toDateString()) }}" class="field tabular-nums">
                            @error('start_date')<span class="field-error">{{ $message }}</span>@enderror
                        </label>
                        <label class="flex flex-col gap-1.5">
                            <span class="field-label">Production finish</span>
                            <input type="date" name="end_date" required value="{{ $val('end_date', $schedule?->end_date?->toDateString()) }}" class="field tabular-nums">
                            @error('end_date')<span class="field-error">{{ $message }}</span>@enderror
                        </label>
                        <label class="flex flex-col gap-1.5">
                            <span class="field-label">Assigned designer</span>
                            <select name="designer_id" class="field">
                                <option value="">Unassigned</option>
                                @foreach ($designers as $designer)
                                    <option value="{{ $designer->id }}" @selected((int) $val('designer_id', $order->designer_id) === $designer->id)>{{ $designer->name }}</option>
                                @endforeach
                            </select>
                        </label>
                        <label class="flex flex-col gap-1.5">
                            <span class="field-label">Assigned craftsman</span>
                            <select name="craftsman_id" class="field">
                                <option value="">Unassigned</option>
                                @foreach ($craftsmen as $craftsman)
                                    <option value="{{ $craftsman->id }}" @selected((int) $val('craftsman_id', $order->craftsman_id) === $craftsman->id)>{{ $craftsman->name }}</option>
                                @endforeach
                            </select>
                        </label>
                        @if (auth()->user()->isAdmin())
                            <label class="flex flex-col gap-1.5 md:col-span-2">
                                <span class="field-label">Sales manager</span>
                                <select name="sales_manager_id" class="field">
                                    <option value="">House account</option>
                                    @foreach ($salesManagers as $manager)
                                        <option value="{{ $manager->id }}" @selected((int) $val('sales_manager_id', $order->sales_manager_id) === $manager->id)>{{ $manager->name }}</option>
                                    @endforeach
                                </select>
                            </label>
                        @endif
                    </div>
                </div>

                {{-- Materials --}}
                <div class="flex flex-col gap-3 pt-5 border-t border-outline-variant">
                    <h3 class="font-headline text-title-md text-on-surface">Materials to reserve</h3>
                    @if ($materialsLocked)
                        <p class="font-body text-body-md text-on-surface-variant p-3.5 rounded-md bg-surface-container-low">Materials were consumed when production started and can no longer be changed.</p>
                    @else
                        <div class="flex flex-col gap-3" data-material-rows>
                            @foreach ($materialRowsInput as $i => $row)
                                <div class="grid grid-cols-12 gap-3" data-material-row>
                                    <select name="materials[{{ $i }}][material_id]" class="field col-span-8" aria-label="Material">
                                        <option value="">Select material…</option>
                                        @foreach ($materialOptions->groupBy('category') as $category => $items)
                                            <optgroup label="{{ $category }}">
                                                @foreach ($items as $material)
                                                    <option value="{{ $material->id }}" @selected((int) ($row['material_id'] ?? 0) === $material->id)>{{ $material->sku }} — {{ $material->name }} ({{ $material->unit }})</option>
                                                @endforeach
                                            </optgroup>
                                        @endforeach
                                    </select>
                                    <input type="number" name="materials[{{ $i }}][quantity]" step="0.01" min="0" value="{{ $row['quantity'] ?? '' }}" placeholder="Qty" class="field col-span-4 tabular-nums" aria-label="Quantity">
                                </div>
                            @endforeach
                        </div>
                        <button type="button" class="btn-ghost self-start" data-add-material>
                            <i class="fa-solid fa-plus" aria-hidden="true"></i> Add material line
                        </button>
                    @endif
                </div>

                <footer class="pt-4 border-t border-outline-variant flex flex-wrap items-center justify-end gap-3">
                    @if ($editing)
                        <a href="{{ route('orders.show', $order) }}" class="btn-secondary mr-auto">Cancel</a>
                    @endif
                    <button type="submit" name="intent" value="verify" class="btn-secondary">
                        <i class="fa-solid fa-clipboard-check text-primary" aria-hidden="true"></i> Verify stock &amp; capacity
                    </button>
                    <button type="submit" name="intent" value="save" class="btn-primary">
                        {{ $editing ? 'Save & reallocate' : 'Allocate schedule' }}
                    </button>
                </footer>
            </form>
        </section>

        {{-- Live capacity & material check --}}
        <aside class="lg:col-span-5 flex flex-col gap-6">
            <article class="card p-6 flex flex-col gap-4">
                <div class="w-full aspect-[4/3] rounded-md overflow-hidden">
                    <x-furniture-art :kind="$artKind" class="w-full h-full" preserveAspectRatio="xMidYMid slice" aria-label="{{ $selectedLine?->name }} reference" />
                </div>
                <div class="flex flex-col gap-1">
                    <h2 class="font-headline text-title-md text-on-surface">Reference line: {{ $selectedLine?->name }}</h2>
                    <p class="font-body text-body-sm text-on-surface-variant">Standard lead time: {{ $selectedLine?->avg_workshop_days }} workshop days • {{ $selectedLine?->active_skus }} active SKUs</p>
                </div>
            </article>

            @if ($capacity)
                @php
                    $statusChip = ['available' => ['Slot available', 'bg-success-container text-on-success-container'], 'tight' => ['Near capacity', 'bg-warning-container text-on-warning-container'], 'over' => ['Over capacity', 'bg-error-container text-on-error-container']][$capacity['status']];
                    $afterPct = is_finite($capacity['utilization_after']) ? round($capacity['utilization_after'] * 100) : 999;
                @endphp
                <section class="card p-6 flex flex-col gap-4">
                    <header class="flex items-center justify-between gap-2">
                        <h2 class="font-headline text-title-lg text-on-surface">Workshop capacity check</h2>
                        <span role="status" class="chip {{ $statusChip[1] }}">{{ $statusChip[0] }}</span>
                    </header>
                    <p class="font-body text-body-md text-on-surface-variant">
                        Bay {{ $capacity['bay']->code }} from {{ $capacity['start']->format('M j') }} – {{ $capacity['end']->format('M j') }}
                        ({{ $capacity['working_days'] }} working days) is at <strong class="text-on-surface tabular-nums">{{ round($capacity['utilization_before'] * 100) }}%</strong>
                        with <span class="tabular-nums">{{ number_format($capacity['open'], 1) }}</span> hrs open.
                        Adding {{ number_format($capacity['requested']) }} hrs brings it to <strong class="tabular-nums {{ $capacity['fits'] ? 'text-on-surface' : 'text-error' }}">{{ $afterPct }}%</strong>.
                    </p>
                    <div class="w-full h-2.5 rounded-full bg-surface-container-high overflow-hidden flex">
                        <div class="h-full bg-secondary" style="width: {{ min(100, round($capacity['utilization_before'] * 100)) }}%"></div>
                        <div class="h-full {{ $capacity['fits'] ? 'bg-primary' : 'bg-error' }}" style="width: {{ max(0, min(100, $afterPct) - min(100, round($capacity['utilization_before'] * 100))) }}%"></div>
                    </div>
                    <dl class="grid grid-cols-3 gap-3 font-body text-body-sm text-on-surface-variant">
                        <div><dt>Capacity</dt><dd class="font-mono text-mono-md text-on-surface tabular-nums">{{ number_format($capacity['capacity']) }} hrs</dd></div>
                        <div><dt>Booked</dt><dd class="font-mono text-mono-md text-on-surface tabular-nums">{{ number_format($capacity['booked'], 1) }} hrs</dd></div>
                        <div><dt>This order</dt><dd class="font-mono text-mono-md text-on-surface tabular-nums">{{ number_format($capacity['requested']) }} hrs</dd></div>
                    </dl>
                </section>

                <section class="card p-6 flex flex-col gap-4">
                    <h2 class="font-headline text-title-lg text-on-surface">Material availability</h2>
                    <div class="flex flex-col gap-3">
                        @forelse ($materialRows as $row)
                            <div class="p-3.5 rounded-md flex items-center justify-between gap-3 {{ $row['ok'] ? 'bg-surface-container-low' : 'bg-warning-container text-on-warning-container' }}">
                                <div class="flex flex-col gap-0.5">
                                    <span class="font-label text-label-lg">{{ $row['material']->name }}</span>
                                    <span class="font-body text-body-sm tabular-nums {{ $row['ok'] ? 'text-on-surface-variant' : '' }}">
                                        {{ $row['material']->formatQty($row['needed']) }} needed • {{ $row['material']->formatQty(max(0, $row['available'])) }} free of {{ $row['material']->formatQty($row['on_hand']) }} on hand
                                    </span>
                                </div>
                                @if ($row['ok'])
                                    <span class="chip bg-secondary-container text-secondary">In stock</span>
                                @else
                                    <span class="font-label text-label-md font-semibold whitespace-nowrap">{{ $row['material']->formatQty($row['short']) }} short</span>
                                @endif
                            </div>
                        @empty
                            <p class="font-body text-body-md text-on-surface-variant">{{ $materialsLocked ? 'Materials already consumed by production.' : 'No materials listed for this order.' }}</p>
                        @endforelse
                    </div>
                </section>
            @else
                <section class="card p-6 flex flex-col gap-4">
                    <header class="flex items-center justify-between gap-2">
                        <h2 class="font-headline text-title-lg text-on-surface">Next week's bay load</h2>
                        <span class="font-label text-label-md text-on-surface-variant">Week {{ \App\Services\CapacityPlanner::workWeekStart(now()->addWeek())->isoWeek() }}</span>
                    </header>
                    @foreach ($bayLoad as $row)
                        @php $pct = round($row['ratio'] * 100); @endphp
                        <div class="flex flex-col gap-1.5">
                            <div class="flex items-center justify-between">
                                <span class="font-label text-label-md text-on-surface">Bay {{ $row['bay']->code }} • {{ $row['bay']->name }}</span>
                                <span class="font-mono text-mono-md tabular-nums">{{ number_format($row['capacity'] - $row['booked']) }} hrs open</span>
                            </div>
                            <div class="w-full h-2 rounded-full bg-surface-container-high overflow-hidden">
                                <div class="h-full rounded-full {{ $pct > 90 ? 'bg-primary' : 'bg-secondary' }}" style="width: {{ min(100, $pct) }}%"></div>
                            </div>
                        </div>
                    @endforeach
                    <p class="font-body text-body-sm text-on-surface-variant">Choose <strong>Verify stock &amp; capacity</strong> to check this order's window and materials before allocating.</p>
                </section>
            @endif
        </aside>
    </div>
</x-app-layout>
