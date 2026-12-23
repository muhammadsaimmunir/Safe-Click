@extends('layouts.portal', ['portalRole' => 'teacher', 'activeNav' => 'questions'])

@section('title', 'Question Bank — SafeClick')

@section('breadcrumbs')
    <li class="breadcrumb-item"><a href="{{ route('teacher.dashboard') }}" class="text-decoration-none" style="color: var(--sc-text-secondary);">Teacher</a></li>
    <li class="breadcrumb-item active" aria-current="page" style="color: var(--sc-text);">Question Bank</li>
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
        <h1 class="h4 fw-semibold mb-1" style="color: var(--sc-navy);">Question Bank</h1>
        <p class="mb-0" style="font-size: 0.875rem; color: var(--sc-text-secondary);">Create, categorize, preview, and version reusable assessment items.</p>
    </div>
    <div class="d-flex gap-2">
        <x-sc.button href="{{ route('teacher.questions.import') }}" variant="secondary">
            <x-sc.icon name="upload" :size="16" />
            <span>Import CSV</span>
        </x-sc.button>
        <x-sc.button href="{{ route('teacher.questions.create') }}" variant="primary">
            <x-sc.icon name="plus" :size="16" />
            <span>Create Question</span>
        </x-sc.button>
    </div>
</div>

<x-sc.card class="mb-4" padding="p-3">
    <form method="GET" action="{{ route('teacher.questions.index') }}" class="row g-2 align-items-end">
        <div class="col-md-3">
            <label for="qSearch" class="sc-label">Search</label>
            <input id="qSearch" name="search" type="text" class="form-control sc-input" placeholder="Keyword, tag, or source..." value="{{ $filters['search'] ?? '' }}">
        </div>
        <div class="col-md-2">
            <label for="qSubject" class="sc-label">Subject</label>
            <select id="qSubject" name="subject_id" class="form-select sc-input">
                <option value="">All Subjects</option>
                @foreach($subjects as $sub)
                    <option value="{{ $sub->id }}" @selected((string)($filters['subject_id'] ?? '') === (string)$sub->id)>{{ $sub->name }}</option>
                @endforeach
            </select>
        </div>
        <div class="col-md-2">
            <label for="qTopic" class="sc-label">Topic</label>
            <select id="qTopic" name="topic_id" class="form-select sc-input">
                <option value="">All Topics</option>
                @foreach($topics as $top)
                    <option value="{{ $top->id }}" @selected((string)($filters['topic_id'] ?? '') === (string)$top->id)>{{ $top->name }}</option>
                @endforeach
            </select>
        </div>
        <div class="col-md-2">
            <label for="qType" class="sc-label">Type</label>
            <select id="qType" name="type" class="form-select sc-input">
                <option value="">All Types</option>
                @foreach($types as $t)
                    <option value="{{ $t->value }}" @selected(($filters['type'] ?? '') === $t->value)>{{ $t->label() }}</option>
                @endforeach
            </select>
        </div>
        <div class="col-md-1">
            <label for="qDiff" class="sc-label">Level</label>
            <select id="qDiff" name="difficulty" class="form-select sc-input">
                <option value="">All</option>
                @foreach($difficulties as $d)
                    <option value="{{ $d->value }}" @selected(($filters['difficulty'] ?? '') === $d->value)>{{ $d->label() }}</option>
                @endforeach
            </select>
        </div>
        <div class="col-md-1">
            <label for="qStatus" class="sc-label">Status</label>
            <select id="qStatus" name="status" class="form-select sc-input">
                <option value="">All</option>
                <option value="active" @selected(($filters['status'] ?? '') === 'active')>Active</option>
                <option value="archived" @selected(($filters['status'] ?? '') === 'archived')>Archived</option>
            </select>
        </div>
        <div class="col-md-1">
            <x-sc.button type="submit" variant="secondary" class="w-100">Go</x-sc.button>
        </div>
    </form>
</x-sc.card>

@if($questions->isEmpty())
    <x-sc.empty-state icon="database" title="No questions found" description="Create your first question manually or import a validated CSV batch.">
        <x-slot:action>
            <x-sc.button href="{{ route('teacher.questions.create') }}" variant="primary" size="sm">Create Question</x-sc.button>
        </x-slot:action>
    </x-sc.empty-state>
