<x-portal-layout title="Your custom orders" :client="$client">
    <section class="flex flex-col gap-1">
        <h1 class="font-headline text-headline-lg-mobile md:text-headline-lg text-on-surface">Your custom orders</h1>
        <p class="font-body text-body-md text-on-surface-variant">Track workshop progress, download approved specs, and view payment receipts.</p>
    </section>

    <div class="grid grid-cols-1 md:grid-cols-12 gap-6 items-start">
        <div class="md:col-span-7 flex flex-col gap-6">
            @php
                [$active, $past] = $orders->partition(fn ($o) => $o->stage !== \App\Enums\OrderStage::Delivered);
            @endphp
            @forelse ($active as $order)
                @php
                    $step = $order->stage->step();
                    $revision = $order->latestRevision;
                @endphp
                <article class="card p-5 flex flex-col gap-4">
                    <header class="flex items-start justify-between gap-3">
                        <div class="flex flex-col gap-0.5">
                            <span class="font-mono text-mono-md text-primary tabular-nums">{{ $order->reference }}</span>
                            <h2 class="font-headline text-title-lg text-on-surface">{{ $order->title }}</h2>
                        </div>
                        <x-stage-badge :stage="$order->stage" />
                    </header>

                    <div class="flex flex-col gap-2">
                        <div class="grid grid-cols-4 gap-1.5" aria-hidden="true">
                            @for ($i = 1; $i <= 4; $i++)
                                <div class="h-2 rounded-full {{ $i < $step || $order->stage === \App\Enums\OrderStage::Delivered ? 'bg-secondary' : ($i === $step ? 'bg-primary' : 'bg-surface-container-high') }}"></div>
                            @endfor
                        </div>
                        <div class="flex items-center justify-between">
                            <span class="font-body text-body-sm text-on-surface-variant">
                                @if ($order->stage === \App\Enums\OrderStage::Delivered)
                                    Delivered {{ $order->delivered_at?->format('M j, Y') }}
                                @elseif ($step === 0)
                                    Design in progress
                                @else
                                    Stage {{ $step }} of 4 • {{ $order->stage->label() }}
                                @endif
                            </span>
                            <span class="font-body text-body-sm text-on-surface tabular-nums">Est. {{ $order->requested_delivery_date->format('M j') }}</span>
                        </div>
                    </div>

                    @if ($revision?->isPreviewable())
                        <a href="{{ route('portal.order', $order) }}" class="rounded-md overflow-hidden border border-outline-variant block">
                            <img src="{{ route('revisions.file', $revision) }}" alt="Approved Rev {{ $revision->revision }} blueprint for {{ $order->title }}" class="w-full aspect-[16/9] object-cover">
                        </a>
                    @endif

                    <footer class="pt-2 flex flex-col sm:flex-row gap-2">
                        @if ($revision)
                            <a href="{{ route('orders.spec', $order) }}" class="btn-primary w-full py-3 flex-1">
                                <i class="fa-solid fa-download text-title-md" aria-hidden="true"></i>
                                Download design specs (Rev {{ $revision->revision }})
                            </a>
                        @endif
                        <a href="{{ route('portal.order', $order) }}" class="btn-secondary w-full sm:w-auto py-3">View details</a>
                    </footer>
                </article>
            @empty
                <x-empty-state icon="fa-couch" title="No orders in progress" body="Your Apex sales manager will set up your next commission — it will appear here with live workshop progress." />
            @endforelse

            @if ($past->isNotEmpty())
                <section class="flex flex-col gap-3">
                    <h2 class="font-headline text-title-md text-on-surface">Delivered orders</h2>
                    <div class="card divide-y divide-outline-variant">
                        @foreach ($past as $order)
                            <a href="{{ route('portal.order', $order) }}" class="p-4 flex items-center justify-between gap-3 hover:bg-surface-container-low transition-colors duration-state-change">
                                <div class="flex flex-col gap-0.5 min-w-0">
                                    <span class="font-body text-body-md text-on-surface truncate">{{ $order->title }}</span>
                                    <span class="font-body text-body-sm text-on-surface-variant"><span class="font-mono">{{ $order->reference }}</span> • Delivered {{ $order->delivered_at?->format('M j, Y') }}</span>
                                </div>
                                <i class="fa-solid fa-chevron-right text-on-surface-variant" aria-hidden="true"></i>
                            </a>
                        @endforeach
                    </div>
                </section>
            @endif
        </div>

        <div class="md:col-span-5 flex flex-col gap-6 md:sticky md:top-24">
            <section class="bg-surface-container-low border border-outline-variant rounded-lg p-5 flex flex-col gap-4">
                <h2 class="font-headline text-title-md text-on-surface">Payment summary</h2>
                <div class="grid grid-cols-2 gap-4">
                    <div class="flex flex-col gap-0.5">
                        <span class="font-body text-body-sm text-on-surface-variant">Paid to date</span>
                        <span class="font-headline text-headline-sm text-secondary tabular-nums">${{ number_format($paidTotal) }}</span>
                    </div>
                    <div class="flex flex-col gap-0.5">
                        <span class="font-body text-body-sm text-on-surface-variant">Balance on contracts</span>
                        <span class="font-headline text-headline-sm text-on-surface tabular-nums">${{ number_format(max(0, $contractTotal - $paidTotal)) }}</span>
                    </div>
                </div>
            </section>

            <section class="flex flex-col gap-3">
                <h2 class="font-headline text-title-md text-on-surface">Invoice history @if ($invoices->count() > 6)<span class="font-body text-body-sm text-on-surface-variant">— latest 6 of {{ $invoices->count() }}; all are on each order's page</span>@endif</h2>
                <div class="card divide-y divide-outline-variant">
                    @forelse ($invoices->take(6) as $invoice)
                        <div class="p-4 flex items-center justify-between gap-3">
                            <div class="flex flex-col gap-0.5">
                                <span class="font-mono text-mono-md text-on-surface tabular-nums">{{ $invoice->number }}</span>
                                <span class="font-body text-body-sm text-on-surface-variant tabular-nums">{{ $invoice->issued_on->format('M d, Y') }} • {{ $invoice->type->label() }}</span>
                            </div>
                            <div class="flex items-center gap-3">
                                <span class="font-mono text-mono-md text-on-surface tabular-nums">${{ number_format($invoice->amount) }}</span>
                                <span role="status" class="inline-flex items-center px-2.5 py-0.5 rounded-full {{ $invoice->statusClasses() }}"><span class="font-label text-label-md">{{ $invoice->status() === 'paid' ? 'Paid' : $invoice->statusLabel() }}</span></span>
                                <a href="{{ route('invoices.pdf', $invoice) }}" class="text-on-surface-variant hover:text-primary" aria-label="Download {{ $invoice->number }}" title="Download PDF"><i class="fa-solid fa-file-arrow-down" aria-hidden="true"></i></a>
                            </div>
                        </div>
                    @empty
                        <p class="p-4 font-body text-body-md text-on-surface-variant">No invoices yet.</p>
                    @endforelse
                </div>
            </section>

            <section class="flex flex-col gap-3">
                <h2 class="font-headline text-title-md text-on-surface">Payment receipts @if ($payments->count() > 6)<span class="font-body text-body-sm text-on-surface-variant">— latest 6 of {{ $payments->count() }}</span>@endif</h2>
                <div class="card divide-y divide-outline-variant">
                    @forelse ($payments->take(6) as $payment)
                        <a href="{{ route('payments.receipt', $payment) }}" class="p-4 flex items-center justify-between gap-3 hover:bg-surface-container-low transition-colors duration-state-change">
                            <div class="flex flex-col gap-0.5">
                                <span class="font-mono text-mono-md text-on-surface">{{ $payment->receipt_number }}</span>
                                <span class="font-body text-body-sm text-on-surface-variant">{{ $payment->paid_on->format('M d, Y') }} • {{ $payment->method->label() }} • {{ $payment->invoice->number }}</span>
                            </div>
                            <div class="flex items-center gap-3">
                                <span class="font-mono text-mono-md tabular-nums">${{ number_format($payment->amount) }}</span>
                                <i class="fa-solid fa-receipt text-primary" aria-hidden="true"></i>
                            </div>
                        </a>
                    @empty
                        <p class="p-4 font-body text-body-md text-on-surface-variant">No payments recorded yet.</p>
                    @endforelse
                </div>
            </section>
        </div>
    </div>
</x-portal-layout>
