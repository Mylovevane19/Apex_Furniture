<x-app-layout :title="$client->organization" :subtitle="collect([$client->industry, $client->contact_name, $client->email, $client->phone])->filter()->implode(' • ')">
    <x-slot:actions>
        <a href="{{ route('clients.edit', $client) }}" class="btn-secondary"><i class="fa-solid fa-pen" aria-hidden="true"></i> Edit client</a>
    </x-slot:actions>

    <section class="grid grid-cols-1 md:grid-cols-4 gap-6">
        <x-stat-card label="Lifetime contract value" :value="'$'.number_format($lifetimeValue)" icon="fa-handshake" :note="$client->orders->count().' orders'" />
        <x-stat-card label="Paid to date" :value="'$'.number_format($paid)" icon="fa-circle-check" icon-class="text-secondary" />
        <x-stat-card label="Outstanding invoices" :value="'$'.number_format($outstanding)" icon="fa-clock" icon-class="text-warning" />
        <x-stat-card label="Portal access" :value="$client->users->isEmpty() ? 'None' : 'Active'" icon="fa-key" :note="$client->users->pluck('email')->implode(', ') ?: 'Edit the client to create a login'" />
    </section>

    @if ($client->notes)
        <p class="card p-5 font-body text-body-md text-on-surface-variant whitespace-pre-line">{{ $client->notes }}</p>
    @endif

    <section class="flex flex-col gap-3">
        <div class="flex items-center justify-between">
            <h2 class="font-headline text-title-lg text-on-surface">Orders</h2>
            <a href="{{ route('orders.create', ['client' => $client->id]) }}" class="btn-ghost"><i class="fa-solid fa-plus" aria-hidden="true"></i> New order for this client</a>
        </div>
        <div class="card overflow-x-auto">
            <table class="w-full text-left border-collapse">
                <thead class="bg-surface-container-low border-b border-outline-variant table-head"><tr><th>Order</th><th>Piece</th><th>Line</th><th>Stage</th><th>Due</th><th class="text-right">Value</th></tr></thead>
                <tbody class="divide-y divide-outline-variant table-body">
                    @forelse ($client->orders->sortByDesc('created_at') as $order)
                        <tr>
                            <td><a href="{{ route('orders.show', $order) }}" class="font-mono text-mono-md text-primary hover:underline">{{ $order->reference }}</a></td>
                            <td class="font-body text-body-md">{{ $order->title }}</td>
                            <td class="font-body text-body-md text-on-surface-variant">{{ $order->productLine->name }}</td>
                            <td><x-stage-badge :stage="$order->stage" size="sm" /></td>
                            <td class="font-body text-body-md tabular-nums">{{ $order->requested_delivery_date->format('M j, Y') }}</td>
                            <td class="text-right font-mono text-mono-md tabular-nums">${{ number_format($order->contract_value) }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="6" class="text-center py-8 text-on-surface-variant">No orders yet.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </section>

    <section class="flex flex-col gap-3">
        <h2 class="font-headline text-title-lg text-on-surface">Invoices</h2>
        <div class="card overflow-x-auto">
            <table class="w-full text-left border-collapse">
                <thead class="bg-surface-container-low border-b border-outline-variant table-head"><tr><th>Invoice</th><th>Order</th><th class="text-right">Total</th><th class="text-right">Paid</th><th>Status</th></tr></thead>
                <tbody class="divide-y divide-outline-variant table-body">
                    @forelse ($invoices as $invoice)
                        <tr>
                            <td><a href="{{ route('invoices.show', $invoice) }}" class="font-mono text-mono-md text-primary hover:underline">{{ $invoice->number }}</a></td>
                            <td class="font-mono text-mono-md">{{ $invoice->order->reference }}</td>
                            <td class="text-right font-mono text-mono-md tabular-nums">${{ number_format($invoice->amount) }}</td>
                            <td class="text-right font-mono text-mono-md tabular-nums">${{ number_format($invoice->paid()) }}</td>
                            <td><span class="chip {{ $invoice->statusClasses() }}">{{ $invoice->statusLabel() }}</span></td>
                        </tr>
                    @empty
                        <tr><td colspan="5" class="text-center py-8 text-on-surface-variant">No invoices yet.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </section>
</x-app-layout>
