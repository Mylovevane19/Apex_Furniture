@php
    $user = auth()->user();
    $revision = $selected?->revisions->first();
@endphp
<x-app-layout title="Workshop production & blueprints" subtitle="Inspect approved CAD specifications, revision history, and update build stages">
    <div class="flex flex-wrap items-center justify-between gap-4">
        <div class="flex flex-wrap items-center gap-2">
            <a href="{{ route('workshop.index') }}" class="px-4 py-2 rounded-full font-label text-label-md tabular-nums {{ ! $activeStage ? 'bg-primary text-on-primary' : 'bg-surface-container-lowest border border-outline-variant text-on-surface hover:bg-surface-container-low' }}">All assigned ({{ $total }})</a>
            @foreach ([\App\Enums\OrderStage::DesignPending, ...\App\Enums\OrderStage::workshopStages()] as $stage)
                <a href="{{ route('workshop.index', ['stage' => $stage->value]) }}" class="px-4 py-2 rounded-full font-label text-label-md tabular-nums {{ $activeStage === $stage->value ? 'bg-primary text-on-primary' : 'bg-surface-container-lowest border border-outline-variant text-on-surface hover:bg-surface-container-low' }}">{{ $stage->label() }} ({{ $counts[$stage->value] ?? 0 }})</a>
            @endforeach
        </div>
        <div class="flex items-center gap-2.5">
            <x-avatar :user="$user" size="w-8 h-8" />
            <span class="font-label text-label-md text-on-surface-variant">{{ $user->job_title ?? $user->role->label() }}: {{ $user->name }}</span>
        </div>
    </div>

    @if ($queue->isEmpty() && ! $selected)
        <x-empty-state icon="fa-hammer" title="No assigned orders" body="Orders assigned to you by sales or the operations manager will appear here." />
    @else
        <div class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-start">
            {{-- Assigned queue --}}
            <section class="lg:col-span-4 flex flex-col gap-3" aria-label="Assigned orders">
                @forelse ($queue as $item)
                    @php $isSelected = $selected && $item->is($selected); @endphp
                    <a href="{{ route('workshop.index', array_filter(['order' => $item->reference, 'stage' => $activeStage])) }}"
                       class="card p-5 flex flex-col gap-3 transition-colors duration-state-change {{ $isSelected ? 'border-primary ring-2 ring-primary' : 'hover:border-primary' }}">
                        <header class="flex items-center justify-between gap-2">
                            <span class="font-mono text-mono-md tabular-nums {{ $isSelected ? 'text-primary' : 'text-on-surface-variant' }}">{{ $item->reference }}</span>
                            <x-stage-badge :stage="$item->stage" size="sm" />
                        </header>
                        <div class="flex flex-col gap-1">
                            <h2 class="font-headline text-title-md text-on-surface">{{ $item->title }}</h2>
                            <p class="font-body text-body-sm {{ $item->isOverdue() ? 'text-error' : 'text-on-surface-variant' }}">{{ $item->client->organization }} • Due {{ $item->requested_delivery_date->format('M d') }}@if ($item->latestRevision) • Rev {{ $item->latestRevision->revision }}@endif</p>
                        </div>
                    </a>
                @empty
                    <p class="font-body text-body-md text-on-surface-variant p-4">No orders in this stage.</p>
                @endforelse
            </section>

            {{-- Blueprint & stage inspector --}}
            @if ($selected)
                <article class="lg:col-span-8 card p-6 flex flex-col gap-6">
                    <header class="flex flex-wrap items-start justify-between gap-4 pb-4 border-b border-outline-variant">
                        <div class="flex flex-col gap-1">
                            <div class="flex items-center gap-3">
                                <h2 class="font-headline text-headline-sm text-on-surface">{{ $selected->title }}</h2>
                                @if ($revision)<span class="font-mono text-mono-md text-on-surface-variant bg-surface-container-low px-2.5 py-0.5 rounded-sm">Rev {{ $revision->revision }}</span>@endif
                            </div>
                            <p class="font-body text-body-md text-on-surface-variant">
                                {{ $selected->reference }} • Client: {{ $selected->client->organization }}
                                @if ($revision?->approved_at) • Approved by {{ $revision->approved_by_name }} on {{ $revision->approved_at->format('M j, Y') }}@endif
                            </p>
                        </div>
                        <div class="flex flex-wrap gap-2">
                            <a href="{{ route('orders.spec', $selected) }}" class="btn-secondary"><i class="fa-solid fa-file-pdf text-primary" aria-hidden="true"></i> Spec PDF</a>
                            @if ($revision?->file_path)
                                <a href="{{ route('revisions.file', [$revision, 'download' => 1]) }}" class="btn-secondary"><i class="fa-solid fa-download" aria-hidden="true"></i> Download CAD</a>
                            @endif
                        </div>
                    </header>

                    <div class="flex flex-col gap-3">
                        @if ($revision?->isPreviewable())
                            <img src="{{ route('revisions.file', $revision) }}" alt="Technical CAD blueprint of {{ $selected->title }}, revision {{ $revision->revision }}" class="w-full aspect-[16/9] object-cover rounded-md border border-outline-variant bg-tertiary">
                        @elseif (! $revision)
                            <div class="w-full aspect-[16/9] rounded-md border-2 border-dashed border-outline-variant bg-surface-container-low flex flex-col items-center justify-center gap-2 text-on-surface-variant">
                                <i class="fa-solid fa-compass-drafting text-headline-md" aria-hidden="true"></i>
                                <span class="font-body text-body-md">Awaiting the first blueprint revision</span>
                            </div>
                        @endif
                        <div class="grid grid-cols-1 md:grid-cols-3 gap-4 p-4 rounded-md bg-surface-container-low">
                            <div class="flex flex-col gap-0.5">
                                <span class="font-label text-label-md text-on-surface-variant">Dimensions (L × W × H)</span>
                                <span class="font-mono text-mono-md text-on-surface tabular-nums">{{ $revision?->dimensions ?? '—' }}</span>
                            </div>
                            <div class="flex flex-col gap-0.5">
                                <span class="font-label text-label-md text-on-surface-variant">Joinery &amp; finish</span>
                                <span class="font-body text-body-md text-on-surface">{{ $revision?->joinery_finish ?? '—' }}</span>
                            </div>
                            <div class="flex flex-col gap-0.5">
                                <span class="font-label text-label-md text-on-surface-variant">Hardware spec</span>
                                <span class="font-body text-body-md text-on-surface">{{ $revision?->hardware ?? '—' }}</span>
                            </div>
                        </div>
                    </div>

                    <div class="flex flex-col gap-2">
                        <h3 class="font-headline text-title-md text-on-surface">Client specifications</h3>
                        <p class="font-body text-body-md text-on-surface-variant whitespace-pre-line">{{ $selected->specifications }}</p>
                        <p class="font-body text-body-sm text-on-surface-variant">
                            {{ $selected->quantity }} unit{{ $selected->quantity > 1 ? 's' : '' }} • {{ $selected->estimated_hours }} workshop hrs
                            @if ($selected->schedule) • Bay {{ $selected->schedule->bay->code }}, {{ $selected->schedule->start_date->format('M j') }} – {{ $selected->schedule->end_date->format('M j') }}@endif
                            @if ($selected->materials->isNotEmpty()) • {{ $selected->materials->map(fn ($m) => $m->material->name.' ('.$m->material->formatQty($m->quantity).')')->implode(', ') }}@endif
                        </p>
                    </div>

                    <div class="flex flex-col gap-2">
                        <h3 class="font-headline text-title-md text-on-surface">Revision history</h3>
                        <div class="flex flex-col">
                            @forelse ($selected->revisions as $rev)
                                <div class="flex items-center justify-between gap-4 py-2 {{ ! $loop->last ? 'border-b border-outline-variant' : '' }}">
                                    <span class="font-body text-body-md {{ $loop->first ? 'text-on-surface' : 'text-on-surface-variant' }}"><strong class="font-mono">Rev {{ $rev->revision }}:</strong> {{ $rev->summary }}</span>
                                    <span class="font-body text-body-sm text-on-surface-variant tabular-nums shrink-0">{{ $rev->created_at->format('M d, Y') }}</span>
                                </div>
                            @empty
                                <p class="font-body text-body-md text-on-surface-variant">No revisions yet.</p>
                            @endforelse
                        </div>
                    </div>

                    @if ($canUpload)
                        <details class="rounded-md border border-outline-variant" @if ($errors->hasAny(['summary', 'blueprint']) || ! $revision) open @endif>
                            <summary class="px-4 py-3 font-label text-label-lg text-primary cursor-pointer select-none"><i class="fa-solid fa-upload mr-1.5" aria-hidden="true"></i> Upload blueprint revision {{ ($revision?->revision ?? 0) + 1 }}</summary>
                            <form method="POST" action="{{ route('revisions.store', $selected) }}" enctype="multipart/form-data" class="p-4 pt-1 grid grid-cols-1 md:grid-cols-2 gap-4">
                                @csrf
                                <label class="flex flex-col gap-1.5 md:col-span-2">
                                    <span class="field-label">What changed</span>
                                    <input type="text" name="summary" required maxlength="255" value="{{ old('summary') }}" placeholder="Shifted power grommets 120mm inward per client electrical plan" class="field">
                                </label>
                                <label class="flex flex-col gap-1.5">
                                    <span class="field-label">Dimensions (L × W × H)</span>
                                    <input type="text" name="dimensions" value="{{ old('dimensions', $revision?->dimensions) }}" placeholder="3650 × 1400 × 760 mm" class="field">
                                </label>
                                <label class="flex flex-col gap-1.5">
                                    <span class="field-label">Joinery &amp; finish</span>
                                    <input type="text" name="joinery_finish" value="{{ old('joinery_finish', $revision?->joinery_finish) }}" placeholder="Mortise & tenon • Rubio matte" class="field">
                                </label>
                                <label class="flex flex-col gap-1.5">
                                    <span class="field-label">Hardware spec</span>
                                    <input type="text" name="hardware" value="{{ old('hardware', $revision?->hardware) }}" placeholder="Dual brass cable troughs" class="field">
                                </label>
                                <label class="flex flex-col gap-1.5">
                                    <span class="field-label">Blueprint file (PDF, PNG, JPG, SVG, DWG, DXF)</span>
                                    <input type="file" name="blueprint" required accept=".pdf,.png,.jpg,.jpeg,.webp,.svg,.dwg,.dxf" class="field file:mr-3 file:border-0 file:bg-surface-container-low file:px-3 file:py-1 file:rounded-sm file:font-label file:text-label-md">
                                </label>
                                <div class="md:col-span-2 flex justify-end">
                                    <button type="submit" class="btn-primary">Upload revision</button>
                                </div>
                            </form>
                        </details>
                    @endif

                    <footer class="pt-4 border-t border-outline-variant flex flex-wrap items-center justify-between gap-4">
                        <div class="flex flex-wrap items-center gap-2">
                            @foreach (\App\Enums\OrderStage::workshopStages() as $stage)
                                @php
                                    $state = $selected->stage->step() > $stage->step() || $selected->stage === \App\Enums\OrderStage::Delivered ? 'done' : ($selected->stage === $stage ? 'current' : 'todo');
                                    $cls = ['done' => 'bg-secondary-container text-on-secondary-container', 'current' => 'bg-warning-container text-on-warning-container', 'todo' => 'bg-surface-container-high text-on-surface-variant'][$state];
                                @endphp
                                <span class="font-label text-label-md px-3 py-1.5 rounded-full {{ $cls }}">{{ $loop->iteration }}. {{ $stage->label() }}</span>
                            @endforeach
                        </div>

                        @if ($targets)
                            <form method="POST" action="{{ route('orders.stage', $selected) }}" class="flex flex-wrap items-center gap-2">
                                @csrf
                                @php $primary = collect($targets)->first(fn ($t) => $t === $selected->stage->next()) ?? $targets[0]; @endphp
                                @if (count($targets) > 1)
                                    <select name="stage" class="field w-auto" aria-label="Target stage">
                                        @foreach ($targets as $target)
                                            <option value="{{ $target->value }}" @selected($target === $primary)>{{ $target->label() }}</option>
                                        @endforeach
                                    </select>
                                    <input type="text" name="note" maxlength="255" placeholder="Note (optional)" class="field w-48">
                                    <button type="submit" class="btn-primary">Update stage</button>
                                @else
                                    <input type="hidden" name="stage" value="{{ $primary->value }}">
                                    <input type="text" name="note" maxlength="255" placeholder="Note (optional)" class="field w-48">
                                    <button type="submit" class="btn-primary">Move to {{ $primary->label() }}</button>
                                @endif
                            </form>
                        @endif
                    </footer>
                </article>
            @endif
        </div>
    @endif
</x-app-layout>
