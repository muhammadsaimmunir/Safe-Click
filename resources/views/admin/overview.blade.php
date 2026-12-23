@extends('layouts.portal', ['portalRole' => 'admin', 'activeNav' => 'overview'])

@section('title', 'Admin Overview — SafeClick')

@section('breadcrumbs')
    <li class="breadcrumb-item"><a href="{{ route('admin.dashboard') }}" class="text-decoration-none" style="color: var(--sc-text-secondary);">Admin</a></li>
    <li class="breadcrumb-item active" aria-current="page" style="color: var(--sc-text);">Overview</li>
@endsection

@section('account_menu')
    @include('admin.partials.account-menu')
@endsection

@section('content')
<div class="d-flex align-items-center justify-content-between flex-wrap gap-2 mb-4">
    <div>
        <h1 class="h4 fw-semibold mb-1" style="color: var(--sc-navy);">Overview</h1>
        <p class="mb-0" style="font-size: 0.875rem; color: var(--sc-text-secondary);">Live platform counts, role distribution, and recent governance activity.</p>
    </div>
    <x-sc.button href="{{ route('admin.users.index') }}" variant="primary" size="sm">
        <x-sc.icon name="users" :size="16" />
        <span>Manage Users</span>
    </x-sc.button>
</div>

<div class="row g-3 mb-4">
    <div class="col-sm-6 col-xl-3">
        <x-sc.card>
            <div class="d-flex align-items-center justify-content-between text-secondary mb-1" style="font-size: 0.8125rem;">
                <span>Total Users</span>
                <x-sc.icon name="users" :size="16" />
            </div>
            <div class="h4 fw-semibold mb-1 sc-tabular-nums">{{ number_format($totalUsers) }}</div>
            <div style="font-size: 0.75rem; color: var(--sc-text-secondary);">{{ $activeUsers }} active accounts</div>
        </x-sc.card>
    </div>
    <div class="col-sm-6 col-xl-3">
        <x-sc.card>
            <div class="d-flex align-items-center justify-content-between text-secondary mb-1" style="font-size: 0.8125rem;">
                <span>Active Examinations</span>
                <x-sc.icon name="file-text" :size="16" />
            </div>
            <div class="h4 fw-semibold mb-1 sc-tabular-nums">{{ number_format($activeExams) }}</div>
            <div style="font-size: 0.75rem; color: var(--sc-text-secondary);">{{ $totalExams }} total scheduled/draft</div>
        </x-sc.card>
    </div>
    <div class="col-sm-6 col-xl-3">
        <x-sc.card>
            <div class="d-flex align-items-center justify-content-between text-secondary mb-1" style="font-size: 0.8125rem;">
                <span>Active Subjects</span>
                <x-sc.icon name="book-open" :size="16" />
            </div>
            <div class="h4 fw-semibold mb-1 sc-tabular-nums">{{ number_format($activeSubjects) }}</div>
            <div style="font-size: 0.75rem; color: var(--sc-text-secondary);">Academic catalog</div>
        </x-sc.card>
    </div>
    <div class="col-sm-6 col-xl-3">
        <x-sc.card>
            <div class="d-flex align-items-center justify-content-between text-secondary mb-1" style="font-size: 0.8125rem;">
                <span>Active Classes</span>
                <x-sc.icon name="graduation-cap" :size="16" />
            </div>
            <div class="h4 fw-semibold mb-1 sc-tabular-nums">{{ number_format($activeClasses) }}</div>
            <div style="font-size: 0.75rem; color: var(--sc-text-secondary);">Configured cohorts</div>
        </x-sc.card>
    </div>
</div>

<div class="row g-4 mb-4">
    <div class="col-lg-8">
        <x-sc.card title="Audit Events (Last 14 Days)" subtitle="Recorded security and administrative actions">
            <canvas id="adminActivityChart" height="110"></canvas>
        </x-sc.card>
    </div>
    <div class="col-lg-4">
        <x-sc.card title="Role Distribution" subtitle="Database user accounts by role">
            <div class="d-flex flex-column gap-3" style="font-size: 0.875rem;">
                <div class="d-flex justify-content-between align-items-center">
                    <span>Administrators</span>
                    <strong class="sc-tabular-nums">{{ $adminCount }}</strong>
                </div>
                <div class="d-flex justify-content-between align-items-center">
                    <span>Teachers</span>
                    <strong class="sc-tabular-nums">{{ $teacherCount }}</strong>
                </div>
                <div class="d-flex justify-content-between align-items-center">
                    <span>Students</span>
                    <strong class="sc-tabular-nums">{{ $studentCount }}</strong>
                </div>
            </div>
        </x-sc.card>
    </div>
</div>

@if($recentAuditLogs->isEmpty())
    <x-sc.empty-state icon="scroll-text" title="No system activity recorded yet" description="Governance, authentication, and academic management events will appear here." />
@else
    <x-sc.table :headers="['Timestamp (UTC)', 'Actor', 'Action', 'Entity', 'IP Address']">
        @foreach($recentAuditLogs as $log)
            <tr>
                <td class="sc-tabular-nums">{{ $log->created_at?->format('Y-m-d H:i:s') }}</td>
                <td>{{ $log->actor?->name ?? 'System' }}</td>
                <td><x-sc.badge variant="info">{{ $log->action }}</x-sc.badge></td>
                <td>{{ $log->entity_type }} @if($log->entity_id) #{{ $log->entity_id }} @endif</td>
                <td class="sc-tabular-nums">{{ $log->ip_address ?? '—' }}</td>
            </tr>
        @endforeach
    </x-sc.table>
@endif
@endsection

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', function () {
    const ctx = document.getElementById('adminActivityChart');
    if (!ctx || typeof Chart === 'undefined') return;
    new Chart(ctx, {
        type: 'bar',
        data: {
            labels: @json($dailyAuditLabels),
            datasets: [{
                label: 'Audit Events',
                data: @json($dailyAuditCounts),
                backgroundColor: '#0F766E',
                borderRadius: 6,
                maxBarThickness: 44,
            }]
        },
        options: {
            responsive: true,
            plugins: { legend: { display: false } },
            scales: {
                y: { beginAtZero: true, ticks: { precision: 0 }, grid: { color: '#E2E8F0' } },
                x: { grid: { display: false } }
            }
        }
    });
});
</script>
@endpush
