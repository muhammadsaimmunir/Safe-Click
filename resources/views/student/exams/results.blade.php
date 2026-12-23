@extends('layouts.portal', ['portalRole' => 'student', 'activeNav' => 'results'])

@section('title', 'Released Results — SafeClick')

@section('breadcrumbs')
    <li class="breadcrumb-item"><a href="{{ route('student.dashboard') }}" class="text-decoration-none" style="color: var(--sc-text-secondary);">Student</a></li>
    <li class="breadcrumb-item active" aria-current="page" style="color: var(--sc-text);">Results</li>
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
<div class="mb-4">
    <h1 class="h4 fw-semibold mb-1" style="color: var(--sc-navy);">Released Results &amp; Performance Trend</h1>
    <p class="mb-0" style="font-size: 0.875rem; color: var(--sc-text-secondary);">Graded examination scores, instructor feedback, and personal progress trends across released attempts.</p>
</div>

<div class="row g-3 mb-4">
    <div class="col-md-3">
        <x-sc.card>
            <div class="small text-secondary">Released Results</div>
            <div class="h4 fw-semibold mb-0 sc-tabular-nums">{{ $performance['released_count'] }}</div>
        </x-sc.card>
    </div>
    <div class="col-md-3">
        <x-sc.card>
            <div class="small text-secondary">Average Released Score</div>
            <div class="h4 fw-semibold mb-0 sc-tabular-nums" style="color: var(--sc-primary);">
                {{ $performance['average_percent'] !== null ? number_format($performance['average_percent'], 1).'%' : '—' }}
            </div>
        </x-sc.card>
    </div>
    <div class="col-md-3">
        <x-sc.card>
            <div class="small text-secondary">Highest Score</div>
            <div class="h4 fw-semibold mb-0 sc-tabular-nums">
                {{ $performance['highest_percent'] !== null ? number_format($performance['highest_percent'], 1).'%' : '—' }}
            </div>
        </x-sc.card>
    </div>
    <div class="col-md-3">
        <x-sc.card>
            <div class="small text-secondary">Exams Passed</div>
            <div class="h4 fw-semibold mb-0 sc-tabular-nums">{{ $performance['passed_count'] }} / {{ $performance['released_count'] }}</div>
        </x-sc.card>
    </div>
</div>

@if($performance['released_count'] > 0)
    <x-sc.card title="Personal Score Trend" subtitle="Chronological released percentage across {{ $performance['released_count'] }} attempt(s)" class="mb-4">
        <canvas id="studentPerformanceChart" height="90" aria-label="Student personal performance trend chart"></canvas>
    </x-sc.card>
@endif

@if($attempts->isEmpty())
    <x-sc.empty-state icon="award" title="No released results yet" description="Completed attempts become visible here once grading is finalized and results are released." />
@else
    <x-sc.table :headers="['Examination', 'Attempt #', 'Score', 'Percentage', 'Outcome', 'Released (UTC)', 'Action']">
        @foreach($attempts as $attempt)
            @php $res = $attempt->result; @endphp
            <tr>
                <td class="fw-medium">{{ $attempt->exam?->title }}</td>
                <td class="sc-tabular-nums">#{{ $attempt->attempt_number }}</td>
                <td class="sc-tabular-nums">{{ number_format((float) $res->total_score, 2) }} / {{ number_format((float) $res->max_score, 2) }}</td>
                <td class="sc-tabular-nums">{{ number_format((float) $res->percentage, 1) }}%</td>
                <td><x-sc.badge variant="{{ $res->is_passed ? 'success' : 'danger' }}">{{ $res->is_passed ? 'Passed' : 'Not Passed' }}</x-sc.badge></td>
                <td class="sc-tabular-nums">{{ $res->released_at?->format('Y-m-d H:i') }}</td>
                <td><x-sc.button href="{{ route('student.results.show', $attempt) }}" variant="secondary" size="sm">Score &amp; Feedback</x-sc.button></td>
            </tr>
        @endforeach
        <x-slot:footer>
            {{ $attempts->links() }}
        </x-slot:footer>
    </x-sc.table>
@endif

@if($performance['released_count'] > 0)
    @php
        $trendLabels = $performance['trend_labels'];
        $trendScores = $performance['trend_percentages'];
    @endphp
    @push('scripts')
    <script>
    document.addEventListener('DOMContentLoaded', function () {
        const ctx = document.getElementById('studentPerformanceChart');
        if (!ctx || typeof Chart === 'undefined') return;
        new Chart(ctx, {
            type: 'line',
            data: {
                labels: @json($trendLabels),
                datasets: [{
                    label: 'Score (%)',
                    data: @json($trendScores),
                    borderColor: '#0F766E',
                    backgroundColor: 'rgba(45, 212, 191, 0.16)',
                    tension: 0.25,
                    fill: true,
                }]
            },
            options: {
                responsive: true,
                plugins: { legend: { display: false } },
                scales: { y: { beginAtZero: true, max: 100 } }
            }
        });
    });
    </script>
    @endpush
@endif
@endsection
