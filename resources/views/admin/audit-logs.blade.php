@extends('layouts.portal', ['portalRole' => 'admin', 'activeNav' => 'audit'])

@section('title', 'Audit Logs — SafeClick')

@section('breadcrumbs')
    <li class="breadcrumb-item"><a href="{{ route('admin.dashboard') }}" class="text-decoration-none" style="color: var(--sc-text-secondary);">Admin</a></li>
    <li class="breadcrumb-item active" aria-current="page" style="color: var(--sc-text);">Audit Logs</li>
@endsection

@section('account_menu')
    @include('admin.partials.account-menu')
@endsection

@section('content')
<div class="d-flex align-items-center justify-content-between flex-wrap gap-2 mb-4">
    <div>
        <h1 class="h4 fw-semibold mb-1" style="color: var(--sc-navy);">Audit Logs</h1>
        <p class="mb-0" style="font-size: 0.875rem; color: var(--sc-text-secondary);">Append-only accountability trail for authentication, user, academic, and settings changes.</p>
    </div>
    <x-sc.button href="{{ route('admin.audit.export') }}" variant="secondary">
        <x-sc.icon name="download" :size="16" />
        <span>Export Audit CSV</span>
    </x-sc.button>
</div>

<x-sc.card class="mb-4" padding="p-3">
    <form method="GET" action="{{ route('admin.audit.index') }}" class="row g-2 align-items-end">
        <div class="col-md-4">
            <label for="auditSearch" class="sc-label">Search</label>
            <input id="auditSearch" name="search" type="text" class="form-control sc-input" placeholder="Action, entity, or IP..." value="{{ $filters['search'] ?? '' }}">
        </div>
        <div class="col-md-3">
            <label for="auditAction" class="sc-label">Event Type</label>
            <select id="auditAction" name="action" class="form-select sc-input">
                <option value="">All Events</option>
                @foreach($actions as $act)
                    <option value="{{ $act }}" @selected(($filters['action'] ?? '') === $act)>{{ $act }}</option>
                @endforeach
            </select>
        </div>
        <div class="col-md-3">
            <label for="auditActor" class="sc-label">Actor</label>
            <select id="auditActor" name="actor_id" class="form-select sc-input">
                <option value="">All Actors</option>
                @foreach($actors as $actor)
                    <option value="{{ $actor->id }}" @selected((string)($filters['actor_id'] ?? '') === (string)$actor->id)>{{ $actor->name }}</option>
                @endforeach
            </select>
        </div>
        <div class="col-md-2">
            <x-sc.button type="submit" variant="secondary" class="w-100">Filter</x-sc.button>
        </div>
    </form>
</x-sc.card>

@if($logs->isEmpty())
    <x-sc.empty-state icon="scroll-text" title="No audit events match your filters" description="Try clearing filters to review recorded system events." />
@else
    <x-sc.table :headers="['Timestamp (UTC)', 'Actor', 'Event Type', 'Entity', 'IP Address', 'Details']">
        @foreach($logs as $log)
            <tr>
                <td class="sc-tabular-nums">{{ $log->created_at?->format('Y-m-d H:i:s') }}</td>
                <td>{{ $log->actor?->name ?? 'System' }}</td>
                <td><x-sc.badge variant="info">{{ $log->action }}</x-sc.badge></td>
                <td>{{ $log->entity_type }} @if($log->entity_id) #{{ $log->entity_id }} @endif</td>
                <td class="sc-tabular-nums">{{ $log->ip_address ?? '—' }}</td>
                <td>
                    @if($log->metadata_json)
                        <x-sc.button variant="ghost" size="sm" data-bs-toggle="modal" data-bs-target="#auditDetail-{{ $log->id }}">Inspect</x-sc.button>
                        <x-sc.modal id="auditDetail-{{ $log->id }}" title="Audit Event #{{ $log->id }}">
                            <pre class="p-3 rounded-2 mb-0" style="background: var(--sc-bg); font-size: 0.75rem;">{{ json_encode($log->metadata_json, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES) }}</pre>
                        </x-sc.modal>
                    @else
                        <span style="color: var(--sc-text-muted);">—</span>
                    @endif
                </td>
            </tr>
        @endforeach
        <x-slot:footer>
            {{ $logs->links() }}
        </x-slot:footer>
    </x-sc.table>
@endif
@endsection
