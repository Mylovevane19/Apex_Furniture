<x-app-layout title="Clients, product lines & staff" subtitle="Configure catalogue categories, corporate client records, and employee profiles">
    <section class="flex flex-col gap-4">
        <div class="flex items-center justify-between gap-4">
            <h2 class="font-headline text-title-lg text-on-surface">Configured product lines</h2>
            <a href="{{ route('product-lines.create') }}" class="btn-secondary"><i class="fa-solid fa-sliders" aria-hidden="true"></i> Add product category</a>
        </div>
        <div class="grid grid-cols-1 md:grid-cols-2 xl:grid-cols-4 gap-6 items-stretch">
            @foreach ($productLines as $line)
                <a href="{{ route('product-lines.edit', $line) }}" class="card p-6 flex flex-col justify-between gap-3 h-full hover:border-primary transition-colors duration-state-change {{ $line->is_active ? '' : 'opacity-60' }}">
                    <header class="flex items-center justify-between gap-2">
                        <h3 class="font-headline text-title-md text-on-surface">{{ $line->name }}</h3>
                        <i class="fa-solid {{ $line->icon }} text-primary" aria-hidden="true"></i>
                    </header>
                    <p class="font-body text-body-sm text-on-surface-variant tabular-nums">
                        {{ $line->active_skus }} active SKUs • Avg. {{ $line->avg_workshop_days }} workshop days • {{ $line->orders_count }} orders
                        @unless ($line->is_active) • <span class="text-error">Inactive</span>@endunless
                    </p>
                </a>
            @endforeach
        </div>
    </section>

    <div class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-start">
        <section class="lg:col-span-7 flex flex-col gap-4">
            <div class="flex items-center justify-between gap-4">
                <h2 class="font-headline text-title-lg text-on-surface">Corporate client directory</h2>
                <a href="{{ route('clients.create') }}" class="btn-primary"><i class="fa-solid fa-user-plus" aria-hidden="true"></i> Register client</a>
            </div>
            <div class="card overflow-x-auto">
                <table class="w-full text-left border-collapse">
                    <thead class="bg-surface-container-low border-b border-outline-variant table-head">
                        <tr><th>Organization</th><th>Primary contact</th><th class="text-right">Orders</th><th class="text-right">LTV</th></tr>
                    </thead>
                    <tbody class="divide-y divide-outline-variant table-body">
                        @foreach ($clients as $client)
                            <tr class="hover:bg-surface-container-low transition-colors duration-state-change">
                                <td><a href="{{ route('clients.show', $client) }}" class="font-body text-body-md text-on-surface font-semibold hover:text-primary">{{ $client->organization }}</a>
                                    @if ($client->industry)<span class="block font-body text-body-sm text-on-surface-variant">{{ $client->industry }}</span>@endif</td>
                                <td><span class="font-body text-body-md text-on-surface-variant">{{ $client->contact_name }}</span><span class="block font-body text-body-sm text-on-surface-variant">{{ $client->email }}</span></td>
                                <td class="text-right font-mono text-mono-md tabular-nums">{{ $client->orders_count }}</td>
                                <td class="text-right font-mono text-mono-md tabular-nums">${{ number_format($client->orders_sum_contract_value ?? 0) }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </section>

        <section class="lg:col-span-5 card p-6 flex flex-col gap-4">
            <header class="flex items-center justify-between gap-2 pb-3 border-b border-outline-variant">
                <h2 class="font-headline text-title-lg text-on-surface">Employee profiles</h2>
                <div class="flex items-center gap-2">
                    <span class="font-label text-label-md text-on-surface-variant">{{ $activeStaff }} active</span>
                    <a href="{{ route('staff.create') }}" class="btn-ghost"><i class="fa-solid fa-plus" aria-hidden="true"></i> Add</a>
                </div>
            </header>
            <div class="flex flex-col gap-1">
                @foreach ($staff as $member)
                    <a href="{{ route('staff.edit', $member) }}" class="flex items-center justify-between gap-3 p-2 -mx-2 rounded-md hover:bg-surface-container-low transition-colors duration-state-change {{ $member->is_active ? '' : 'opacity-60' }}">
                        <div class="flex items-center gap-3 min-w-0">
                            <x-avatar :user="$member" />
                            <div class="flex flex-col min-w-0">
                                <span class="font-label text-label-lg text-on-surface truncate">{{ $member->name }}</span>
                                <span class="font-body text-body-sm text-on-surface-variant truncate">{{ $member->job_title }}@if ($bays->has($member->id)) • Bay {{ $bays[$member->id]->code }}@endif @unless ($member->is_active) • Inactive @endunless</span>
                            </div>
                        </div>
                        <span class="chip {{ $member->role->chipClasses() }}">{{ $member->role->department() }}</span>
                    </a>
                @endforeach
            </div>
        </section>
    </div>
</x-app-layout>
