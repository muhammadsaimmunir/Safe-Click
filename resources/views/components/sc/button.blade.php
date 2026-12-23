@props([
    'variant' => 'primary',
    'size' => 'md',
    'href' => null,
    'type' => 'button',
])

@php
    $variantClass = match ($variant) {
        'secondary' => 'sc-btn-secondary',
        'ghost' => 'sc-btn-ghost',
        'danger' => 'sc-btn-danger',
        default => 'sc-btn-primary',
    };
    $sizeClass = match ($size) {
        'sm' => 'sc-btn-sm',
        'lg' => 'sc-btn-lg',
        default => '',
    };
    $classes = trim("sc-btn {$variantClass} {$sizeClass}");
@endphp

@if($href)
    <a href="{{ $href }}" {{ $attributes->merge(['class' => $classes]) }}>
        {{ $slot }}
    </a>
@else
    <button type="{{ $type }}" {{ $attributes->merge(['class' => $classes]) }}>
        {{ $slot }}
    </button>
@endif
