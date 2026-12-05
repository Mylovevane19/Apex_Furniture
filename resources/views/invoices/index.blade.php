<x-app-layout title="Invoices & payment ledger" subtitle="Generate milestone invoices, track partial deposits, and post client payments">
    <section aria-label="Billing summary" class="grid grid-cols-1 md:grid-cols-3 gap-6 items-stretch">
        <x-stat-card label="Collected this month" :value="'$'.number_format($collected)" icon="fa-circle-check"
                     :note="'Payments on '.$collectedCount.' invoices from '.$collectedClients.' clients'" />
        <x-stat-card label="Partial deposits held" :value="'$'.number_format($depositsHeld)" icon="fa-coins" icon-class="text-secondary"
                     :note="$depositOrders.' active orders in the workshop'" />
        <x-stat-card label="Outstanding balance due" :value="'$'.number_format($outstandingAmount)" icon="fa-clock" icon-class="text-warning"
                     :note="$outstandingCount.' invoices awaiting settlement'" />
    </section>

    <div class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-start">
        <section class="lg:col-span-8 flex flex-col gap-4">
            <div class="flex flex-wrap items-center justify-between gap-4">
                <h2 class="font-headline text-title-lg text-on-surface">Client invoices</h2>
                <div class="flex flex-wrap items-center gap-2">
                    @foreach (['' => 'All', 'open' => 'Awaiting', 'partial' => 'Balance due', 'overdue' => 'Overdue', 'paid' => 'Paid'] as $key => $label)
                        <a href="{{ route('invoices.index', array_filter(['status' => $key])) }}" class="px-3 py-1.5 rounded-full font-label text-label-md {{ (string) $activeStatus === $key ? 'bg-primary text-on-primary' : 'bg-surface-container-lowest border border-outline-variant text-on-surface hover:bg-surface-container-low' }}">{{ $label }}</a>
                    @endforeach
                    <a href="{{ route('invoices.create') }}" class="btn-primary ml-2"><i class="fa-solid fa-file-invoice-dollar" aria-hidden="true"></i> Generate new invoice</a>
                </div>
            </div>

            @if ($invoices->isEmpty())
                <x-empty-state icon="fa-file-invoice" title="No invoices here" body="Generate a deposit invoice once an order is confirmed." />
            @else
                <div class="card overflow-x-auto">
                    <table class="w-full text-left border-collapse">
                        <thead class="bg-surface-container-low border-b border-outline-variant table-head">
                            <tr><th>Invoice</th><th>Client &amp; order</th><th class="text-right">Total</th><th class="text-right">Paid</th><th>Status</th></tr>
                        </thead>
                        <tbody class="divide-y divide-outline-variant table-body">
                            @foreach ($invoices as $invoice)
                                <tr class="hover:bg-surface-container-low transition-colors duration-state-change">
                                    <td class="whitespace-nowrap">
                                        <a href="{{ route('invoices.show', $invoice) }}" class="font-mono text-mono-md text-primary hover:underline">{{ $invoice->number }}</a>
                                        <a href="{{ route('invoices.pdf', $invoice) }}" class="ml-1.5 text-on-surface-variant hover:text-primary" aria-label="Download {{ $invoice->number }} PDF" title="Download PDF"><i class="fa-solid fa-file-pdf" aria-hidden="true"></i></a>
                                        <span class="block font-body text-body-sm text-on-surface-variant">{{ $invoice->type->label() }} • due {{ $invoice->due_on->format('M j') }}</span>
                                    </td>
                                    <td class="min-w-48">
                                        <span class="block font-body text-body-md text-on-surface">{{ $invoice->order->client->organization }}</span>
                                        <span class="block font-mono text-body-sm text-on-surface-variant">{{ $invoice->order->reference }}</span>
                                    </td>
                                    <td class="text-right whitespace-nowrap font-mono text-mono-md tabular-nums">${{ number_format($invoice->amount) }}</td>
                                    <td class="text-right whitespace-nowrap font-mono text-mono-md tabular-nums">${{ number_format($invoice->paid()) }}</td>
                                    <td class="whitespace-nowrap"><span role="status" class="chip {{ $invoice->statusClasses() }}">{{ $invoice->statusLabel() }}</span></td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
                {{ $invoices->links() }}
            @endif
        </section>

        <aside class="lg:col-span-4 card p-6 flex flex-col gap-5">
            <header class="pb-3 border-b border-outline-variant flex flex-col gap-1">
                <h2 class="font-headline text-title-lg text-on-surface">Record payment</h2>
                <p class="font-body text-body-sm text-on-surface-variant">Post wire, ACH, or corporate check receipts</p>
            </header>
            @include('invoices.partials.payment-form', ['invoiceNumber' => old('invoice_number', $selectedInvoice ?? $openInvoices->first()?->number), 'openInvoices' => $openInvoices])
        </aside>
    </div>
</x-app-layout>
