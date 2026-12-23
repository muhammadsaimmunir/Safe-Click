@props([
    'title' => null,
    'subtitle' => null,
    'padding' => 'p-4',
])

<div {{ $attributes->merge(['class' => 'sc-card']) }}>
    @if($title || isset($actions))
        <div class="d-flex align-items-center justify-content-between gap-3 px-4 py-3 border-bottom" style="border-color: var(--sc-border) !important;">
            <div>
                @if($title)
                    <h2 class="h6 mb-0 fw-semibold" style="font-size: 0.9375rem; color: var(--sc-text);">{{ $title }}</h2>
                @endif
                @if($subtitle)
                    <p class="mb-0 mt-1" style="font-size: 0.8125rem; color: var(--sc-text-secondary);">{{ $subtitle }}</p>
                @endif
            </div>
            @isset($actions)
                <div class="d-flex align-items-center gap-2">{{ $actions }}</div>
            @endisset
        </div>
    @endif
    <div class="{{ $padding }}">
        {{ $slot }}
    </div>
</div>
