@php
    $user = auth()->user();
    $invoiced = $order->invoices->sum('amount');
    $paid = $order->invoices->flatMap->payments->sum('amount');
    $revision = $order->revisions->first();
@endphp
<x-app-layout :title="$order->title" :subtitle="$order->reference.' • '.$order->client->organization.' • '.$order->productLine->name">
    <x-slot:actions>
        <a href="{{ route('orders.spec', $order) }}" class="btn-secondary"><i class="fa-solid fa-file-pdf text-primary" aria-hidden="true"></i> Spec sheet</a>
        @if ($user->hasRole(\App\Enums\Role::Admin, \App\Enums\Role::SalesManager))
            <a href="{{ route('orders.edit', $order) }}" class="btn-secondary"><i class="fa-solid fa-pen" aria-hidden="true"></i> Edit order</a>
        @endif
    </x-slot:actions>

    {{-- Stage progression --}}
    <section class="card p-6 flex flex-col gap-5">
        <div class="flex flex-wrap items-center justify-between gap-4">
            <div class="flex items-center gap-3">
                <x-stage-badge :stage="$order->stage" />
                <span class="font-body text-body-md text-on-surface-variant">Due {{ $order->requested_delivery_date->format('M j, Y') }}</span>
                @if ($order->isOverdue())<span class="chip bg-error-container text-on-error-container">Past due</span>@endif
            </div>
            @if ($targets)
                <form method="POST" action="{{ route('orders.stage', $order) }}" class="flex flex-wrap items-center gap-2">
                    @csrf
                    <select name="stage" class="field w-auto" aria-label="Move to stage">
                        @foreach ($targets as $target)
                            <option value="{{ $target->value }}" @selected($target === $order->stage->next())>{{ $target->label() }}</option>
                        @endforeach
                    </select>
                    <input type="text" name="note" maxlength="255" placeholder="Note (optional)" class="field w-56">
                    <button type="submit" class="btn-primary">Update stage</button>
                </form>
            @endif
        </div>
        <ol class="grid grid-cols-2 md:grid-cols-6 gap-2">
            @foreach (\App\Enums\OrderStage::cases() as $stage)
                @php
                    $done = array_search($stage, \App\Enums\OrderStage::cases(), true) < array_search($order->stage, \App\Enums\OrderStage::cases(), true);
                    $current = $stage === $order->stage;
                @endphp
                <li class="flex flex-col gap-2">
                    <div class="h-2 rounded-full {{ $current ? 'bg-primary' : ($done ? 'bg-secondary' : 'bg-surface-container-high') }}"></div>
                    <span class="font-label text-label-md {{ $current ? 'text-primary' : ($done ? 'text-on-surface' : 'text-on-surface-variant') }}">{{ $loop->iteration }}. {{ $stage->label() }}</span>
                </li>
            @endforeach
        </ol>
    </section>

    <div class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-start">
        <div class="lg:col-span-8 flex flex-col gap-6">
            <section class="card p-6 flex flex-col gap-5">
                <h2 class="font-headline text-title-lg text-on-surface">Client specification</h2>
                <p class="font-body text-body-md text-on-surface whitespace-pre-line">{{ $order->specifications }}</p>
                <dl class="grid grid-cols-2 md:grid-cols-4 gap-4 p-4 rounded-md bg-surface-container-low">
                    <div class="flex flex-col gap-0.5"><dt class="font-label text-label-md text-on-surface-variant">Quantity</dt><dd class="font-mono text-mono-md tabular-nums">{{ $order->quantity }} {{ \Illuminate\Support\Str::plural('unit', $order->quantity) }}</dd></div>
                    <div class="flex flex-col gap-0.5"><dt class="font-label text-label-md text-on-surface-variant">Workshop hours</dt><dd class="font-mono text-mono-md tabular-nums">{{ $order->estimated_hours }} hrs</dd></div>
                    <div class="flex flex-col gap-0.5"><dt class="font-label text-label-md text-on-surface-variant">Contract value</dt><dd class="font-mono text-mono-md tabular-nums">${{ number_format($order->contract_value, 2) }}</dd></div>
                    <div class="flex flex-col gap-0.5"><dt class="font-label text-label-md text-on-surface-variant">Ordered</dt><dd class="font-mono text-mono-md tabular-nums">{{ $order->created_at->format('M j, Y') }}</dd></div>
                </dl>
            </section>

            <section class="card p-6 flex flex-col gap-4">
                <header class="flex items-center justify-between gap-3">
                    <h2 class="font-headline text-title-lg text-on-surface">Blueprints &amp; revisions</h2>
                    @if ($user->hasRole(\App\Enums\Role::Admin, \App\Enums\Role::Designer, \App\Enums\Role::Craftsman))
                        <a href="{{ route('workshop.index', ['order' => $order->reference]) }}" class="btn-ghost">Open in workshop</a>
                    @endif
                </header>
                @if ($revision?->isPreviewable())
                    <img src="{{ route('revisions.file', $revision) }}" alt="Blueprint revision {{ $revision->revision }} for {{ $order->title }}" class="w-full aspect-[16/9] object-cover rounded-md border border-outline-variant">
                @endif
                @forelse ($order->revisions as $rev)
                    <div class="flex items-center justify-between gap-4 py-2 border-b border-outline-variant last:border-0">
                        <div class="flex flex-col">
                            <span class="font-body text-body-md text-on-surface"><strong class="font-mono">Rev {{ $rev->revision }}:</strong> {{ $rev->summary }}</span>
                            <span class="font-body text-body-sm text-on-surface-variant">{{ $rev->uploader?->name ?? 'Design team' }} • {{ $rev->created_at->format('M d, Y') }}@if ($rev->approved_at) • approved by {{ $rev->approved_by_name }}@endif</span>
                        </div>
                        @if ($rev->file_path)
                            <a href="{{ route('revisions.file', [$rev, 'download' => 1]) }}" class="btn-ghost"><i class="fa-solid fa-download" aria-hidden="true"></i> {{ strtoupper(pathinfo($rev->file_path, PATHINFO_EXTENSION)) }}</a>
                        @endif
                    </div>
                @empty
                    <p class="font-body text-body-md text-on-surface-variant">No blueprint uploaded yet — the assigned designer will add Rev 1.</p>
                @endforelse
            </section>

            <section class="card p-6 flex flex-col gap-4">
                <h2 class="font-headline text-title-lg text-on-surface">Stage history</h2>
                <ol class="flex flex-col gap-3">
                    @foreach ($order->stageUpdates as $update)
                        <li class="flex items-start gap-3">
                            <span class="mt-1 w-2.5 h-2.5 rounded-full bg-primary shrink-0"></span>
                            <div class="flex flex-col">
                                <span class="font-body text-body-md text-on-surface">
                                    {{ $update->from_stage ? $update->from_stage->label().' → ' : '' }}<strong>{{ $update->to_stage->label() }}</strong>
                                    <span class="text-on-surface-variant">by {{ $update->user?->name ?? 'System' }}</span>
                                </span>
                                <span class="font-body text-body-sm text-on-surface-variant">{{ $update->created_at->format('M j, Y · H:i') }}@if ($update->note) — “{{ $update->note }}”@endif</span>
                            </div>
                        </li>
                    @endforeach
                </ol>
            </section>
        </div>

        <aside class="lg:col-span-4 flex flex-col gap-6">
            <section class="card p-6 flex flex-col gap-4">
                <h2 class="font-headline text-title-lg text-on-surface">Team &amp; schedule</h2>
                <dl class="flex flex-col gap-3 font-body text-body-md">
                    @foreach (['Sales manager' => $order->salesManager, 'Designer' => $order->designer, 'Craftsman' => $order->craftsman] as $label => $person)
                        <div class="flex items-center justify-between gap-3">
                            <dt class="text-on-surface-variant">{{ $label }}</dt>
                            <dd class="flex items-center gap-2 text-on-surface">@if ($person)<x-avatar :user="$person" size="w-7 h-7" />{{ $person->name }}@else — @endif</dd>
                        </div>
                    @endforeach
                    <div class="flex items-center justify-between gap-3 pt-3 border-t border-outline-variant">
                        <dt class="text-on-surface-variant">Workshop bay</dt>
                        <dd class="text-on-surface">{{ $order->schedule ? $order->schedule->bay->label() : 'Not allocated' }}</dd>
                    </div>
                    @if ($order->schedule)
                        <div class="flex items-center justify-between gap-3">
                            <dt class="text-on-surface-variant">Window</dt>
                            <dd class="font-mono text-mono-md tabular-nums">{{ $order->schedule->start_date->format('M j') }} – {{ $order->schedule->end_date->format('M j, Y') }}</dd>
                        </div>
                    @endif
                </dl>
                @if ($user->isAdmin())
                    <a href="{{ route('schedule.edit', $order) }}" class="btn-secondary">Reallocate schedule</a>
                @endif
            </section>

            <section class="card p-6 flex flex-col gap-4">
                <h2 class="font-headline text-title-lg text-on-surface">Reserved materials</h2>
                @forelse ($order->materials as $line)
                    <div class="flex items-center justify-between gap-3">
                        <div class="flex flex-col">
                            <span class="font-label text-label-lg text-on-surface">{{ $line->material->name }}</span>
                            <span class="font-mono text-body-sm text-on-surface-variant">{{ $line->material->sku }}</span>
                        </div>
                        <div class="flex flex-col items-end">
                            <span class="font-mono text-mono-md tabular-nums whitespace-nowrap">{{ $line->material->formatQty($line->quantity) }}</span>
                            <span class="font-label text-label-sm {{ $line->consumed_at ? 'text-secondary' : 'text-warning' }}">{{ $line->consumed_at ? 'Consumed' : 'Reserved' }}</span>
                        </div>
                    </div>
                @empty
                    <p class="font-body text-body-md text-on-surface-variant">No materials reserved.</p>
                @endforelse
            </section>

            <section class="card p-6 flex flex-col gap-4">
                <header class="flex items-center justify-between gap-2">
                    <h2 class="font-headline text-title-lg text-on-surface">Billing</h2>
                    @if ($user->hasRole(\App\Enums\Role::Admin, \App\Enums\Role::Accountant) && $order->contract_value - $invoiced > 0.009)
                        <a href="{{ route('invoices.create', ['order' => $order->reference]) }}" class="btn-ghost">Generate invoice</a>
                    @endif
                </header>
                <div class="grid grid-cols-3 gap-3">
                    <div class="flex flex-col"><span class="font-body text-body-sm text-on-surface-variant">Invoiced</span><span class="font-mono text-mono-md tabular-nums">${{ number_format($invoiced) }}</span></div>
                    <div class="flex flex-col"><span class="font-body text-body-sm text-on-surface-variant">Paid</span><span class="font-mono text-mono-md tabular-nums text-secondary">${{ number_format($paid) }}</span></div>
                    <div class="flex flex-col"><span class="font-body text-body-sm text-on-surface-variant">Outstanding</span><span class="font-mono text-mono-md tabular-nums">${{ number_format($order->contract_value - $paid) }}</span></div>
                </div>
                @foreach ($order->invoices as $invoice)
                    <a href="{{ route('invoices.show', $invoice) }}" class="flex items-center justify-between gap-3 p-3 rounded-md bg-surface-container-low hover:bg-surface-container transition-colors duration-state-change">
                        <span class="font-mono text-mono-md">{{ $invoice->number }}</span>
                        <span class="chip {{ $invoice->statusClasses() }}">{{ $invoice->statusLabel() }}</span>
                    </a>
                @endforeach
            </section>
        </aside>
    </div>
</x-app-layout>
