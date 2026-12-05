<x-app-layout title="Production schedule" subtitle="Bay-by-week utilisation and the allocations behind it. Allocations are refused above 100% capacity.">
    <section class="card overflow-x-auto">
        <table class="w-full text-left border-collapse">
            <thead class="bg-surface-container-low border-b border-outline-variant table-head">
                <tr>
                    <th>Workshop bay</th>
                    @foreach ($weeks as $week)
                        <th class="text-center">Wk {{ $week->isoWeek() }}<span class="block font-body text-body-sm font-normal">{{ $week->format('M j') }}</span></th>
                    @endforeach
                </tr>
            </thead>
            <tbody class="divide-y divide-outline-variant table-body">
                @foreach ($grid as $row)
                    <tr>
                        <td class="whitespace-nowrap">
                            <div class="flex flex-col">
                                <span class="font-label text-label-lg text-on-surface">Bay {{ $row['bay']->code }} • {{ $row['bay']->name }}</span>
                                <span class="font-body text-body-sm text-on-surface-variant">{{ $row['bay']->leadCraftsman?->name ?? 'No lead' }} • {{ $row['bay']->daily_capacity_hours }} hrs/day</span>
                            </div>
                        </td>
                        @foreach ($row['weeks'] as $cell)
                            @php
                                $pct = round($cell['ratio'] * 100);
                                $tone = $pct > 100 ? 'bg-error-container text-on-error-container' : ($pct >= 90 ? 'bg-warning-container text-on-warning-container' : ($pct >= 50 ? 'bg-secondary-container text-on-secondary-container' : 'bg-surface-container-low text-on-surface-variant'));
                            @endphp
                            <td class="text-center">
                                <div class="inline-flex flex-col items-center px-3 py-2 rounded-md min-w-20 {{ $tone }}" title="{{ number_format($cell['booked'], 1) }} of {{ $cell['capacity'] }} hrs booked">
                                    <span class="font-mono text-mono-md tabular-nums">{{ $pct }}%</span>
                                    <span class="font-body text-label-sm tabular-nums">{{ number_format($cell['booked']) }}/{{ $cell['capacity'] }}h</span>
                                </div>
                            </td>
                        @endforeach
                    </tr>
                @endforeach
            </tbody>
        </table>
    </section>

    <section class="flex flex-col gap-3">
        <h2 class="font-headline text-title-lg text-on-surface">Allocations in the workshop</h2>
        @if ($schedules->isEmpty())
            <x-empty-state icon="fa-calendar-xmark" title="Nothing allocated" body="Orders appear here once a sales manager allocates a bay window." />
        @else
            <div class="card overflow-x-auto">
                <table class="w-full text-left border-collapse">
                    <thead class="bg-surface-container-low border-b border-outline-variant table-head">
                        <tr><th>Order</th><th>Client &amp; piece</th><th>Bay</th><th>Craftsman</th><th>Window</th><th class="text-right">Hours</th><th>Stage</th>@if (auth()->user()->isAdmin())<th></th>@endif</tr>
                    </thead>
                    <tbody class="divide-y divide-outline-variant table-body">
                        @foreach ($schedules as $schedule)
                            <tr class="hover:bg-surface-container-low">
                                <td class="whitespace-nowrap"><a href="{{ auth()->user()->hasRole(\App\Enums\Role::Admin, \App\Enums\Role::SalesManager) ? route('orders.show', $schedule->order) : route('workshop.index', ['order' => $schedule->order->reference]) }}" class="font-mono text-mono-md text-primary hover:underline">{{ $schedule->order->reference }}</a></td>
                                <td><span class="font-body text-body-md">{{ $schedule->order->client->organization }} — {{ $schedule->order->title }}</span></td>
                                <td class="whitespace-nowrap font-mono text-mono-md">Bay {{ $schedule->bay->code }}</td>
                                <td class="whitespace-nowrap font-body text-body-md">{{ $schedule->order->craftsman?->name ?? '—' }}</td>
                                <td class="whitespace-nowrap font-mono text-mono-md tabular-nums">{{ $schedule->start_date->format('M j') }} – {{ $schedule->end_date->format('M j') }}</td>
                                <td class="text-right font-mono text-mono-md tabular-nums">{{ $schedule->hours }}</td>
                                <td><x-stage-badge :stage="$schedule->order->stage" size="sm" /></td>
                                @if (auth()->user()->isAdmin())
                                    <td class="text-right"><a href="{{ route('schedule.edit', $schedule->order) }}" class="btn-ghost">Allocate</a></td>
                                @endif
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </section>
</x-app-layout>
