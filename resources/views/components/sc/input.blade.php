@props([
    'id' => null,
    'name',
    'label' => null,
    'type' => 'text',
    'value' => '',
    'hint' => null,
    'error' => null,
])

@php
    $inputId = $id ?? $name;
    $hasError = filled($error);
@endphp

<div class="mb-3">
    @if($label)
        <label for="{{ $inputId }}" class="sc-label">{{ $label }}</label>
    @endif
    <input id="{{ $inputId }}"
           name="{{ $name }}"
           type="{{ $type }}"
           value="{{ $value }}"
           @if($hasError) aria-invalid="true" aria-describedby="{{ $inputId }}-error" @elseif($hint) aria-describedby="{{ $inputId }}-hint" @endif
           {{ $attributes->merge(['class' => 'form-control sc-input' . ($hasError ? ' is-invalid' : '')]) }}>
    @if($hasError)
        <div id="{{ $inputId }}-error" class="d-flex align-items-center gap-1 mt-1" style="font-size: 0.75rem; color: var(--sc-danger-text);">
            <x-sc.icon name="x-circle" :size="14" />
            <span>{{ $error }}</span>
        </div>
    @elseif($hint)
        <div id="{{ $inputId }}-hint" class="mt-1" style="font-size: 0.75rem; color: var(--sc-text-secondary);">{{ $hint }}</div>
    @endif
</div>
