@props([
    'headers' => [],
])

<div class="sc-card overflow-hidden">
    <div class="table-responsive">
        <table {{ $attributes->merge(['class' => 'sc-table']) }}>
            @if(! empty($headers))
                <thead>
                    <tr>
                        @foreach($headers as $header)
                            <th scope="col">{{ $header }}</th>
                        @endforeach
                    </tr>
                </thead>
            @endif
            <tbody>
                {{ $slot }}
            </tbody>
        </table>
    </div>
    @isset($footer)
        <div class="px-4 py-3 border-top d-flex align-items-center justify-content-between flex-wrap gap-2" style="border-color: var(--sc-border) !important; background: var(--sc-surface);">
            {{ $footer }}
        </div>
    @endisset
</div>
