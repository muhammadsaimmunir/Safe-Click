@props([
    'from' => 1,
    'to' => 10,
    'total' => 10,
    'currentPage' => 1,
    'lastPage' => 1,
])

<div class="d-flex align-items-center justify-content-between w-100 flex-wrap gap-2">
    <span style="font-size: 0.8125rem; color: var(--sc-text-secondary);">
        Showing <strong class="sc-tabular-nums" style="color: var(--sc-text);">{{ $from }}&ndash;{{ $to }}</strong> of <strong class="sc-tabular-nums" style="color: var(--sc-text);">{{ $total }}</strong> items
    </span>
    <nav aria-label="Pagination">
        <ul class="pagination pagination-sm mb-0 gap-1">
            <li class="page-item {{ $currentPage <= 1 ? 'disabled' : '' }}">
                <a class="page-link rounded-2" href="#" aria-label="Previous page">
                    <x-sc.icon name="chevron-left" :size="14" />
                </a>
            </li>
            @for($i = 1; $i <= $lastPage; $i++)
                <li class="page-item {{ $i === $currentPage ? 'active' : '' }}">
                    <a class="page-link rounded-2 sc-tabular-nums" href="#" @if($i === $currentPage) style="background-color: var(--sc-primary); border-color: var(--sc-primary);" @endif>{{ $i }}</a>
                </li>
            @endfor
            <li class="page-item {{ $currentPage >= $lastPage ? 'disabled' : '' }}">
                <a class="page-link rounded-2" href="#" aria-label="Next page">
                    <x-sc.icon name="chevron-right" :size="14" />
                </a>
            </li>
        </ul>
    </nav>
</div>
