@extends('layouts.portal', ['portalRole' => 'teacher', 'activeNav' => 'results'])

@section('title', 'Pre-Release Result Preview — SafeClick')

@section('breadcrumbs')
    <li class="breadcrumb-item"><a href="{{ route('teacher.dashboard') }}" class="text-decoration-none" style="color: var(--sc-text-secondary);">Teacher</a></li>
    <li class="breadcrumb-item"><a href="{{ route('teacher.exams.results', $exam) }}" class="text-decoration-none" style="color: var(--sc-text-secondary);">Results</a></li>
    <li class="breadcrumb-item active" aria-current="page" style="color: var(--sc-text);">Pre-Release Preview</li>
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
        <h1 class="h4 fw-semibold mb-1" style="color: var(--sc-navy);">Pre-Release Verification: {{ $exam->title }}</h1>
        <p class="mb-0 small text-secondary">Pass Threshold: {{ number_format((float) $exam->pass_threshold_percent, 1) }}% &bull; Ready to Release: {{ $readyCount }} &bull; Pending Review: {{ $pendingCount }} &bull; Already Released: {{ $releasedCount }}</p>
    </div>
    <div class="d-flex gap-2">
        <x-sc.button href="{{ route('teacher.exams.results', $exam) }}" variant="secondary">Back to Results</x-sc.button>
        @if($readyCount > 0)
            <form method="POST" action="{{ route('teacher.exams.release', $exam) }}">
                @csrf
                <x-sc.button type="submit" variant="primary">Release {{ $readyCount }} Graded Result(s)</x-sc.button>
            </form>
        @endif
    </div>
</div>

@if($pendingCount > 0)
    <x-sc.alert variant="warning" class="mb-4">
        {{ $pendingCount }} attempt(s) still require written grading. Those students will not receive partial scores until all written items are graded.
    </x-sc.alert>
@endif

<x-sc.table :headers="['Student', 'Attempt #', 'Objective', 'Written', 'Total / Max', 'Outcome', 'State']">
    @foreach($attempts as $attempt)
        @php $res = $attempt->result; @endphp
        <tr>
            <td class="fw-medium">{{ $attempt->student?->name }}</td>
            <td class="sc-tabular-nums">#{{ $attempt->attempt_number }}</td>
            <td class="sc-tabular-nums">{{ number_format((float) ($res?->objective_score ?? 0), 2) }}</td>
            <td class="sc-tabular-nums">{{ $res?->written_score !== null ? number_format((float) $res->written_score, 2) : 'Pending' }}</td>
            <td class="sc-tabular-nums fw-semibold">{{ number_format((float) ($res?->total_score ?? 0), 2) }} / {{ number_format((float) ($res?->max_score ?? 0), 2) }}</td>
            <td>
                @if($res?->is_passed === null)
                    <x-sc.badge variant="warning">Pending</x-sc.badge>
                @else
                    <x-sc.badge variant="{{ $res->is_passed ? 'success' : 'danger' }}">{{ number_format((float) $res->percentage, 1) }}% ({{ $res->is_passed ? 'Pass' : 'Fail' }})</x-sc.badge>
                @endif
            </td>
            <td>
                @if($res?->released_at)
                    <x-sc.badge variant="success">Released</x-sc.badge>
                @elseif($res?->graded_at)
                    <x-sc.badge variant="info">Ready</x-sc.badge>
                @else
                    <x-sc.badge variant="warning">Blocked</x-sc.badge>
                @endif
            </td>
        </tr>
    @endforeach
</x-sc.table>
@endsection
