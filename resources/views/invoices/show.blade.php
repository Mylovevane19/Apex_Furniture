<x-app-layout :title="'Invoice '.$invoice->number" :subtitle="$invoice->order->client->organization.' • '.$invoice->order->reference.' • '.$invoice->type->label()">
    <x-slot:actions>
        <a href="{{ route('invoices.pdf', $invoice) }}" class="btn-secondary"><i class="fa-solid fa-file-pdf text-primary" aria-hidden="true"></i> Download PDF</a>
    </x-slot:actions>

    <div class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-start">
        <section class="lg:col-span-8 flex flex-col gap-6">
            <div class="card p-6 grid grid-cols-2 md:grid-cols-4 gap-5">
                <div class="flex flex-col gap-1"><span class="font-label text-label-md text-on-surface-variant">Amount</span><span class="font-headline text-headline-sm tabular-nums">${{ number_format($invoice->amount, 2) }}</span></div>
                <div class="flex flex-col gap-1"><span class="font-label text-label-md text-on-surface-variant">Paid</span><span class="font-headline text-headline-sm tabular-nums text-secondary">${{ number_format($invoice->paid(), 2) }}</span></div>
                <div class="flex flex-col gap-1"><span class="font-label text-label-md text-on-surface-variant">Balance</span><span class="font-headline text-headline-sm tabular-nums">${{ number_format($invoice->balance(), 2) }}</span></div>
                <div class="flex flex-col gap-1"><span class="font-label text-label-md text-on-surface-variant">Status</span><span class="chip self-start {{ $invoice->statusClasses() }}">{{ $invoice->statusLabel() }}</span></div>
                <div class="col-span-2 md:col-span-4 pt-4 border-t border-outline-variant font-body text-body-md text-on-surface-variant">
                    Issued {{ $invoice->issued_on->format('M j, Y') }} by {{ $invoice->issuer?->name ?? 'Finance' }} • Due {{ $invoice->due_on->format('M j, Y') }}
                    @if ($invoice->description)<br>{{ $invoice->description }}@endif
                    <br>Order: <a href="{{ route('orders.show', $invoice->order) }}" class="text-primary hover:underline">{{ $invoice->order->reference }} — {{ $invoice->order->title }}</a>
                </div>
            </div>

            <div class="flex flex-col gap-3">
                <h2 class="font-headline text-title-lg text-on-surface">Payments received</h2>
                @if ($invoice->payments->isEmpty())
                    <x-empty-state icon="fa-hourglass-half" title="No payments yet" />
                @else
                    <div class="card overflow-x-auto">
                        <table class="w-full text-left border-collapse">
                            <thead class="bg-surface-container-low border-b border-outline-variant table-head"><tr><th>Receipt</th><th>Date</th><th>Method</th><th>Reference</th><th class="text-right">Amount</th><th></th></tr></thead>
                            <tbody class="divide-y divide-outline-variant table-body">
                                @foreach ($invoice->payments as $payment)
                                    <tr>
                                        <td class="font-mono text-mono-md">{{ $payment->receipt_number }}</td>
                                        <td class="font-body text-body-md tabular-nums">{{ $payment->paid_on->format('M j, Y') }}</td>
                                        <td class="font-body text-body-md">{{ $payment->method->label() }}</td>
                                        <td class="font-mono text-mono-md text-on-surface-variant">{{ $payment->reference ?? '—' }}</td>
                                        <td class="text-right font-mono text-mono-md tabular-nums">${{ number_format($payment->amount, 2) }}</td>
                                        <td class="text-right"><a href="{{ route('payments.receipt', $payment) }}" class="btn-ghost"><i class="fa-solid fa-receipt" aria-hidden="true"></i> Receipt</a></td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @endif
            </div>
        </section>

        @if ($canRecord && $invoice->balance() > 0)
            <aside class="lg:col-span-4 card p-6 flex flex-col gap-5">
                <header class="pb-3 border-b border-outline-variant flex flex-col gap-1">
                    <h2 class="font-headline text-title-lg text-on-surface">Record payment</h2>
                    <p class="font-body text-body-sm text-on-surface-variant">${{ number_format($invoice->balance(), 2) }} outstanding</p>
                </header>
                @include('invoices.partials.payment-form', ['invoiceNumber' => $invoice->number, 'defaultAmount' => $invoice->balance()])
            </aside>
        @endif
    </div>
</x-app-layout>
