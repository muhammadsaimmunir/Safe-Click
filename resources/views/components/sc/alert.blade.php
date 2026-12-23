@props([
    'variant' => 'info',
    'title' => null,
    'icon' => null,
])

@php
    $alertClass = match ($variant) {
        'success' => 'sc-alert-success',
        'warning' => 'sc-alert-warning',
        'danger' => 'sc-alert-danger',
        default => 'sc-alert-info',
    };
    $resolvedIcon = $icon ?? match ($variant) {
        'success' => 'check-circle',
        'warning' => 'alert-triangle',
        'danger' => 'x-circle',
        default => 'info',
    };
@endphp

<div role="alert" {{ $attributes->merge(['class' => "sc-alert {$alertClass}"]) }}>
    <x-sc.icon :name="$resolvedIcon" :size="18" class="mt-1" />
    <div class="flex-grow-1">
        @if($title)
            <div class="fw-semibold mb-1">{{ $title }}</div>
        @endif
        <div>{{ $slot }}</div>
    </div>
</div>
