@props([
    'rows' => 4,
])

<div {{ $attributes->merge(['class' => 'sc-card p-4']) }} aria-hidden="true">
    <div class="d-flex flex-column gap-3">
        @for($i = 0; $i < $rows; $i++)
            <div class="d-flex align-items-center gap-3">
                <div class="sc-skeleton" style="width: 36px; height: 36px; flex-shrink: 0;"></div>
                <div class="flex-grow-1 d-flex flex-column gap-2">
                    <div class="sc-skeleton" style="width: {{ 55 + (($i * 11) % 30) }}%; height: 14px;"></div>
                    <div class="sc-skeleton" style="width: {{ 30 + (($i * 7) % 25) }}%; height: 12px;"></div>
                </div>
            </div>
        @endfor
    </div>
</div>
