@extends('layouts.portal', ['portalRole' => 'teacher', 'activeNav' => 'evaluation'])

@section('title', 'Written Evaluation — SafeClick')

@section('breadcrumbs')
    <li class="breadcrumb-item"><a href="{{ route('teacher.dashboard') }}" class="text-decoration-none" style="color: var(--sc-text-secondary);">Teacher</a></li>
    <li class="breadcrumb-item active" aria-current="page" style="color: var(--sc-text);">Written Evaluation</li>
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
        <h1 class="h4 fw-semibold mb-1" style="color: var(--sc-navy);">Written Evaluation</h1>
        <p class="mb-0" style="font-size: 0.875rem; color: var(--sc-text-secondary);">
            Grade short-answer and descriptive responses against rubrics and save qualitative feedback.
        </p>
    </div>
    <div class="d-flex align-items-center gap-2">
        <x-sc.badge variant="{{ $summary['pending'] > 0 ? 'warning' : 'success' }}">{{ $summary['state'] }}</x-sc.badge>
        <span class="small fw-semibold sc-tabular-nums">{{ $summary['graded'] }} / {{ $summary['total'] }} graded ({{ $summary['percent'] }}%)</span>
    </div>
</div>

@if($errors->any())
    <x-sc.alert variant="danger" class="mb-4">{{ $errors->first() }}</x-sc.alert>
@endif

<x-sc.card class="mb-4" padding="p-3">
    <form method="GET" action="{{ route('teacher.evaluation.index') }}" class="row g-2 align-items-end">
        <div class="col-md-4">
            <label for="evExam" class="sc-label">Examination</label>
            <select id="evExam" name="exam_id" class="form-select sc-input">
                <option value="">All My Examinations</option>
                @foreach($exams as $ex)
                    <option value="{{ $ex->id }}" @selected((string)($filters['exam_id'] ?? '') === (string)$ex->id)>{{ $ex->title }}</option>
                @endforeach
            </select>
        </div>
        <div class="col-md-3">
            <label for="evStatus" class="sc-label">Queue Filter</label>
            <select id="evStatus" name="status" class="form-select sc-input">
                <option value="pending" @selected(($filters['status'] ?? 'pending') === 'pending')>Pending Only ({{ $summary['pending'] }})</option>
                <option value="graded" @selected(($filters['status'] ?? '') === 'graded')>Graded ({{ $summary['graded'] }})</option>
                <option value="all" @selected(($filters['status'] ?? '') === 'all')>All Written Items ({{ $summary['total'] }})</option>
            </select>
        </div>
        <div class="col-md-3">
            <label for="evSearch" class="sc-label">Student Search</label>
            <input id="evSearch" name="search" type="text" class="form-control sc-input" value="{{ $filters['search'] ?? '' }}" placeholder="Name or email...">
        </div>
        <div class="col-md-2">
            <x-sc.button type="submit" variant="secondary" class="w-100">Filter Queue</x-sc.button>
        </div>
    </form>
</x-sc.card>

@if($queueItems->isEmpty() && ! $selectedItem)
    <x-sc.empty-state icon="pen-tool" title="No written responses in this queue" description="Submitted written responses matching your filter will appear here for evaluation." />
