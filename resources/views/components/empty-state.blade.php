@props(['icon' => 'fa-box-open', 'title', 'body' => null])
<div class="card p-10 flex flex-col items-center text-center gap-3">
    <div class="w-12 h-12 rounded-full bg-surface-container-low text-on-surface-variant flex items-center justify-center">
        <i class="fa-solid {{ $icon }}" aria-hidden="true"></i>
    </div>
    <p class="font-headline text-title-md text-on-surface">{{ $title }}</p>
    @if ($body)
        <p class="font-body text-body-md text-on-surface-variant max-w-sm">{{ $body }}</p>
    @endif
    {{ $slot }}
</div>
