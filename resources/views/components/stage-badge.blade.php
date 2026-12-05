@props(['stage', 'size' => 'md'])
<span role="status" {{ $attributes->merge(['class' => 'inline-flex items-center rounded-full whitespace-nowrap shrink-0 '.$stage->badgeClasses().($size === 'sm' ? ' px-2.5 py-0.5' : ' px-3 py-1')]) }}>
    <span class="font-label text-label-md">{{ $stage->label() }}</span>
</span>