@else
    <div class="row g-4">
        {{-- Left Queue Rail --}}
        <div class="col-lg-4">
            <x-sc.card title="Grading Queue ({{ $queueItems->count() }})" padding="p-0">
                <div class="list-group list-group-flush" style="max-height: 540px; overflow-y: auto;">
                    @forelse($queueItems as $item)
                        @php
                            $isGraded = $item->answer?->feedback !== null;
                            $isSelected = $selectedItem?->id === $item->id;
                        @endphp
                        <a href="{{ route('teacher.evaluation.index', array_filter(['exam_id' => $filters['exam_id'], 'status' => $filters['status'], 'search' => $filters['search'], 'item' => $item->id])) }}"
                           class="list-group-item list-group-item-action px-3 py-3 {{ $isSelected ? 'bg-light' : '' }}"
                           style="border-left: 3px solid {{ $isSelected ? 'var(--sc-primary)' : 'transparent' }};">
                            <div class="d-flex justify-content-between align-items-start gap-2">
                                <div class="fw-medium small">{{ $item->attempt->student?->name }}</div>
                                <x-sc.badge variant="{{ $isGraded ? 'success' : 'warning' }}">{{ $isGraded ? 'Graded' : 'Pending' }}</x-sc.badge>
                            </div>
                            <div class="text-secondary mt-1" style="font-size: 0.75rem;">
                                {{ $item->attempt->exam?->title }} &bull; Q{{ $item->order_no }} ({{ number_format((float) $item->marks, 2) }} pts)
                            </div>
                        </a>
                    @empty
                        <div class="p-4 text-center small text-secondary">Queue clear for this filter.</div>
                    @endforelse
                </div>
            </x-sc.card>
        </div>

        {{-- Right Workspace --}}
        <div class="col-lg-8">
            @if($selectedItem)
                @php
                    $ver = $selectedItem->questionVersion;
                    $ans = $selectedItem->answer;
                    $fb = $ans?->feedback;
                    $maxMarks = (float) $selectedItem->marks;
                @endphp
                <x-sc.card>
                    <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 pb-3 mb-3 border-bottom" style="border-color: var(--sc-border) !important;">
                        <div>
                            <div class="fw-semibold" style="color: var(--sc-navy);">{{ $selectedItem->attempt->student?->name }} ({{ $selectedItem->attempt->student?->email }})</div>
                            <div class="small text-secondary">{{ $selectedItem->attempt->exam?->title }} &bull; Attempt #{{ $selectedItem->attempt->attempt_number }} &bull; Question {{ $selectedItem->order_no }} ({{ $ver->type->label() }})</div>
                        </div>
                        <x-sc.badge variant="info">Max Marks: {{ number_format($maxMarks, 2) }}</x-sc.badge>
                    </div>

                    <div class="mb-3">
                        <div class="small fw-semibold text-secondary mb-1">Question Prompt</div>
                        <p class="fw-medium mb-0" style="font-size: 1rem;">{{ $ver->body }}</p>
                    </div>

                    @if($ver->rubric_text)
                        <div class="p-3 rounded-2 border mb-3 small" style="background: var(--sc-bg); border-color: var(--sc-border) !important;">
                            <div class="fw-semibold mb-1" style="color: var(--sc-navy);">Grading Rubric Guidance</div>
                            <div style="white-space: pre-line;">{{ $ver->rubric_text }}</div>
                        </div>
                    @endif

                    <div class="mb-4">
                        <div class="small fw-semibold text-secondary mb-1">Student Response</div>
                        <div class="p-3 rounded-2 border" style="background: #FFFFFF; border-color: var(--sc-border-strong) !important; min-height: 96px; white-space: pre-line; font-size: 0.9375rem;">{{ filled($ans?->answer_text) ? $ans->answer_text : 'No written response submitted by student.' }}</div>
                    </div>

                    @if($fb)
                        <x-sc.alert variant="info" class="mb-3">
                            Currently graded at <strong>{{ number_format((float) $fb->marks, 2) }} / {{ number_format($maxMarks, 2) }}</strong> by {{ $fb->teacher?->name }}. Saving updates scores cleanly and creates an audit record.
                        </x-sc.alert>
                    @endif

                    <form method="POST" action="{{ route('teacher.evaluation.grade', $selectedItem) }}">
                        @csrf
                        <input type="hidden" name="filter_exam_id" value="{{ $filters['exam_id'] }}">
                        <input type="hidden" name="filter_status" value="{{ $filters['status'] }}">

                        <div class="row g-3 mb-3">
                            <div class="col-md-4">
                                <x-sc.input id="awardedMarks" name="marks" label="Awarded Marks (0 – {{ number_format($maxMarks, 2) }})" type="number" step="0.25" min="0" max="{{ $maxMarks }}" :value="old('marks', $fb?->marks ?? '')" required />
                            </div>
                            <div class="col-md-8">
                                <label for="feedbackText" class="sc-label">Instructor Feedback (Visible upon Result Release)</label>
                                <textarea id="feedbackText" name="feedback_text" rows="3" class="form-control sc-input" placeholder="Constructive explanation, strengths, or deduction rationale...">{{ old('feedback_text', $fb?->feedback_text ?? '') }}</textarea>
                            </div>
                        </div>

                        <div class="d-flex justify-content-end gap-2">
                            <x-sc.button type="submit" variant="{{ $nextPendingId ? 'secondary' : 'primary' }}">Save Grade</x-sc.button>
                            @if($nextPendingId)
                                <button type="submit" name="next_item_id" value="{{ $nextPendingId }}" class="btn sc-btn sc-btn-primary">Save &amp; Next Pending</button>
                            @endif
                        </div>
                    </form>
                </x-sc.card>
            @endif
        </div>
    </div>
@endif
@endsection
