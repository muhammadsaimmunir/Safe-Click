@extends('layouts.portal', ['portalRole' => 'teacher', 'activeNav' => 'analytics'])

@section('title', 'Examination Analytics — SafeClick')

@section('breadcrumbs')
    <li class="breadcrumb-item"><a href="{{ route('teacher.dashboard') }}" class="text-decoration-none" style="color: var(--sc-text-secondary);">Teacher</a></li>
    <li class="breadcrumb-item active" aria-current="page" style="color: var(--sc-text);">Analytics</li>
@endsection

@section('account_menu')
    <li><a class="dropdown-item" href="{{ route('profile.show') }}">Profile &amp; Password</a></li>
    <li><hr class="dropdown-divider"></li>
    <li>
        <form method="POST" action="{{ route('logout') }}">
            @csrf
            <button type="submit" class="dropdown-item text-danger">Sign Out</button>
        </form>
    </li>
@endsection

@section('content')
<div class="d-flex align-items-center justify-content-between flex-wrap gap-2 mb-4">
    <div>
        <h1 class="h4 fw-semibold mb-1" style="color: var(--sc-navy);">
            {{ $selectedExam ? $selectedExam->title . ' — Analytics' : 'Examination Analytics' }}
        </h1>
        <p class="mb-0" style="font-size: 0.875rem; color: var(--sc-text-secondary);">
            Live database aggregations with explicit denominators across participation, scores, item performance, and interruptions.
        </p>
    </div>
    @if($selectedExam)
        <div class="d-flex gap-2">
            <x-sc.button href="{{ route('teacher.exams.results.export.csv', array_filter(['exam' => $selectedExam->id, 'class_id' => $selectedClassId])) }}" variant="secondary">
                <x-sc.icon name="download" :size="16" />
                <span>Export Exam CSV</span>
            </x-sc.button>
            <x-sc.button href="{{ route('teacher.exams.results', $selectedExam) }}" variant="primary">Manage Results</x-sc.button>
        </div>
    @endif
</div>

<x-sc.card class="mb-4" padding="p-3">
    <form method="GET" action="{{ route('teacher.analytics.index') }}" class="row g-2 align-items-end">
        <div class="col-md-5">
            <label for="anExam" class="sc-label">Examination</label>
            <select id="anExam" name="exam_id" class="form-select sc-input">
                @foreach($exams as $ex)
                    <option value="{{ $ex->id }}" @selected($selectedExam?->id === $ex->id)>{{ $ex->title }}</option>
                @endforeach
            </select>
        </div>
        <div class="col-md-5">
            <label for="anClass" class="sc-label">Cohort Scope (Optional Class Filter)</label>
            <select id="anClass" name="class_id" class="form-select sc-input">
                <option value="">All Assigned Students</option>
                @foreach($classes as $cls)
                    <option value="{{ $cls->id }}" @selected($selectedClassId === $cls->id)>{{ $cls->name }}</option>
                @endforeach
            </select>
        </div>
        <div class="col-md-2">
            <x-sc.button type="submit" variant="secondary" class="w-100">Analyze</x-sc.button>
        </div>
    </form>
</x-sc.card>

@if(! $selectedExam || ! $metrics)
    <x-sc.empty-state icon="bar-chart-3" title="No examinations available for analytics" description="Create and assign an examination to review live participation and score analytics." />
