@props([
    'icon' => 'folder-open',
    'title' => 'No records found',
    'description' => 'There are no items matching your current criteria.',
])

<div {{ $attributes->merge(['class' => 'sc-card sc-empty-state']) }}>
    <div class="sc-empty-icon">
        <x-sc.icon :name="$icon" :size="20" />
    </div>
    <h3 class="h6 fw-semibold mb-1" style="color: var(--sc-text);">{{ $title }}</h3>
    <p class="mb-3 mx-auto" style="max-width: 420px; font-size: 0.875rem; color: var(--sc-text-secondary);">{{ $description }}</p>
    @isset($action)
        <div>{{ $action }}</div>
    @endisset
</div>