@else
    <x-sc.table :headers="['Question', 'Topic', 'Type', 'Difficulty', 'Marks', 'Ver.', 'Status', 'Actions']">
        @foreach($questions as $q)
            @php $ver = $q->currentVersion; @endphp
            <tr>
                <td style="max-width: 240px;">
                    <div class="fw-medium text-truncate">{{ $ver?->body }}</div>
                    @if($ver?->tags_json)
                        <div style="font-size: 0.75rem; color: var(--sc-text-secondary);">{{ implode(', ', $ver->tags_json) }}</div>
                    @endif
                </td>
                <td>{{ $q->topic?->name }}</td>
                <td><x-sc.badge variant="info">{{ $ver?->type?->label() }}</x-sc.badge></td>
                <td><x-sc.badge variant="neutral">{{ $ver?->difficulty?->label() }}</x-sc.badge></td>
                <td class="sc-tabular-nums">{{ number_format((float) ($ver?->marks ?? 0), 2) }}</td>
                <td class="sc-tabular-nums">v{{ $ver?->version_no ?? 1 }}</td>
                <td><x-sc.badge variant="{{ $q->status === 'active' ? 'success' : 'neutral' }}">{{ ucfirst($q->status) }}</x-sc.badge></td>
                <td>
                    <div class="d-flex gap-1">
                        <x-sc.button variant="ghost" size="sm" data-bs-toggle="modal" data-bs-target="#previewQuestion-{{ $q->id }}">Preview</x-sc.button>
                        <x-sc.button href="{{ route('teacher.questions.edit', $q) }}" variant="secondary" size="sm">Edit</x-sc.button>
                        <form method="POST" action="{{ route('teacher.questions.archive', $q) }}">
                            @csrf
                            @method('PATCH')
                            <x-sc.button type="submit" variant="ghost" size="sm">{{ $q->status === 'active' ? 'Archive' : 'Restore' }}</x-sc.button>
                        </form>
                    </div>
                </td>
            </tr>

            <x-sc.modal id="previewQuestion-{{ $q->id }}" title="Question Preview (v{{ $ver?->version_no ?? 1 }})" size="lg">
                <div class="d-flex flex-wrap gap-2 mb-3">
                    <x-sc.badge variant="info">{{ $ver?->type?->label() }}</x-sc.badge>
                    <x-sc.badge variant="neutral">{{ $ver?->difficulty?->label() }}</x-sc.badge>
                    <x-sc.badge variant="success">{{ number_format((float) ($ver?->marks ?? 0), 2) }} Marks</x-sc.badge>
                </div>
                <p class="fw-medium mb-3" style="font-size: 1rem;">{{ $ver?->body }}</p>
                @if($ver && $ver->options->isNotEmpty())
                    <ul class="list-group mb-3">
                        @foreach($ver->options as $opt)
                            <li class="list-group-item d-flex justify-content-between align-items-center">
                                <span>{{ $opt->option_text }}</span>
                                @if($opt->is_correct)
                                    <x-sc.badge variant="success">Correct</x-sc.badge>
                                @endif
                            </li>
                        @endforeach
                    </ul>
                @endif
                @if($ver?->rubric_text)
                    <div class="p-3 rounded-2 border mb-3" style="background: var(--sc-bg); font-size: 0.875rem;">
                        <strong>Grading Rubric:</strong> {{ $ver->rubric_text }}
                    </div>
                @endif
                @if($ver?->explanation)
                    <div class="p-3 rounded-2 border mb-2" style="background: var(--sc-bg); font-size: 0.875rem;">
                        <strong>Explanation:</strong> {{ $ver->explanation }}
                    </div>
                @endif
                <div style="font-size: 0.75rem; color: var(--sc-text-secondary);">
                    Source: {{ $ver?->source_attribution ?? 'Not specified' }}
                </div>
            </x-sc.modal>
        @endforeach

        <x-slot:footer>
            {{ $questions->links() }}
        </x-slot:footer>
    </x-sc.table>
@endif
@endsection
