@props(['user', 'size' => 'w-10 h-10'])
@php
    $palette = ['bg-surface-variant text-primary', 'bg-secondary-container text-on-secondary-container', 'bg-tertiary-container text-on-tertiary-container', 'bg-warning-container text-on-warning-container'];
    $tone = $palette[crc32($user->email) % count($palette)];
@endphp
<span {{ $attributes->merge(['class' => "$size $tone rounded-full shrink-0 inline-flex items-center justify-center font-label text-label-md"]) }} aria-hidden="true">{{ $user->initials() }}</span>