@else
    <div class="row g-3 mb-4">
        <div class="col-sm-6 col-xl-3">
            <x-sc.card>
                <div class="small text-secondary mb-1">Class Average</div>
                <div class="h4 fw-semibold mb-1 sc-tabular-nums" style="color: var(--sc-primary);">
                    {{ $metrics['average_percent'] !== null ? number_format($metrics['average_percent'], 1).'%' : '—' }}
                </div>
                <div class="text-secondary" style="font-size: 0.75rem;">
                    @if($metrics['graded_attempts'] > 0)
                        {{ number_format($metrics['average_score'], 2) }} pts across {{ $metrics['graded_attempts'] }} graded attempt(s)
                    @else
                        0 graded attempts yet
                    @endif
                </div>
            </x-sc.card>
        </div>

        <div class="col-sm-6 col-xl-3">
            <x-sc.card>
                <div class="small text-secondary mb-1">High / Low Score</div>
                <div class="h4 fw-semibold mb-1 sc-tabular-nums">
                    @if($metrics['graded_attempts'] > 0)
                        {{ number_format($metrics['highest_score'], 2) }} / {{ number_format($metrics['lowest_score'], 2) }}
                    @else
                        —
                    @endif
                </div>
                <div class="text-secondary" style="font-size: 0.75rem;">Max possible: {{ number_format((float) $selectedExam->total_marks, 2) }} pts</div>
            </x-sc.card>
        </div>

        <div class="col-sm-6 col-xl-3">
            <x-sc.card>
                <div class="small text-secondary mb-1">Pass Rate</div>
                <div class="h4 fw-semibold mb-1 sc-tabular-nums">
                    {{ $metrics['pass_rate'] !== null ? number_format($metrics['pass_rate'], 1).'%' : '—' }}
                </div>
                <div class="text-secondary" style="font-size: 0.75rem;">
                    {{ $metrics['passed_count'] }} of {{ $metrics['graded_attempts'] }} graded attempts (&ge; {{ number_format((float) $selectedExam->pass_threshold_percent, 0) }}%)
                </div>
            </x-sc.card>
        </div>

        <div class="col-sm-6 col-xl-3">
            <x-sc.card>
                <div class="small text-secondary mb-1">Participation &amp; Submission</div>
                <div class="h4 fw-semibold mb-1 sc-tabular-nums">
                    {{ $metrics['submission_rate'] !== null ? number_format($metrics['submission_rate'], 1).'%' : '—' }}
                </div>
                <div class="text-secondary" style="font-size: 0.75rem;">
                    {{ $metrics['submitted_students'] }} submitted / {{ $metrics['participating_students'] }} started of {{ $metrics['assigned_students'] }} assigned
                </div>
            </x-sc.card>
        </div>
    </div>

    <div class="row g-3 mb-4">
        <div class="col-md-4">
            <x-sc.card>
                <div class="small text-secondary">Pending Written Grading</div>
                <div class="h5 fw-semibold mb-0 sc-tabular-nums" style="color: #B45309;">{{ $metrics['pending_grading_attempts'] }} attempt(s)</div>
            </x-sc.card>
        </div>
        <div class="col-md-4">
            <x-sc.card>
                <div class="small text-secondary">Released Results</div>
                <div class="h5 fw-semibold mb-0 sc-tabular-nums">{{ $metrics['released_attempts'] }} / {{ $metrics['finalized_attempts'] }} finalized</div>
            </x-sc.card>
        </div>
        <div class="col-md-4">
            <x-sc.card>
                <div class="small text-secondary">Recorded Interruptions</div>
                <div class="h5 fw-semibold mb-0 sc-tabular-nums">{{ $metrics['total_interruptions'] }} events ({{ $metrics['flagged_attempts'] }} flagged for review)</div>
            </x-sc.card>
        </div>
    </div>

    <div class="row g-4 mb-4">
        <div class="col-lg-6">
            <x-sc.card title="Score Distribution Histogram" subtitle="Count of graded attempts per percentage band (N = {{ $metrics['graded_attempts'] }})">
                @if($metrics['graded_attempts'] === 0)
                    <x-sc.empty-state icon="bar-chart-3" title="No graded attempts to plot" description="Score distribution renders once at least one finalized attempt is graded." />
                @else
                    <canvas id="scScoreDistributionChart" height="150" aria-label="Score distribution bar chart"></canvas>
                @endif
            </x-sc.card>
        </div>

        <div class="col-lg-6">
            <x-sc.card title="Question-Level Performance (% Earned)" subtitle="Average marks earned per question across {{ $metrics['finalized_attempts'] }} finalized attempt(s)">
                @if($metrics['finalized_attempts'] === 0 || $questionStats->isEmpty())
                    <x-sc.empty-state icon="activity" title="No submission item data yet" description="Item accuracy appears after students submit attempts." />
                @else
                    <canvas id="scQuestionAccuracyChart" height="150" aria-label="Question-level accuracy bar chart"></canvas>
                @endif
            </x-sc.card>
        </div>
    </div>

    @if($questionStats->isNotEmpty())
        <x-sc.table :headers="['Q#', 'Question Prompt', 'Type & Level', 'Max Marks', 'Answered / Unanswered', 'Avg Marks', 'Accuracy %']">
            @foreach($questionStats as $qStat)
                <tr>
                    <td class="sc-tabular-nums fw-semibold">Q{{ $qStat['order_no'] }}</td>
                    <td style="max-width: 340px;" class="text-truncate">{{ $qStat['body'] }}</td>
                    <td class="small">{{ $qStat['type_label'] }} &bull; {{ $qStat['difficulty'] }}</td>
                    <td class="sc-tabular-nums">{{ number_format($qStat['max_marks'], 2) }}</td>
                    <td class="sc-tabular-nums">{{ $qStat['answered_count'] }} / {{ $qStat['unanswered_count'] }}</td>
                    <td class="sc-tabular-nums">{{ number_format($qStat['avg_awarded_marks'], 2) }}</td>
                    <td class="sc-tabular-nums fw-semibold" style="color: var(--sc-primary);">{{ number_format($qStat['accuracy_percent'], 1) }}%</td>
                </tr>
            @endforeach
        </x-sc.table>
    @endif
@endif

@if($selectedExam && $metrics)
    @php
        $distLabels = $distribution['labels'];
        $distCounts = $distribution['counts'];
        $qLabels = $questionStats->map(fn ($q) => 'Q'.$q['order_no'])->values()->all();
        $qAcc = $questionStats->map(fn ($q) => $q['accuracy_percent'])->values()->all();
    @endphp
    @push('scripts')
    <script>
    document.addEventListener('DOMContentLoaded', function () {
        if (typeof Chart === 'undefined') return;

        const distCtx = document.getElementById('scScoreDistributionChart');
        if (distCtx) {
            new Chart(distCtx, {
                type: 'bar',
                data: {
                    labels: @json($distLabels),
                    datasets: [{
                        label: 'Graded Attempts',
                        data: @json($distCounts),
                        backgroundColor: '#0F766E',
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

        const qCtx = document.getElementById('scQuestionAccuracyChart');
        if (qCtx) {
            new Chart(qCtx, {
                type: 'bar',
                data: {
                    labels: @json($qLabels),
                    datasets: [{
                        label: 'Average % Earned',
                        data: @json($qAcc),
                        backgroundColor: '#101828',
                        borderRadius: 6,
                        maxBarThickness: 44,
                    }]
                },
                options: {
                    responsive: true,
                    plugins: { legend: { display: false } },
                    scales: { y: { beginAtZero: true, max: 100 } }
                }
            });
        }
    });
    </script>
    @endpush
@endif
@endsection
