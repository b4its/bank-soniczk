@props([
    'tone' => 'plum',
    'size' => 'md',
])

@php
    $borderColor = $tone === 'light' ? 'border-plum-soft' : 'border-plum';
    $boxClass = $size === 'lg' ? 'h-24 w-32 sm:h-28 sm:w-36' : 'h-16 w-20 sm:h-20 sm:w-24';
@endphp

<div {{ $attributes->merge(['class' => "relative flex items-center justify-center {$boxClass}"]) }}>
    <span class="absolute top-0 left-0 h-3 w-3 border-t border-l {{ $borderColor }}"></span>
    <span class="absolute top-0 right-0 h-3 w-3 border-t border-r {{ $borderColor }}"></span>
    <span class="absolute bottom-0 left-0 h-3 w-3 border-b border-l {{ $borderColor }}"></span>
    <span class="absolute bottom-0 right-0 h-3 w-3 border-b border-r {{ $borderColor }}"></span>

    {{ $slot }}
</div>
