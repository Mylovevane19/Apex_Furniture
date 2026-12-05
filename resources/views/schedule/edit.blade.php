@php $schedule = $order->schedule; @endphp
<x-app-layout :title="'Allocate '.$order->reference" :subtitle="$order->client->organization.' — '.$order->title">
    <div class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-start">
        <section class="lg:col-span-7 card p-6 flex flex-col gap-5">
            <h2 class="font-headline text-title-lg text-on-surface">Production allocation</h2>
            <form method="POST" action="{{ route('schedule.update', $order) }}" class="flex flex-col gap-5">
                @csrf @method('PUT')
                <div class="grid grid-cols-1 md:grid-cols-2 gap-5">
                    <label class="flex flex-col gap-1.5">
                        <span class="field-label">Workshop bay</span>
                        <select name="workshop_bay_id" class="field">
                            @foreach ($bays as $bay)
                                <option value="{{ $bay->id }}" @selected((int) old('workshop_bay_id', $schedule?->workshop_bay_id) === $bay->id)>{{ $bay->label() }}</option>
                            @endforeach
                        </select>
                    </label>
                    <label class="flex flex-col gap-1.5">
                        <span class="field-label">Craftsman</span>
                        <select name="craftsman_id" class="field">
                            <option value="">Unassigned</option>
                            @foreach ($craftsmen as $craftsman)
                                <option value="{{ $craftsman->id }}" @selected((int) old('craftsman_id', $order->craftsman_id) === $craftsman->id)>{{ $craftsman->name }}</option>
                            @endforeach
                        </select>
                    </label>
                    <label class="flex flex-col gap-1.5">
                        <span class="field-label">Start</span>
                        <input type="date" name="start_date" value="{{ old('start_date', $schedule?->start_date?->toDateString()) }}" class="field" required>
                    </label>
                    <label class="flex flex-col gap-1.5">
                        <span class="field-label">Finish</span>
                        <input type="date" name="end_date" value="{{ old('end_date', $schedule?->end_date?->toDateString()) }}" class="field" required>
                        @error('end_date')<span class="field-error">{{ $message }}</span>@enderror
                    </label>
                    <label class="flex flex-col gap-1.5">
                        <span class="field-label">Workshop hours</span>
                        <input type="number" name="hours" min="1" value="{{ old('hours', $schedule?->hours ?? $order->estimated_hours) }}" class="field tabular-nums" required>
                    </label>
                    <div class="flex flex-col gap-1.5">
                        <span class="field-label">Requested delivery</span>
                        <span class="field bg-surface-container-low">{{ $order->requested_delivery_date->format('M j, Y') }}</span>
                    </div>
                </div>
                <footer class="pt-4 border-t border-outline-variant flex flex-wrap justify-end gap-3">
                    <a href="{{ route('schedule.index') }}" class="btn-secondary mr-auto">Back to schedule</a>
                    <button type="submit" name="intent" value="verify" class="btn-secondary">Check capacity</button>
                    <button type="submit" name="intent" value="save" class="btn-primary">Allocate schedule</button>
                </footer>
            </form>
        </section>

        <aside class="lg:col-span-5">
            @if ($check)
                @php $pct = is_finite($check['utilization_after']) ? round($check['utilization_after'] * 100) : 999; @endphp
                <section class="card p-6 flex flex-col gap-4">
                    <header class="flex items-center justify-between gap-2">
                        <h2 class="font-headline text-title-lg text-on-surface">Capacity check</h2>
                        <span class="chip {{ $check['fits'] ? 'bg-success-container text-on-success-container' : 'bg-error-container text-on-error-container' }}">{{ $check['fits'] ? 'Fits' : 'Over capacity — not saved' }}</span>
                    </header>
                    <p class="font-body text-body-md text-on-surface-variant">
                        Bay {{ $check['bay']->code }} has {{ number_format($check['capacity']) }} hrs across {{ $check['working_days'] }} working days,
                        {{ number_format($check['booked'], 1) }} hrs already booked. With this order: <strong class="tabular-nums {{ $check['fits'] ? 'text-on-surface' : 'text-error' }}">{{ $pct }}%</strong>.
                    </p>
                    <div class="w-full h-2.5 rounded-full bg-surface-container-high overflow-hidden">
                        <div class="h-full rounded-full {{ $check['fits'] ? 'bg-secondary' : 'bg-error' }}" style="width: {{ min(100, $pct) }}%"></div>
                    </div>
                </section>
            @else
                <section class="card p-6 flex flex-col gap-2">
                    <h2 class="font-headline text-title-lg text-on-surface">Capacity rule</h2>
                    <p class="font-body text-body-md text-on-surface-variant">Each bay offers its daily hours on every working day. An order's hours are spread evenly across its window, and the allocation is refused if it would push the bay above 100% for that window.</p>
                </section>
            @endif
        </aside>
    </div>
</x-app-layout>
