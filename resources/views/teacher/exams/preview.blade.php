@extends('layouts.portal', ['portalRole' => 'teacher', 'activeNav' => 'exams'])

@section('title', 'Exam Preview: ' . $exam->title . ' — SafeClick')

@section('breadcrumbs')
    <li class="breadcrumb-item"><a href="{{ route('teacher.dashboard') }}" class="text-decoration-none" style="color: var(--sc-text-secondary);">Teacher</a></li>
    <li class="breadcrumb-item"><a href="{{ route('teacher.exams.index') }}" class="text-decoration-none" style="color: var(--sc-text-secondary);">My Examinations</a></li>
    <li class="breadcrumb-item active" aria-current="page" style="color: var(--sc-text);">Preview</li>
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
<x-sc.alert variant="info" class="mb-4">
    <strong>Teacher Preview Mode</strong> — Inspecting examination layout and rules in memory. Zero student attempt records are created.
</x-sc.alert>

<div class="d-flex align-items-center justify-content-between flex-wrap gap-2 mb-4">
    <div>
        <div class="d-flex align-items-center gap-2 mb-1">
            <h1 class="h4 fw-semibold mb-0" style="color: var(--sc-navy);">{{ $exam->title }}</h1>
            <x-sc.badge variant="{{ $exam->status->badgeVariant() }}">{{ $exam->status->label() }}</x-sc.badge>
        </div>
        @if($exam->description)
            <p class="mb-0" style="font-size: 0.875rem; color: var(--sc-text-secondary);">{{ $exam->description }}</p>
        @endif
    </div>
    <div class="d-flex gap-2">
        @if($exam->shuffle_questions || $exam->shuffle_options)
            <x-sc.button href="{{ route('teacher.exams.preview', ['exam' => $exam, 'shuffled' => $simulatedShuffle ? 0 : 1]) }}" variant="secondary">
                {{ $simulatedShuffle ? 'Show Base Order' : 'Simulate Shuffled Order' }}
            </x-sc.button>
        @endif
        @if($exam->isEditableDraft())
            <x-sc.button href="{{ route('teacher.exams.edit', ['exam' => $exam, 'step' => 7]) }}" variant="primary">Return to Builder</x-sc.button>
        @else
            <x-sc.button href="{{ route('teacher.exams.index') }}" variant="secondary">Back to Examinations</x-sc.button>
        @endif
    </div>
</div>

{{-- Simulated Distraction-Minimized Exam Room Header --}}
<div class="rounded-3 px-4 py-3 mb-4 d-flex align-items-center justify-content-between flex-wrap gap-3" style="background: var(--sc-navy); color: #F8FAFC;">
    <div class="d-flex align-items-center gap-3">
        <img src="{{ asset('assets/brand/safeclick-icon.svg') }}" alt="SafeClick" width="24" height="24">
        <div>
            <div class="fw-semibold" style="font-size: 0.9375rem;">{{ $exam->title }}</div>
            <div style="font-size: 0.75rem; color: #94A3B8;">{{ $questionCount }} Questions &bull; {{ number_format($totalMarks, 2) }} Total Marks &bull; Pass: {{ number_format($passMarks, 2) }} ({{ number_format((float) $exam->pass_threshold_percent, 0) }}%)</div>
        </div>
    </div>
    <div class="d-flex align-items-center gap-3">
        <span class="px-2 py-1 rounded-2 sc-tabular-nums fw-semibold" style="background: rgba(45, 212, 191, 0.14); color: #2DD4BF; font-size: 0.9375rem;">
            {{ sprintf('%02d:00', (int) ($exam->duration_seconds / 60)) }}
        </span>
        <span class="badge bg-secondary-subtle text-dark">Preview Only</span>
    </div>
</div>

@if($exam->instructions)
    <x-sc.card title="Student Instructions" class="mb-4">
        <p class="mb-0" style="white-space: pre-line; font-size: 0.875rem;">{{ $exam->instructions }}</p>
    </x-sc.card>
@endif

@if($questions->isEmpty())
    <x-sc.empty-state icon="database" title="No questions selected yet" description="Add manual questions or random pool rules in Step 2 of the Exam Builder." />
@else
    <div class="d-flex flex-column gap-3">
        @foreach($questions as $item)
            @php $ver = $item['version']; @endphp
            <x-sc.card>
                <div class="d-flex align-items-center justify-content-between flex-wrap gap-2 mb-3">
                    <div class="d-flex align-items-center gap-2">
                        <span class="fw-semibold sc-tabular-nums" style="color: var(--sc-navy);">Question {{ $item['display_no'] }}</span>
                        <x-sc.badge variant="info">{{ $ver->type->label() }}</x-sc.badge>
                        <x-sc.badge variant="neutral">{{ $ver->difficulty->label() }}</x-sc.badge>
                        <x-sc.badge variant="neutral">{{ $item['selection_source'] === 'rule' ? 'Pool Rule' : 'Manual' }}</x-sc.badge>
                    </div>
                    <span class="fw-semibold sc-tabular-nums" style="color: var(--sc-primary);">{{ number_format($item['marks'], 2) }} Marks</span>
                </div>

                <p class="fw-medium mb-3" style="font-size: 1rem; color: var(--sc-text);">{{ $ver->body }}</p>

                @if($item['options']->isNotEmpty())
                    <div class="d-flex flex-column gap-2">
                        @foreach($item['options'] as $optIdx => $opt)
                            <div class="p-2 px-3 rounded-2 border d-flex justify-content-between align-items-center" style="border-color: var(--sc-border) !important; background: var(--sc-bg);">
                                <span style="font-size: 0.875rem;">{{ chr(65 + $optIdx) }}. {{ $opt->option_text }}</span>
                                @if($opt->is_correct)
                                    <x-sc.badge variant="success">Answer Key</x-sc.badge>
                                @endif
                            </div>
                        @endforeach
                    </div>
                @else
                    <div class="p-3 rounded-2 border" style="border-style: dashed !important; border-color: var(--sc-border) !important; color: var(--sc-text-secondary); font-size: 0.875rem;">
                        Student written response input area ({{ $ver->type->label() }})
                    </div>
                @endif
            </x-sc.card>
        @endforeach
    </div>
@endif
@endsection
