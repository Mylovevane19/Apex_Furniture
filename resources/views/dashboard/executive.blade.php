<x-app-layout title="Executive operations overview"
              :subtitle="'Daily sales velocity, workshop bay load, and financial health — '.now()->format('M j, Y')">

    {{-- KPI strip --}}
    <section aria-label="Key operational metrics" class="grid grid-cols-1 md:grid-cols-2 xl:grid-cols-4 gap-6 items-stretch">
        <x-stat-card label="Daily sales orders" :value="$todayCount" icon="fa-bag-shopping"
                     :note="($deltaOrders >= 0 ? '+' : '').$deltaOrders.' '.\Illuminate\Support\Str::plural('order', abs($deltaOrders)).' vs. yesterday ($'.number_format($todayValue).' booked today)'"
                     :note-class="$deltaOrders >= 0 ? 'text-secondary' : 'text-error'" />
        <x-stat-card label="Craftsman workload" :value="($weekCapacity ? round($weekBooked / $weekCapacity * 100) : 0).'%'" icon="fa-helmet-safety"
                     :note="number_format($weekBooked).' / '.number_format($weekCapacity).' workshop hrs booked this week'" />
        <x-stat-card label="Pending invoices" :value="'$'.number_format($pendingAmount)" icon="fa-wallet" icon-class="text-warning"
                     :note="$pendingCount.' invoices across '.$pendingClients.' corporate accounts'" />
        <x-stat-card label="Revenue month to date" :value="'$'.number_format($thisMonth)" icon="fa-arrow-trend-up" icon-class="text-secondary"
                     :note="$revenueDelta === null ? 'Cash received this month' : (($revenueDelta >= 0 ? '+' : '').number_format($revenueDelta * 100, 1).'% vs. '.$lastMonthLabel)"
                     :note-class="($revenueDelta ?? 0) >= 0 ? 'text-secondary' : 'text-error'" />
    </section>

    <div class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-start">
        <div class="lg:col-span-8 flex flex-col gap-6">
            {{-- Monthly revenue trend --}}
            <section class="card p-6 flex flex-col gap-6">
                <header class="flex flex-wrap items-center justify-between gap-4">
                    <div class="flex flex-col gap-1">
                        <h2 class="font-headline text-title-lg text-on-surface">Monthly revenue trend</h2>
                        <p class="font-body text-body-sm text-on-surface-variant">Payments received, {{ $revenue->first()['month']->format('M') }} – {{ $revenue->last()['month']->format('M Y') }}</p>
                    </div>
                    <span class="chip bg-secondary-container text-secondary">${{ number_format($revenue->sum('total')) }} over 6 months</span>
                </header>

                <div class="grid grid-cols-6 gap-4 items-end h-52 pt-4 border-b border-outline-variant pb-3">
                    @foreach ($revenue as $i => $month)
                        @php
                            $isCurrent = $loop->last;
                            $pct = max(3, round($month['total'] / $maxRevenue * 72));
                        @endphp
                        <div class="flex flex-col items-center gap-2 h-full justify-end" title="{{ $month['month']->format('F Y') }}: ${{ number_format($month['total'], 2) }}">
                            <span class="font-mono text-body-sm tabular-nums {{ $isCurrent ? 'text-primary' : 'text-on-surface-variant' }}">${{ number_format($month['total'] / 1000, 0) }}k</span>
                            <div class="w-full max-w-12 rounded-t-sm {{ $isCurrent ? 'bg-primary' : ($loop->remaining === 1 ? 'bg-secondary' : 'bg-surface-container-highest') }}" style="height: {{ $pct }}%"></div>
                            <span class="font-label text-label-md {{ $isCurrent ? 'text-on-surface' : 'text-on-surface-variant' }}">{{ $month['label'] }}</span>
                        </div>
                    @endforeach
                </div>
            </section>

            {{-- Active production schedule --}}
            <section class="flex flex-col gap-3">
                <div class="flex items-center justify-between gap-4">
                    <h2 class="font-headline text-title-lg text-on-surface">Active production schedule</h2>
                    <a href="{{ route(auth()->user()->isAdmin() || auth()->user()->role === \App\Enums\Role::SalesManager ? 'schedule.index' : 'orders.index') }}" class="btn-ghost">View schedule</a>
                </div>
                <div class="card overflow-x-auto">
                    <table class="w-full text-left border-collapse">
                        <thead class="bg-surface-container-low border-b border-outline-variant table-head">
                            <tr><th>Order ID</th><th>Client &amp; piece</th><th>Stage</th><th>Due date</th><th class="text-right">Value</th></tr>
                        </thead>
                        <tbody class="divide-y divide-outline-variant table-body">
                            @forelse ($activeOrders as $order)
                                <tr class="hover:bg-surface-container-low transition-colors duration-state-change">
                                    <td class="whitespace-nowrap"><a href="{{ route('orders.show', $order) }}" class="font-mono text-mono-md text-on-surface tabular-nums hover:text-primary">{{ $order->reference }}</a></td>
                                    <td><span class="font-body text-body-md text-on-surface">{{ $order->client->organization }} — {{ $order->title }}</span></td>
                                    <td class="whitespace-nowrap"><x-stage-badge :stage="$order->stage" /></td>
                                    <td class="whitespace-nowrap">
                                        <span class="font-body text-body-md tabular-nums {{ $order->isOverdue() ? 'text-error font-semibold' : 'text-on-surface-variant' }}">{{ $order->requested_delivery_date->format('M d, Y') }}</span>
                                    </td>
                                    <td class="text-right whitespace-nowrap"><span class="font-mono text-mono-md text-on-surface tabular-nums">${{ number_format($order->contract_value) }}</span></td>
                                </tr>
                            @empty
                                <tr><td colspan="5" class="text-center text-on-surface-variant font-body text-body-md py-8">No active orders.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </section>
        </div>

        <div class="lg:col-span-4 flex flex-col gap-6">
            {{-- Workshop bay load --}}
            <section class="card p-6 flex flex-col gap-5">
                <header class="flex items-center justify-between gap-2">
                    <h2 class="font-headline text-title-lg text-on-surface">Workshop bay load</h2>
                    <span class="font-label text-label-md text-on-surface-variant">Week {{ \App\Services\CapacityPlanner::workWeekStart()->isoWeek() }}</span>
                </header>
                <div class="flex flex-col gap-4">
                    @foreach ($bayLoad as $row)
                        @php
                            $pct = round($row['ratio'] * 100);
                            $bar = $pct > 100 ? 'bg-error' : ['A' => 'bg-primary', 'B' => 'bg-secondary', 'C' => 'bg-tertiary'][$row['bay']->code] ?? 'bg-primary';
                        @endphp
                        <div class="flex flex-col gap-1.5">
                            <div class="flex items-center justify-between gap-3">
                                <span class="font-label text-label-md text-on-surface">Bay {{ $row['bay']->code }} • {{ $row['bay']->name }}@if ($row['bay']->leadCraftsman) ({{ \Illuminate\Support\Str::of($row['bay']->leadCraftsman->name)->explode(' ')->map(fn ($p, $i) => $i === 0 ? mb_substr($p, 0, 1).'.' : $p)->implode(' ') }})@endif</span>
                                <span class="font-mono text-mono-md text-on-surface tabular-nums">{{ $pct }}%</span>
                            </div>
                            <div class="w-full h-2 rounded-full bg-surface-container-high overflow-hidden">
                                <div class="h-full {{ $bar }} rounded-full" style="width: {{ min(100, $pct) }}%"></div>
                            </div>
                        </div>
                    @endforeach
                </div>
            </section>

            {{-- Material stock alerts --}}
            <section class="card p-6 flex flex-col gap-4">
                <header class="flex items-center justify-between gap-2">
                    <h2 class="font-headline text-title-lg text-on-surface">Material stock alerts</h2>
                    <span role="status" class="inline-flex items-center justify-center min-w-6 h-6 px-2 rounded-full {{ $stockAlerts->isEmpty() ? 'bg-secondary-container text-on-secondary-container' : 'bg-error text-on-error' }} tabular-nums">
                        <span class="font-label text-label-md">{{ $stockAlerts->count() }}</span>
                    </span>
                </header>
                <div class="flex flex-col gap-3">
                    @forelse ($stockAlerts as $material)
                        @php $critical = $material->status() === 'stockout'; @endphp
                        <div class="p-3.5 rounded-md {{ $critical ? 'bg-error-container text-on-error-container' : 'bg-warning-container text-on-warning-container' }} flex items-start justify-between gap-3">
                            <div class="flex flex-col gap-0.5">
                                <span class="font-label text-label-lg">{{ $material->name }}</span>
                                <span class="font-body text-body-sm tabular-nums">
                                    {{ $material->formatQty($material->on_hand) }} on hand • {{ $material->formatQty($material->reserved()) }} reserved • reorder at {{ $material->formatQty($material->reorder_level) }}
                                </span>
                            </div>
                            <i class="fa-solid {{ $critical ? 'fa-triangle-exclamation' : 'fa-box-open' }} shrink-0" aria-hidden="true"></i>
                        </div>
                    @empty
                        <p class="font-body text-body-md text-on-surface-variant">All materials are above their reorder levels.</p>
                    @endforelse
                </div>
            </section>

            {{-- Pipeline by stage --}}
            <section class="card p-6 flex flex-col gap-4">
                <header class="flex items-center justify-between gap-2">
                    <h2 class="font-headline text-title-lg text-on-surface">Order pipeline</h2>
                    @if ($overdueCount)
                        <span class="chip bg-error-container text-on-error-container">{{ $overdueCount }} past due</span>
                    @endif
                </header>
                <ul class="flex flex-col divide-y divide-outline-variant">
                    @foreach (\App\Enums\OrderStage::cases() as $stage)
                        <li class="flex items-center justify-between py-2">
                            <a href="{{ route('orders.index', ['stage' => $stage->value]) }}" class="font-body text-body-md text-on-surface hover:text-primary">{{ $stage->label() }}</a>
                            <span class="font-mono text-mono-md tabular-nums text-on-surface">{{ $stageCounts[$stage->value] ?? 0 }}</span>
                        </li>
                    @endforeach
                </ul>
            </section>
        </div>
    </div>
</x-app-layout>
