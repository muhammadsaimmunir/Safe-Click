@extends('layouts.portal', ['portalRole' => 'admin', 'activeNav' => 'reports'])

@section('title', 'Reports & Analytics — SafeClick')

@section('breadcrumbs')
    <li class="breadcrumb-item"><a href="{{ route('admin.dashboard') }}" class="text-decoration-none" style="color: var(--sc-text-secondary);">Admin</a></li>
    <li class="breadcrumb-item active" aria-current="page" style="color: var(--sc-text);">Reports</li>
@endsection

@section('account_menu')
    @include('admin.partials.account-menu')
@endsection

@section('content')
<div class="d-flex align-items-center justify-content-between flex-wrap gap-2 mb-4">
    <div>
        <h1 class="h4 fw-semibold mb-1" style="color: var(--sc-navy);">System-Wide Reports &amp; Analytics</h1>
        <p class="mb-0" style="font-size: 0.875rem; color: var(--sc-text-secondary);">Live user, examination activity, academic subject performance, and formula-safe exports.</p>
    </div>
    <div class="d-flex flex-wrap gap-2">
        <x-sc.button href="{{ route('admin.reports.export') }}" variant="secondary">
            <x-sc.icon name="download" :size="16" />
            <span>Export Users CSV</span>
        </x-sc.button>
        <x-sc.button href="{{ route('admin.reports.exams.export') }}" variant="primary">
            <x-sc.icon name="download" :size="16" />
            <span>Export Examinations CSV</span>
        </x-sc.button>
    </div>
</div>

<div class="row g-3 mb-4">
    <div class="col-sm-6 col-xl-3">
        <x-sc.card>
            <div class="text-secondary mb-1" style="font-size: 0.8125rem;">Active Accounts</div>
            <div class="h4 fw-semibold mb-1 sc-tabular-nums">{{ $metrics['activeUsers'] }}</div>
            <div style="font-size: 0.75rem; color: var(--sc-text-secondary);">of {{ $metrics['totalUsers'] }} provisioned users</div>
        </x-sc.card>
    </div>
    <div class="col-sm-6 col-xl-3">
        <x-sc.card>
            <div class="text-secondary mb-1" style="font-size: 0.8125rem;">Examinations</div>
            <div class="h4 fw-semibold mb-1 sc-tabular-nums">{{ $metrics['activeExams'] }} Published</div>
            <div style="font-size: 0.75rem; color: var(--sc-text-secondary);">{{ $metrics['totalExams'] }} total across catalog</div>
        </x-sc.card>
    </div>
    <div class="col-sm-6 col-xl-3">
        <x-sc.card>
            <div class="text-secondary mb-1" style="font-size: 0.8125rem;">Finalized Attempts</div>
            <div class="h4 fw-semibold mb-1 sc-tabular-nums">{{ $metrics['finalizedAttempts'] }}</div>
            <div style="font-size: 0.75rem; color: var(--sc-text-secondary);">{{ $metrics['pendingReviewAttempts'] }} pending written review</div>
        </x-sc.card>
    </div>
    <div class="col-sm-6 col-xl-3">
        <x-sc.card>
            <div class="text-secondary mb-1" style="font-size: 0.8125rem;">Institution Avg %</div>
            <div class="h4 fw-semibold mb-1 sc-tabular-nums" style="color: var(--sc-primary);">
                {{ $metrics['avgInstitutionPercent'] !== null ? number_format($metrics['avgInstitutionPercent'], 1).'%' : '—' }}
            </div>
            <div style="font-size: 0.75rem; color: var(--sc-text-secondary);">Across {{ $metrics['gradedResultsCount'] }} graded attempt(s)</div>
        </x-sc.card>
    </div>
</div>

