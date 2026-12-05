<x-app-layout title="Sales & order intake" subtitle="Track every commercial order from intake through delivery">
    <div class="flex flex-wrap items-end justify-between gap-4">
        <div class="flex flex-wrap items-center gap-2">
            <a href="{{ route('orders.index', array_filter(['q' => $filters['q'] ?? null])) }}"
               class="px-4 py-2 rounded-full font-label text-label-md tabular-nums {{ empty($filters['stage']) ? 'bg-primary text-on-primary' : 'bg-surface-container-lowest border border-outline-variant text-on-surface hover:bg-surface-container-low' }}">
                All orders ({{ $stageCounts->sum() }})
            </a>
            @foreach (\App\Enums\OrderStage::cases() as $stage)
                <a href="{{ route('orders.index', array_filter(['stage' => $stage->value, 'q' => $filters['q'] ?? null])) }}"
                   class="px-4 py-2 rounded-full font-label text-label-md tabular-nums {{ ($filters['stage'] ?? null) === $stage->value ? 'bg-primary text-on-primary' : 'bg-surface-container-lowest border border-outline-variant text-on-surface hover:bg-surface-container-low' }}">
                    {{ $stage->label() }} ({{ $stageCounts[$stage->value] ?? 0 }})
                </a>
            @endforeach
        </div>
        <form method="GET" class="w-full md:w-80">
            @if (! empty($filters['stage']))<input type="hidden" name="stage" value="{{ $filters['stage'] }}">@endif
            <label class="flex flex-col gap-1.5">
                <span class="sr-only">Search orders</span>
                <div class="relative flex items-center">
                    <i class="fa-solid fa-magnifying-glass absolute left-3 text-on-surface-variant pointer-events-none" aria-hidden="true"></i>
                    <input type="search" name="q" value="{{ $filters['q'] ?? '' }}" placeholder="APX-2026 or client…" class="field pl-10">
                </div>
            </label>
        </form>
    </div>

    @if ($orders->isEmpty())
        <x-empty-state icon="fa-file-circle-plus" title="No orders match" body="Adjust the filters, or create a new commercial order." />
    @else
        <div class="card overflow-x-auto">
            <table class="w-full text-left border-collapse">
                <thead class="bg-surface-container-low border-b border-outline-variant table-head">
                    <tr><th>Order ID</th><th>Client &amp; piece</th><th>Product line</th><th>Bay</th><th>Stage</th><th>Due</th><th class="text-right">Value</th></tr>
                </thead>
                <tbody class="divide-y divide-outline-variant table-body">
                    @foreach ($orders as $order)
                        <tr class="hover:bg-surface-container-low transition-colors duration-state-change">
                            <td class="whitespace-nowrap"><a href="{{ route('orders.show', $order) }}" class="font-mono text-mono-md text-primary tabular-nums hover:underline">{{ $order->reference }}</a></td>
                            <td>
                                <div class="flex flex-col">
                                    <span class="font-body text-body-md text-on-surface">{{ $order->title }}</span>
                                    <span class="font-body text-body-sm text-on-surface-variant">{{ $order->client->organization }} • {{ $order->quantity }} unit{{ $order->quantity > 1 ? 's' : '' }}</span>
                                </div>
                            </td>
                            <td><span class="font-body text-body-md text-on-surface-variant">{{ $order->productLine->name }}</span></td>
                            <td class="whitespace-nowrap"><span class="font-mono text-mono-md text-on-surface-variant">{{ $order->schedule ? 'Bay '.$order->schedule->bay->code : '—' }}</span></td>
                            <td class="whitespace-nowrap"><x-stage-badge :stage="$order->stage" /></td>
                            <td class="whitespace-nowrap"><span class="font-body text-body-md tabular-nums {{ $order->isOverdue() ? 'text-error font-semibold' : 'text-on-surface-variant' }}">{{ $order->requested_delivery_date->format('M d, Y') }}</span></td>
                            <td class="text-right whitespace-nowrap"><span class="font-mono text-mono-md text-on-surface tabular-nums">${{ number_format($order->contract_value) }}</span></td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
        {{ $orders->links() }}
    @endif
</x-app-layout>
