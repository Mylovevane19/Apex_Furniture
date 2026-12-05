@props(['label', 'value', 'icon', 'iconClass' => 'text-primary', 'note' => null, 'noteClass' => 'text-on-surface-variant'])
<article class="card p-6 flex flex-col justify-between gap-4 h-full">
    <header class="flex items-start justify-between gap-4">
        <div class="flex flex-col gap-1">
            <h2 class="font-label text-label-md text-on-surface-variant">{{ $label }}</h2>
            <p class="font-headline text-headline-lg text-on-surface tabular-nums">{{ $value }}</p>
        </div>
        <i class="fa-solid {{ $icon }} {{ $iconClass }}" aria-hidden="true"></i>
    </header>
    @if ($note)
        <p class="font-body text-body-sm tabular-nums {{ $noteClass }}">{{ $note }}</p>
    @endif
</article>
