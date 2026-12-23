@props([
    'variant' => 'neutral',
    'icon' => null,
])

@php
    $badgeClass = match ($variant) {
        'success' => 'sc-badge-success',
        'warning' => 'sc-badge-warning',
        'danger' => 'sc-badge-danger',
        'info' => 'sc-badge-info',
        default => 'sc-badge-neutral',
    };
    $defaultIcon = match ($variant) {
        'success' => 'check-circle',
        'warning' => 'alert-triangle',
        'danger' => 'x-circle',
        'info' => 'info',
        default => null,
    };
    $resolvedIcon = $icon ?? $defaultIcon;
@endphp

<span {{ $attributes->merge(['class' => "sc-badge {$badgeClass}"]) }}>
    @if($resolvedIcon)
        <x-sc.icon :name="$resolvedIcon" :size="14" />
    @endif
    <span>{{ $slot }}</span>
</span>
