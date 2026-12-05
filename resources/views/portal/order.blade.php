@php $revision = $order->revisions->first(); @endphp
<x-portal-layout :title="$order->reference" :client="$client">
    <a href="{{ route('portal.index') }}" class="inline-flex items-center gap-2 self-start font-label text-label-md text-on-surface-variant hover:text-on-surface">
        <i class="fa-solid fa-arrow-left" aria-hidden="true"></i> All orders
    </a>

    <section class="flex flex-wrap items-start justify-between gap-3">
        <div class="flex flex-col gap-1">
            <span class="font-mono text-mono-md text-primary">{{ $order->reference }} • {{ $order->productLine->name }}</span>
            <h1 class="font-headline text-headline-lg-mobile md:text-headline-lg text-on-surface">{{ $order->title }}</h1>
        </div>
        <x-stage-badge :stage="$order->stage" />
    </section>

    <section class="card p-5 flex flex-col gap-4">
        <h2 class="font-headline text-title-md text-on-surface">Workshop progress</h2>
        <ol class="grid grid-cols-1 sm:grid-cols-4 gap-3">
            @foreach (\App\Enums\OrderStage::workshopStages() as $stage)
                @php $state = $order->stage->step() > $stage->step() || $order->stage === \App\Enums\OrderStage::Delivered ? 'done' : ($order->stage === $stage ? 'current' : 'todo'); @endphp
                <li class="flex sm:flex-col gap-2 items-center sm:items-start">
                    <div class="h-2 w-16 sm:w-full rounded-full {{ ['done' => 'bg-secondary', 'current' => 'bg-primary', 'todo' => 'bg-surface-container-high'][$state] }}"></div>
                    <span class="font-label text-label-md {{ $state === 'todo' ? 'text-on-surface-variant' : 'text-on-surface' }}">{{ $loop->iteration }}. {{ $stage->label() }}</span>
                </li>
            @endforeach
        </ol>
        <p class="font-body text-body-sm text-on-surface-variant">Requested delivery {{ $order->requested_delivery_date->format('M j, Y') }} • {{ $order->quantity }} unit{{ $order->quantity > 1 ? 's' : '' }}</p>
        @if ($order->stageUpdates->isNotEmpty())
            <ul class="flex flex-col gap-1 pt-3 border-t border-outline-variant">
                @foreach ($order->stageUpdates->take(5) as $update)
                    <li class="font-body text-body-sm text-on-surface-variant"><span class="tabular-nums">{{ $update->created_at->format('M j') }}</span> — {{ $update->to_stage->label() }}</li>
                @endforeach
            </ul>
        @endif
    </section>

    <section class="card p-5 flex flex-col gap-4">
        <header class="flex flex-wrap items-center justify-between gap-3">
            <h2 class="font-headline text-title-md text-on-surface">Design specifications</h2>
            @if ($revision)
                <a href="{{ route('orders.spec', $order) }}" class="btn-primary"><i class="fa-solid fa-download" aria-hidden="true"></i> Download spec PDF (Rev {{ $revision->revision }})</a>
            @endif
        </header>
        @if ($revision?->isPreviewable())
            <img src="{{ route('revisions.file', $revision) }}" alt="Blueprint revision {{ $revision->revision }}" class="w-full aspect-[16/9] object-cover rounded-md border border-outline-variant">
        @endif
        @if ($revision)
            <dl class="grid grid-cols-1 sm:grid-cols-3 gap-4 p-4 rounded-md bg-surface-container-low">
                <div><dt class="font-label text-label-md text-on-surface-variant">Dimensions</dt><dd class="font-mono text-mono-md">{{ $revision->dimensions ?? '—' }}</dd></div>
                <div><dt class="font-label text-label-md text-on-surface-variant">Joinery &amp; finish</dt><dd class="font-body text-body-md">{{ $revision->joinery_finish ?? '—' }}</dd></div>
                <div><dt class="font-label text-label-md text-on-surface-variant">Hardware</dt><dd class="font-body text-body-md">{{ $revision->hardware ?? '—' }}</dd></div>
            </dl>
        @endif
        <p class="font-body text-body-md text-on-surface-variant whitespace-pre-line">{{ $order->specifications }}</p>
        @foreach ($order->revisions as $rev)
            <div class="flex items-center justify-between gap-4 py-2 border-t border-outline-variant">
                <span class="font-body text-body-md"><strong class="font-mono">Rev {{ $rev->revision }}:</strong> {{ $rev->summary }}</span>
                @if ($rev->file_path)
                    <a href="{{ route('revisions.file', [$rev, 'download' => 1]) }}" class="text-primary shrink-0" aria-label="Download revision {{ $rev->revision }}"><i class="fa-solid fa-download" aria-hidden="true"></i></a>
                @endif
            </div>
        @endforeach
    </section>

    <section class="flex flex-col gap-3">
        <h2 class="font-headline text-title-md text-on-surface">Invoices &amp; receipts</h2>
        <div class="card divide-y divide-outline-variant">
            @forelse ($order->invoices as $invoice)
                <div class="p-4 flex flex-col gap-2">
                    <div class="flex items-center justify-between gap-3">
                        <div class="flex flex-col">
                            <span class="font-mono text-mono-md">{{ $invoice->number }}</span>
                            <span class="font-body text-body-sm text-on-surface-variant">{{ $invoice->type->label() }} • due {{ $invoice->due_on->format('M j, Y') }}</span>
                        </div>
                        <div class="flex items-center gap-3">
                            <span class="font-mono text-mono-md tabular-nums">${{ number_format($invoice->amount) }}</span>
                            <span class="chip {{ $invoice->statusClasses() }}">{{ $invoice->statusLabel() }}</span>
                            <a href="{{ route('invoices.pdf', $invoice) }}" class="text-on-surface-variant hover:text-primary" aria-label="Download invoice"><i class="fa-solid fa-file-arrow-down" aria-hidden="true"></i></a>
                        </div>
                    </div>
                    @foreach ($invoice->payments as $payment)
                        <a href="{{ route('payments.receipt', $payment) }}" class="ml-4 flex items-center justify-between gap-3 font-body text-body-sm text-on-surface-variant hover:text-primary">
                            <span><i class="fa-solid fa-receipt mr-1.5" aria-hidden="true"></i>{{ $payment->receipt_number }} • {{ $payment->paid_on->format('M j, Y') }}</span>
                            <span class="font-mono tabular-nums">${{ number_format($payment->amount, 2) }}</span>
                        </a>
                    @endforeach
                </div>
            @empty
                <p class="p-4 font-body text-body-md text-on-surface-variant">No invoices issued for this order yet.</p>
            @endforelse
        </div>
    </section>
</x-portal-layout>
