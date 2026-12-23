@extends('layouts.portal', ['portalRole' => 'teacher', 'activeNav' => 'exams'])

@section('title', 'My Examinations — SafeClick')

@section('breadcrumbs')
    <li class="breadcrumb-item"><a href="{{ route('teacher.dashboard') }}" class="text-decoration-none" style="color: var(--sc-text-secondary);">Teacher</a></li>
    <li class="breadcrumb-item active" aria-current="page" style="color: var(--sc-text);">My Examinations</li>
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
        <h1 class="h4 fw-semibold mb-1" style="color: var(--sc-navy);">My Examinations</h1>
        <p class="mb-0" style="font-size: 0.875rem; color: var(--sc-text-secondary);">Author, schedule, assign, preview, and manage examination lifecycles.</p>
    </div>
    <x-sc.button href="{{ route('teacher.exams.create') }}" variant="primary">
        <x-sc.icon name="plus" :size="16" />
        <span>Create Examination</span>
    </x-sc.button>
</div>

@if($errors->any())
    <x-sc.alert variant="danger" class="mb-4">{{ $errors->first() }}</x-sc.alert>
@endif

<x-sc.card class="mb-4" padding="p-3">
    <form method="GET" action="{{ route('teacher.exams.index') }}" class="row g-2 align-items-end">
        <div class="col-md-5">
            <label for="exSearch" class="sc-label">Search</label>
            <input id="exSearch" name="search" type="text" class="form-control sc-input" placeholder="Search title or description..." value="{{ $filters['search'] ?? '' }}">
        </div>
        <div class="col-md-3">
            <label for="exSubject" class="sc-label">Subject</label>
            <select id="exSubject" name="subject_id" class="form-select sc-input">
                <option value="">All Subjects</option>
                @foreach($subjects as $sub)
                    <option value="{{ $sub->id }}" @selected((string)($filters['subject_id'] ?? '') === (string)$sub->id)>{{ $sub->name }}</option>
                @endforeach
            </select>
        </div>
        <div class="col-md-2">
            <label for="exStatus" class="sc-label">Status</label>
            <select id="exStatus" name="status" class="form-select sc-input">
                <option value="">All Statuses</option>
                @foreach($statuses as $st)
                    <option value="{{ $st->value }}" @selected(($filters['status'] ?? '') === $st->value)>{{ $st->label() }}</option>
                @endforeach
            </select>
        </div>
        <div class="col-md-2">
            <x-sc.button type="submit" variant="secondary" class="w-100">Filter</x-sc.button>
        </div>
    </form>
</x-sc.card>

@if($exams->isEmpty())
    <x-sc.empty-state icon="file-text" title="No examinations found" description="Create a draft examination using manual selection or random question-pool rules.">
        <x-slot:action>
            <x-sc.button href="{{ route('teacher.exams.create') }}" variant="primary" size="sm">Create Examination</x-sc.button>
        </x-slot:action>
    </x-sc.empty-state>
@else
    <x-sc.table :headers="['Title & Subject', 'Questions / Marks', 'Window (UTC)', 'Policies', 'Status', 'Actions']">
        @foreach($exams as $exam)
            <tr>
                <td>
                    <div class="fw-medium">{{ $exam->title }}</div>
                    <div style="font-size: 0.75rem; color: var(--sc-text-secondary);">
                        {{ $exam->subject?->name ?? 'General' }} &bull; {{ $exam->selection_mode->label() }}
                    </div>
                </td>
                <td class="sc-tabular-nums">
                    <div>{{ $exam->exam_questions_count }} Qs</div>
                    <div style="font-size: 0.75rem; color: var(--sc-text-secondary);">{{ number_format((float) $exam->total_marks, 2) }} marks ({{ number_format((float) $exam->pass_threshold_percent, 0) }}% pass)</div>
                </td>
                <td class="sc-tabular-nums" style="font-size: 0.8125rem;">
                    <div>{{ $exam->start_at?->format('Y-m-d H:i') }}</div>
                    <div style="color: var(--sc-text-secondary);">to {{ $exam->end_at?->format('Y-m-d H:i') }} ({{ (int) ($exam->duration_seconds / 60) }} min)</div>
                </td>
                <td>
                    <div class="d-flex flex-wrap gap-1">
                        <x-sc.badge variant="{{ $exam->secure_mode_enabled ? 'info' : 'neutral' }}">{{ $exam->secure_mode_enabled ? 'Secure Mode' : 'Standard' }}</x-sc.badge>
                        <x-sc.badge variant="neutral">{{ $exam->assignments_count }} target(s)</x-sc.badge>
                    </div>
                </td>
                <td>
                    <x-sc.badge variant="{{ $exam->status->badgeVariant() }}">{{ $exam->status->label() }}</x-sc.badge>
                </td>
                <td>
                    <div class="d-flex flex-wrap gap-1">
                        @if($exam->isEditableDraft())
                            <x-sc.button href="{{ route('teacher.exams.edit', $exam) }}" variant="secondary" size="sm">Edit</x-sc.button>
                        @endif
                        <x-sc.button href="{{ route('teacher.exams.preview', $exam) }}" variant="ghost" size="sm">Preview</x-sc.button>
                        @if(! in_array($exam->status->value, ['closed', 'archived'], true))
                            <x-sc.button href="{{ route('teacher.exams.assign', $exam) }}" variant="ghost" size="sm">Assign</x-sc.button>
                        @endif
                        @if($exam->status->value === 'draft')
                            <form method="POST" action="{{ route('teacher.exams.publish', $exam) }}">
                                @csrf
                                <x-sc.button type="submit" variant="primary" size="sm">Publish</x-sc.button>
                            </form>
                        @endif
                        @if(in_array($exam->status->value, ['published', 'closed'], true))
                            <x-sc.button href="{{ route('teacher.exams.attempts', $exam) }}" variant="secondary" size="sm">Monitor</x-sc.button>
                            <x-sc.button href="{{ route('teacher.evaluation.index', ['exam_id' => $exam->id]) }}" variant="ghost" size="sm">Grade</x-sc.button>
                            <x-sc.button href="{{ route('teacher.exams.results', $exam) }}" variant="ghost" size="sm">Results</x-sc.button>
                        @endif
                        @if($exam->status->value === 'published')
                            <form method="POST" action="{{ route('teacher.exams.close', $exam) }}">
                                @csrf
                                <x-sc.button type="submit" variant="secondary" size="sm">Close</x-sc.button>
                            </form>
                        @endif
                        @if(in_array($exam->status->value, ['draft', 'closed'], true))
                            <form method="POST" action="{{ route('teacher.exams.archive', $exam) }}">
                                @csrf
                                @method('PATCH')
                                <x-sc.button type="submit" variant="ghost" size="sm">Archive</x-sc.button>
                            </form>
                        @endif
                    </div>
                </td>
            </tr>
        @endforeach
        <x-slot:footer>
            <div style="font-size: 0.8125rem; color: var(--sc-text-secondary);">Showing {{ $exams->firstItem() }}–{{ $exams->lastItem() }} of {{ $exams->total() }}</div>
            {{ $exams->links() }}
        </x-slot:footer>
    </x-sc.table>
@endif
@endsection
