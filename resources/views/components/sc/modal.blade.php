@props([
    'id',
    'title',
    'size' => 'md',
])

@php
    $sizeClass = match ($size) {
        'lg' => 'modal-lg',
        'sm' => 'modal-sm',
        default => '',
    };
@endphp

<div class="modal fade" id="{{ $id }}" tabindex="-1" aria-labelledby="{{ $id }}-label" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered {{ $sizeClass }}">
        <div class="modal-content sc-modal-content">
            <div class="modal-header border-bottom px-4 py-3" style="border-color: var(--sc-border) !important;">
                <h2 class="modal-title h6 fw-semibold mb-0" id="{{ $id }}-label" style="color: var(--sc-text);">{{ $title }}</h2>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close dialog"></button>
            </div>
            <div class="modal-body px-4 py-3">
                {{ $slot }}
            </div>
            @isset($footer)
                <div class="modal-footer border-top px-4 py-3 gap-2" style="border-color: var(--sc-border) !important;">
                    {{ $footer }}
                </div>
            @endisset
        </div>
    </div>
</div>