<div class="row g-4 mb-4">
    <div class="col-lg-6">
        <x-sc.card title="Examination Lifecycle Distribution" subtitle="Examinations grouped by current workflow status">
            @if($metrics['totalExams'] === 0)
                <x-sc.empty-state icon="file-text" title="No examinations created yet" description="Examination lifecycle metrics populate once teachers author exams." />
            @else
                <canvas id="adminExamStatusChart" height="130" aria-label="Examination lifecycle distribution chart"></canvas>
            @endif
        </x-sc.card>
    </div>
    <div class="col-lg-6">
        <x-sc.card title="Audit Activity (Last 14 Days)" subtitle="Governance and security events recorded">
            <canvas id="adminReportsAuditChart" height="130" aria-label="Admin audit activity chart"></canvas>
        </x-sc.card>
    </div>
</div>

@if($subjectSummaries->isEmpty())
    <x-sc.empty-state title="No academic subjects available" description="Subject taxonomy metrics will appear once subjects are created." />
@else
    <x-sc.table :headers="['Code', 'Subject', 'Domains', 'Topics', 'Active Qs', 'Exams', 'Graded Attempts', 'Avg Score %', 'Status']">
        @foreach($subjectSummaries as $row)
            @php $subject = $row['subject']; @endphp
            <tr>
                <td class="sc-tabular-nums">{{ $subject->code ?? '—' }}</td>
                <td class="fw-medium">{{ $subject->name }}</td>
                <td class="sc-tabular-nums">{{ $subject->domains_count }}</td>
                <td class="sc-tabular-nums">{{ $subject->topics_count }}</td>
                <td class="sc-tabular-nums">{{ $row['questions_count'] }}</td>
                <td class="sc-tabular-nums">{{ $row['exams_count'] }}</td>
                <td class="sc-tabular-nums">{{ $row['graded_attempts_count'] }}</td>
                <td class="sc-tabular-nums fw-semibold" style="color: var(--sc-primary);">
                    {{ $row['avg_percent'] !== null ? number_format($row['avg_percent'], 1).'%' : '—' }}
                </td>
                <td><x-sc.badge variant="{{ $subject->status === 'active' ? 'success' : 'neutral' }}">{{ ucfirst($subject->status) }}</x-sc.badge></td>
            </tr>
        @endforeach
    </x-sc.table>
@endif

@php
    $statusLabels = ['Draft', 'Published', 'Closed', 'Archived'];
    $statusValues = [
        $metrics['examStatusCounts']['draft'] ?? 0,
        $metrics['examStatusCounts']['published'] ?? 0,
        $metrics['examStatusCounts']['closed'] ?? 0,
        $metrics['examStatusCounts']['archived'] ?? 0,
    ];
    $auditLabels = $metrics['dailyAuditLabels'] ?? [];
    $auditCounts = $metrics['dailyAuditCounts'] ?? [];
@endphp
@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', function () {
    if (typeof Chart === 'undefined') return;

    const exCtx = document.getElementById('adminExamStatusChart');
    if (exCtx) {
        new Chart(exCtx, {
            type: 'bar',
            data: {
                labels: @json($statusLabels),
                datasets: [{
                    label: 'Examinations',
                    data: @json($statusValues),
                    backgroundColor: ['#D97706', '#0F766E', '#1E40AF', '#64748B'],
                    borderRadius: 6,
                    maxBarThickness: 44,
                }]
            },
            options: {
                responsive: true,
                plugins: { legend: { display: false } },
                scales: { y: { beginAtZero: true, ticks: { precision: 0 } } }
            }
        });
    }

    const auCtx = document.getElementById('adminReportsAuditChart');
    if (auCtx) {
        new Chart(auCtx, {
            type: 'line',
            data: {
                labels: @json($auditLabels),
                datasets: [{
                    label: 'Audit Events',
                    data: @json($auditCounts),
                    borderColor: '#0F766E',
                    backgroundColor: 'rgba(15, 118, 110, 0.1)',
                    tension: 0.25,
                    fill: true,
                }]
            },
            options: {
                responsive: true,
                plugins: { legend: { display: false } },
                scales: { y: { beginAtZero: true, ticks: { precision: 0 } } }
            }
        });
    }
});
</script>
@endpush
@endsection
