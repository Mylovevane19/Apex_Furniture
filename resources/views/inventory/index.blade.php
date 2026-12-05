<x-app-layout title="Inventory & material stock" subtitle="Free stock = on hand minus quantities reserved by active orders. Reservations are consumed when production starts.">
    <section aria-label="Inventory health summary" class="grid grid-cols-1 md:grid-cols-3 gap-6 items-stretch">
        <x-stat-card label="Kiln-dried timber stock" :value="number_format($timberOnHand).' bd ft'" icon="fa-tree"
                     :note="number_format($timberReserved).' bd ft reserved for active orders'" />
        <x-stat-card label="Reorder alerts" :value="$alerts->count().' '.\Illuminate\Support\Str::plural('item', $alerts->count())" icon="fa-triangle-exclamation" :icon-class="$alerts->isEmpty() ? 'text-secondary' : 'text-error'"
                     :note="$alerts->isEmpty() ? 'All materials above reorder level' : $alerts->pluck('name')->take(2)->implode(' & ').($alerts->count() > 2 ? ' + more' : '').' below threshold'" />
        <x-stat-card label="Stock on hand value" :value="'$'.number_format($stockValue)" icon="fa-coins" icon-class="text-secondary"
                     :note="$skuCount.' SKUs tracked across '.count(\App\Models\Material::CATEGORIES).' categories'" />
    </section>

    <section class="flex flex-col gap-4">
        <div class="flex flex-wrap items-end justify-between gap-4">
            <form method="GET" class="flex flex-wrap items-end gap-3">
                <label class="flex flex-col gap-1.5 w-full md:w-80">
                    <span class="field-label">Search materials or SKU</span>
                    <div class="relative flex items-center">
                        <i class="fa-solid fa-magnifying-glass absolute left-3 text-on-surface-variant pointer-events-none" aria-hidden="true"></i>
                        <input type="search" name="q" value="{{ $filters['q'] ?? '' }}" placeholder="MAT-WNT or brass…" class="field pl-10">
                    </div>
                </label>
                <label class="flex flex-col gap-1.5">
                    <span class="field-label">Category</span>
                    <select name="category" class="field" onchange="this.form.submit()">
                        <option value="">All categories</option>
                        @foreach (\App\Models\Material::CATEGORIES as $category)
                            <option @selected(($filters['category'] ?? null) === $category)>{{ $category }}</option>
                        @endforeach
                    </select>
                </label>
            </form>
            <div class="flex items-center gap-3">
                <a href="{{ route('materials.export') }}" class="btn-secondary"><i class="fa-solid fa-file-export" aria-hidden="true"></i> Export stock sheet</a>
                @if (auth()->user()->isAdmin())
                    <a href="{{ route('materials.create') }}" class="btn-primary"><i class="fa-solid fa-cart-plus" aria-hidden="true"></i> Add material</a>
                @endif
            </div>
        </div>

        @if ($materials->isEmpty())
            <x-empty-state icon="fa-boxes-stacked" title="No materials found" body="Try a different search or category." />
        @else
            <div class="card overflow-x-auto">
                <table class="w-full text-left border-collapse">
                    <thead class="bg-surface-container-low border-b border-outline-variant table-head">
                        <tr><th>SKU</th><th>Material &amp; spec</th><th>Category</th><th class="text-right">On hand</th><th class="text-right">Reserved</th><th class="text-right">Free</th><th>Status</th>@if (auth()->user()->isAdmin())<th class="text-right">Receive stock</th>@endif</tr>
                    </thead>
                    <tbody class="divide-y divide-outline-variant table-body">
                        @foreach ($materials as $material)
                            <tr class="hover:bg-surface-container-low transition-colors duration-state-change">
                                <td class="whitespace-nowrap">
                                    @if (auth()->user()->isAdmin())
                                        <a href="{{ route('materials.edit', $material) }}" class="font-mono text-mono-md text-primary hover:underline">{{ $material->sku }}</a>
                                    @else
                                        <span class="font-mono text-mono-md">{{ $material->sku }}</span>
                                    @endif
                                </td>
                                <td><span class="font-body text-body-md text-on-surface">{{ $material->name }}</span></td>
                                <td><span class="font-body text-body-md text-on-surface-variant">{{ $material->category }}</span></td>
                                <td class="text-right whitespace-nowrap font-mono text-mono-md tabular-nums">{{ $material->formatQty($material->on_hand) }}</td>
                                <td class="text-right whitespace-nowrap font-mono text-mono-md tabular-nums text-on-surface-variant">{{ $material->formatQty($material->reserved()) }}</td>
                                <td class="text-right whitespace-nowrap font-mono text-mono-md tabular-nums {{ $material->available() < 0 ? 'text-error' : '' }}">{{ $material->formatQty($material->available()) }}</td>
                                <td class="whitespace-nowrap"><span role="status" class="chip {{ $material->statusClasses() }}">{{ $material->statusLabel() }}</span></td>
                                @if (auth()->user()->isAdmin())
                                    <td class="text-right">
                                        <form method="POST" action="{{ route('materials.restock', $material) }}" class="inline-flex items-center gap-2 justify-end">
                                            @csrf
                                            <input type="number" name="quantity" step="0.01" min="0.01" required placeholder="Qty" aria-label="Quantity received for {{ $material->sku }}" class="field w-24 py-1.5 tabular-nums">
                                            <button type="submit" class="btn-icon w-9 h-9" aria-label="Receive stock for {{ $material->sku }}" title="Receive stock"><i class="fa-solid fa-truck-ramp-box text-secondary" aria-hidden="true"></i></button>
                                        </form>
                                    </td>
                                @endif
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </section>
</x-app-layout>
