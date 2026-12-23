@extends('layouts.portal', ['portalRole' => 'teacher', 'activeNav' => 'exams'])

@section('title', ($exam ? 'Edit Examination: ' . $exam->title : 'Create Examination') . ' — SafeClick')

@section('breadcrumbs')
    <li class="breadcrumb-item"><a href="{{ route('teacher.dashboard') }}" class="text-decoration-none" style="color: var(--sc-text-secondary);">Teacher</a></li>
    <li class="breadcrumb-item"><a href="{{ route('teacher.exams.index') }}" class="text-decoration-none" style="color: var(--sc-text-secondary);">My Examinations</a></li>
    <li class="breadcrumb-item active" aria-current="page" style="color: var(--sc-text);">{{ $exam ? 'Exam Builder' : 'New Examination' }}</li>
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
@php
    $steps = [
        1 => 'Basic Info',
        2 => 'Question Pool',
        3 => 'Marks & Penalty',
        4 => 'Schedule & Rules',
        5 => 'Secure Mode',
        6 => 'Assignments',
        7 => 'Review & Publish',
    ];
    $displayTz = $defaults['display_timezone'] ?? 'UTC';
    $tzObj = new DateTimeZone($displayTz);
    $startLocalVal = old('start_at', $exam?->start_at?->copy()->setTimezone($tzObj)->format('Y-m-d\TH:i') ?? $defaults['start_at_local']);
    $endLocalVal = old('end_at', $exam?->end_at?->copy()->setTimezone($tzObj)->format('Y-m-d\TH:i') ?? $defaults['end_at_local']);
@endphp

<div class="d-flex align-items-center justify-content-between flex-wrap gap-2 mb-4">
    <div>
        <h1 class="h4 fw-semibold mb-1" style="color: var(--sc-navy);">{{ $exam ? $exam->title : 'Create Examination' }}</h1>
        <p class="mb-0" style="font-size: 0.875rem; color: var(--sc-text-secondary);">7-step resumable assessment configuration. Draft saves persist cleanly at every step.</p>
    </div>
    @if($exam)
        <div class="d-flex gap-2">
            <x-sc.button href="{{ route('teacher.exams.preview', $exam) }}" variant="secondary">
                <x-sc.icon name="eye" :size="16" />
                <span>Preview Exam</span>
            </x-sc.button>
        </div>
    @endif
</div>

{{-- Stepper Navigation --}}
<div class="sc-card p-3 mb-4">
    <div class="d-flex flex-wrap gap-2">
        @foreach($steps as $num => $label)
            @if($exam)
                <a href="{{ route('teacher.exams.edit', ['exam' => $exam, 'step' => $num]) }}"
                   class="btn btn-sm {{ $step === $num ? 'sc-btn-primary' : 'sc-btn-secondary' }}">
                    <span class="sc-tabular-nums me-1">{{ $num }}.</span> {{ $label }}
                </a>
            @else
                <span class="btn btn-sm {{ $num === 1 ? 'sc-btn-primary' : 'sc-btn-ghost disabled' }}">
                    <span class="sc-tabular-nums me-1">{{ $num }}.</span> {{ $label }}
                </span>
            @endif
        @endforeach
    </div>
</div>

@if($errors->any())
    <x-sc.alert variant="danger" class="mb-4">{{ $errors->first() }}</x-sc.alert>
@endif

@if($step === 1 || ! $exam)
    {{-- STEP 1: Basic Information & Instructions --}}
    <form method="POST" action="{{ $exam ? route('teacher.exams.update', $exam) : route('teacher.exams.store') }}">
        @csrf
        @if($exam)
            @method('PUT')
        @endif
        <input type="hidden" name="step" value="1">
        <input type="hidden" name="next_step" value="2">

        <x-sc.card title="Step 1 — Basic Information & Instructions">
            <div class="row g-3">
                <div class="col-md-8">
                    <x-sc.input id="ex_title" name="title" label="Examination Title" :value="old('title', $exam?->title)" placeholder="e.g., Data Structures Midterm Assessment" required />
                </div>
                <div class="col-md-4">
                    <label for="ex_subject" class="sc-label">Subject Context</label>
                    <select id="ex_subject" name="subject_id" class="form-select sc-input">
                        <option value="">General / Multi-Subject</option>
                        @foreach($subjects as $sub)
                            <option value="{{ $sub->id }}" @selected((string)old('subject_id', $exam?->subject_id) === (string)$sub->id)>{{ $sub->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-12">
                    <label for="ex_desc" class="sc-label">Description (Internal &amp; Overview)</label>
                    <textarea id="ex_desc" name="description" rows="2" class="form-control sc-input" placeholder="Scope, syllabus topics, or cohort note...">{{ old('description', $exam?->description) }}</textarea>
                </div>
                <div class="col-12">
                    <label for="ex_inst" class="sc-label">Student Pre-Exam Instructions</label>
                    <textarea id="ex_inst" name="instructions" rows="4" class="form-control sc-input" placeholder="Instructions displayed on the Exam Briefing screen before Start Exam...">{{ old('instructions', $exam?->instructions ?? 'Ensure a stable connection. Exiting fullscreen triggers a 10-second return notice and logs an event for instructor review.') }}</textarea>
                </div>
            </div>

            <div class="d-flex justify-content-end gap-2 mt-4">
                <x-sc.button type="submit" variant="primary">{{ $exam ? 'Save & Continue to Questions' : 'Create Draft & Continue' }}</x-sc.button>
            </div>
        </x-sc.card>
    </form>

@elseif($step === 2)
    {{-- STEP 2: Manual Selection & Randomized Pool Rules --}}
    @php
        $pinnedManualMap = $exam->examQuestions->where('selection_source', 'manual')->keyBy(fn ($eq) => $eq->questionVersion?->question_id);
        $existingRules = $exam->selectionRules->values();
    @endphp
    <form method="POST" action="{{ route('teacher.exams.update', $exam) }}" id="step2SelectionForm">
        @csrf
        @method('PUT')
        <input type="hidden" name="step" value="2">
        <input type="hidden" name="next_step" value="3">

        <div class="row g-4">
            <div class="col-lg-8">
                <x-sc.card title="Step 2 — Question Selection & Random Pool Rules" class="mb-4">
                    <div class="mb-3">
                        <label for="selMode" class="sc-label">Selection Strategy</label>
                        <select id="selMode" name="selection_mode" class="form-select sc-input">
                            @foreach($selectionModes as $mode)
                                <option value="{{ $mode->value }}" @selected(old('selection_mode', $exam->selection_mode->value) === $mode->value)>{{ $mode->label() }}</option>
                            @endforeach
                        </select>
                    </div>

                    <h3 class="h6 fw-semibold mt-4 mb-2">Random Question Pool Rules</h3>
                    <p class="small text-secondary mb-3">Server strictly validates pool sufficiency before saving or publishing—never silently returning fewer questions.</p>

                    <div id="poolRulesContainer" class="d-flex flex-column gap-2 mb-3">
                        @forelse($existingRules as $idx => $rule)
                            @include('teacher.exams.partials.pool-rule-row', ['index' => $idx, 'rule' => $rule, 'availability' => $poolSummary[$idx] ?? null])
                        @empty
                            @include('teacher.exams.partials.pool-rule-row', ['index' => 0, 'rule' => null, 'availability' => null])
                        @endforelse
                    </div>

                    <button type="button" id="addRuleRowBtn" class="btn btn-sm sc-btn-secondary mb-4">
                        <x-sc.icon name="plus" :size="14" />
                        <span>Add Pool Rule</span>
                    </button>

                    <h3 class="h6 fw-semibold mb-2">Manual Question Bank Selection</h3>
                    @if($bankQuestions->isEmpty())
                        <x-sc.alert variant="warning">Your Question Bank has no active questions yet. Create or import questions before selecting manually.</x-sc.alert>
                    @else
                        <div class="table-responsive border rounded-2" style="max-height: 360px; border-color: var(--sc-border) !important;">
                            <table class="sc-table mb-0">
                                <thead>
                                    <tr>
                                        <th style="width: 40px;">Pick</th>
                                        <th>Question</th>
                                        <th>Topic &amp; Level</th>
                                        <th style="width: 110px;">Marks</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach($bankQuestions as $q)
                                        @php $pinned = $pinnedManualMap->get($q->id); @endphp
                                        <tr>
                                            <td>
                                                <input type="checkbox" class="form-check-input manual-q-check" name="manual_question_ids[]" value="{{ $q->id }}" @checked($pinned !== null)>
                                            </td>
                                            <td style="max-width: 340px;">
                                                <div class="small fw-medium text-truncate">{{ $q->currentVersion?->body }}</div>
                                                <div style="font-size: 0.75rem; color: var(--sc-text-secondary);">{{ $q->currentVersion?->type?->label() }}</div>
                                            </td>
                                            <td class="small">{{ $q->topic?->name }} &bull; {{ $q->currentVersion?->difficulty?->label() }}</td>
                                            <td>
                                                <input type="number" step="0.25" min="0.25" class="form-control form-control-sm sc-input" name="manual_marks[{{ $q->id }}]" value="{{ $pinned?->marks ?? $q->currentVersion?->marks }}">
                                            </td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    @endif

                    <div class="d-flex justify-content-between mt-4">
                        <x-sc.button href="{{ route('teacher.exams.edit', ['exam' => $exam, 'step' => 1]) }}" variant="ghost">Back</x-sc.button>
                        <x-sc.button type="submit" variant="primary">Save Selection &amp; Continue</x-sc.button>
                    </div>
                </x-sc.card>
            </div>

            <div class="col-lg-4">
                <x-sc.card title="Selected Snapshot Summary">
                    <div class="d-flex justify-content-between mb-2 small">
                        <span class="text-secondary">Pinned Questions</span>
                        <span class="fw-semibold sc-tabular-nums">{{ $exam->examQuestions->count() }}</span>
                    </div>
                    <div class="d-flex justify-content-between mb-3 small">
                        <span class="text-secondary">Computed Total Marks</span>
                        <span class="fw-semibold sc-tabular-nums" style="color: var(--sc-primary);">{{ number_format((float) $exam->total_marks, 2) }}</span>
                    </div>
                    @if($exam->selectionRules->isNotEmpty())
                        <button type="submit" form="regeneratePoolForm" class="btn btn-sm sc-btn-secondary w-100">Regenerate Random Pool</button>
                    @endif
                </x-sc.card>
            </div>
        </div>
    </form>

    @if($exam->selectionRules->isNotEmpty())
        <form id="regeneratePoolForm" method="POST" action="{{ route('teacher.exams.regenerate-pool', $exam) }}" class="d-none">
            @csrf
        </form>
    @endif

@elseif($step === 3)
    {{-- STEP 3: Duration, Marks, Pass Threshold & Negative Marking --}}
    <form method="POST" action="{{ route('teacher.exams.update', $exam) }}">
        @csrf
        @method('PUT')
        <input type="hidden" name="step" value="3">
        <input type="hidden" name="next_step" value="4">

        <x-sc.card title="Step 3 — Duration, Pass Threshold & Negative Marking">
            <div class="row g-3">
                <div class="col-md-4">
                    <x-sc.input id="ex_dur" name="duration_minutes" label="Exam Duration (Minutes)" type="number" min="1" max="600" :value="old('duration_minutes', (int) round($exam->duration_seconds / 60))" required />
                </div>
                <div class="col-md-4">
                    <x-sc.input id="ex_pass" name="pass_threshold_percent" label="Pass Threshold (%)" type="number" step="0.5" min="0" max="100" :value="old('pass_threshold_percent', (float) $exam->pass_threshold_percent)" required />
                </div>
                <div class="col-md-4">
                    <div class="p-3 rounded-2 border h-100" style="border-color: var(--sc-border) !important; background: var(--sc-bg);">
                        <div class="small text-secondary">Server Total Marks</div>
                        <div class="h5 fw-semibold mb-0 sc-tabular-nums" style="color: var(--sc-navy);">{{ number_format((float) $exam->total_marks, 2) }} pts</div>
                    </div>
                </div>
                <div class="col-md-6">
                    <label class="form-check d-flex align-items-center gap-2 mt-2">
                        <input class="form-check-input" type="checkbox" name="negative_marking_enabled" value="1" @checked(old('negative_marking_enabled', (float) $exam->negative_marking_ratio > 0))>
                        <span class="fw-medium small">Enable negative marking for wrong objective MCQs</span>
                    </label>
                    <div class="form-text">Unanswered MCQs and written questions always incur zero penalty; total exam score is floored at 0.00.</div>
                </div>
                <div class="col-md-6">
                    <x-sc.input id="ex_neg_ratio" name="negative_marking_ratio" label="Penalty Ratio (Fraction of Question Marks)" type="number" step="0.05" min="0" max="1" :value="old('negative_marking_ratio', (float) $exam->negative_marking_ratio > 0 ? (float) $exam->negative_marking_ratio : 0.25)" />
                </div>
            </div>

            <div class="d-flex justify-content-between mt-4">
                <x-sc.button href="{{ route('teacher.exams.edit', ['exam' => $exam, 'step' => 2]) }}" variant="ghost">Back</x-sc.button>
                <x-sc.button type="submit" variant="primary">Save &amp; Continue to Schedule</x-sc.button>
            </div>
        </x-sc.card>
    </form>

@elseif($step === 4)
    {{-- STEP 4: Scheduling, Attempt Limits & Randomization --}}
    <form method="POST" action="{{ route('teacher.exams.update', $exam) }}">
        @csrf
        @method('PUT')
        <input type="hidden" name="step" value="4">
        <input type="hidden" name="next_step" value="5">
        <input type="hidden" name="window_timezone" value="{{ $displayTz }}">

        <x-sc.card title="Step 4 — Availability Window ({{ $displayTz }}), Attempts & Randomization">
            <div class="row g-3">
                <div class="col-md-4">
                    <label for="ex_start" class="sc-label">Availability Start ({{ $displayTz }})</label>
                    <input id="ex_start" type="datetime-local" name="start_at" class="form-control sc-input" value="{{ $startLocalVal }}" required>
                </div>
                <div class="col-md-4">
                    <label for="ex_end" class="sc-label">Availability End ({{ $displayTz }})</label>
                    <input id="ex_end" type="datetime-local" name="end_at" class="form-control sc-input" value="{{ $endLocalVal }}" required>
                </div>
                <div class="col-md-4">
                    <x-sc.input id="ex_limit" name="attempt_limit" label="Max Allowed Attempts" type="number" min="1" max="20" :value="old('attempt_limit', $exam->attempt_limit)" required />
                </div>
                <div class="col-md-6">
                    <label for="ex_release" class="sc-label">Result Release Policy</label>
                    <select id="ex_release" name="release_mode" class="form-select sc-input">
                        @foreach($releaseModes as $rm)
                            <option value="{{ $rm->value }}" @selected(old('release_mode', $exam->release_mode->value) === $rm->value)>{{ $rm->label() }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-6 d-flex flex-column justify-content-center gap-2">
                    <label class="form-check">
                        <input class="form-check-input" type="checkbox" name="shuffle_questions" value="1" @checked(old('shuffle_questions', $exam->shuffle_questions))>
                        <span class="small fw-medium">Shuffle question order per student attempt</span>
                    </label>
                    <label class="form-check">
                        <input class="form-check-input" type="checkbox" name="shuffle_options" value="1" @checked(old('shuffle_options', $exam->shuffle_options))>
                        <span class="small fw-medium">Shuffle MCQ options per student attempt</span>
                    </label>
                </div>
            </div>

            <div class="d-flex justify-content-between mt-4">
                <x-sc.button href="{{ route('teacher.exams.edit', ['exam' => $exam, 'step' => 3]) }}" variant="ghost">Back</x-sc.button>
                <x-sc.button type="submit" variant="primary">Save &amp; Continue to Secure Mode</x-sc.button>
            </div>
        </x-sc.card>
    </form>

@elseif($step === 5)
    {{-- STEP 5: Secure Exam Mode & Interruption Policy --}}
    <form method="POST" action="{{ route('teacher.exams.update', $exam) }}">
        @csrf
        @method('PUT')
        <input type="hidden" name="step" value="5">
        <input type="hidden" name="next_step" value="6">

        <x-sc.card title="Step 5 — Secure Exam Mode & Interruption Policy">
            <x-sc.alert variant="info" class="mb-4">
                Browser controls act as deterrence and monitoring evidence for instructor review—never automated proof of misconduct.
            </x-sc.alert>
            <div class="row g-3">
                <div class="col-md-6 d-flex flex-column gap-2">
                    <label class="form-check">
                        <input class="form-check-input" type="checkbox" name="secure_mode_enabled" value="1" @checked(old('secure_mode_enabled', $exam->secure_mode_enabled))>
                        <span class="small fw-medium">Enable Fullscreen Secure Exam Mode &amp; 10s interruption overlay</span>
                    </label>
                    <label class="form-check">
                        <input class="form-check-input" type="checkbox" name="restrict_copy_paste" value="1" @checked(old('restrict_copy_paste', $exam->policySetting('restrict_copy_paste', true)))>
                        <span class="small fw-medium">Restrict copy/paste &amp; text selection on question stems</span>
                    </label>
                    <label class="form-check">
                        <input class="form-check-input" type="checkbox" name="restrict_context_menu" value="1" @checked(old('restrict_context_menu', $exam->policySetting('restrict_context_menu', true)))>
                        <span class="small fw-medium">Disable context menu &amp; log shortcut attempts</span>
                    </label>
                    <label class="form-check">
                        <input class="form-check-input" type="checkbox" name="timer_continues_during_interruption" value="1" @checked(old('timer_continues_during_interruption', $exam->policySetting('timer_continues_during_interruption', true)))>
                        <span class="small fw-medium">Continue server countdown during fullscreen interruptions</span>
                    </label>
                </div>
                <div class="col-md-6">
                    <x-sc.input id="ex_flag" name="interruption_flag_threshold" label="Teacher Review Flag Threshold (Interruptions)" type="number" min="1" max="50" :value="old('interruption_flag_threshold', $exam->policySetting('interruption_flag_threshold', 3))" required />
                    <label class="form-check mt-2">
                        <input class="form-check-input" type="checkbox" name="show_answer_review_on_release" value="1" @checked(old('show_answer_review_on_release', $exam->policySetting('show_answer_review_on_release', false)))>
                        <span class="small fw-medium">Allow students to view correct answers after result release</span>
                    </label>
                </div>
            </div>

            <div class="d-flex justify-content-between mt-4">
                <x-sc.button href="{{ route('teacher.exams.edit', ['exam' => $exam, 'step' => 4]) }}" variant="ghost">Back</x-sc.button>
                <x-sc.button type="submit" variant="primary">Save &amp; Continue to Assignments</x-sc.button>
            </div>
        </x-sc.card>
    </form>

@elseif($step === 6)
    {{-- STEP 6: Assign Classes, Groups, or Students --}}
    @php
        $selectedClassIds = $exam->assignments->pluck('class_id')->filter()->all();
        $selectedGroupIds = $exam->assignments->pluck('group_id')->filter()->all();
        $selectedStudentIds = $exam->assignments->pluck('student_id')->filter()->all();
    @endphp
    <form method="POST" action="{{ route('teacher.exams.assign.store', $exam) }}">
        @csrf
        <input type="hidden" name="mode" value="sync">
        <input type="hidden" name="return_to_builder" value="1">
        <input type="hidden" name="next_step" value="7">

        <x-sc.card title="Step 6 — Assign Classes, Groups or Individual Students" subtitle="{{ $eligibleStudents->count() }} unique student(s) currently resolved">
            <div class="row g-4">
                <div class="col-md-6">
                    <h3 class="h6 fw-semibold mb-2">Classes</h3>
                    @foreach($classes as $class)
                        <label class="d-flex align-items-center gap-2 p-2 border rounded-2 mb-2" style="border-color: var(--sc-border) !important;">
                            <input type="checkbox" class="form-check-input mt-0" name="class_ids[]" value="{{ $class->id }}" @checked(in_array($class->id, $selectedClassIds, true))>
                            <span class="small fw-medium flex-grow-1">{{ $class->name }}</span>
                            <x-sc.badge variant="neutral">{{ $class->students_count }} students</x-sc.badge>
                        </label>
                    @endforeach
                </div>
                <div class="col-md-6">
                    <h3 class="h6 fw-semibold mb-2">Student Groups</h3>
                    @foreach($groups as $group)
                        <label class="d-flex align-items-center gap-2 p-2 border rounded-2 mb-2" style="border-color: var(--sc-border) !important;">
                            <input type="checkbox" class="form-check-input mt-0" name="group_ids[]" value="{{ $group->id }}" @checked(in_array($group->id, $selectedGroupIds, true))>
                            <span class="small fw-medium flex-grow-1">{{ $group->name }}</span>
                            <x-sc.badge variant="neutral">{{ $group->members_count }} members</x-sc.badge>
                        </label>
                    @endforeach
                </div>
                <div class="col-12">
                    <label for="step6Students" class="sc-label">Individual Students</label>
                    <select id="step6Students" name="student_ids[]" class="form-select sc-input" multiple size="5">
                        @foreach($students as $stu)
                            <option value="{{ $stu->id }}" @selected(in_array($stu->id, $selectedStudentIds, true))>{{ $stu->name }} ({{ $stu->email }})</option>
                        @endforeach
                    </select>
                </div>
            </div>

            <div class="d-flex justify-content-between mt-4">
                <x-sc.button href="{{ route('teacher.exams.edit', ['exam' => $exam, 'step' => 5]) }}" variant="ghost">Back</x-sc.button>
                <x-sc.button type="submit" variant="primary">Save Assignments &amp; Review</x-sc.button>
            </div>
        </x-sc.card>
    </form>

@else
    {{-- STEP 7: Review & Publish --}}
    <x-sc.card title="Step 7 — Pre-Publish Verification Summary">
        <div class="row g-3 mb-4">
            <div class="col-md-3">
                <div class="p-3 rounded-2 border" style="border-color: var(--sc-border) !important;">
                    <div class="small text-secondary">Questions</div>
                    <div class="h5 fw-semibold mb-0 sc-tabular-nums">{{ $preview['questionCount'] }}</div>
                </div>
            </div>
            <div class="col-md-3">
                <div class="p-3 rounded-2 border" style="border-color: var(--sc-border) !important;">
                    <div class="small text-secondary">Total Marks</div>
                    <div class="h5 fw-semibold mb-0 sc-tabular-nums">{{ number_format($preview['totalMarks'], 2) }}</div>
                </div>
            </div>
            <div class="col-md-3">
                <div class="p-3 rounded-2 border" style="border-color: var(--sc-border) !important;">
                    <div class="small text-secondary">Pass Score ({{ number_format((float) $exam->pass_threshold_percent, 0) }}%)</div>
                    <div class="h5 fw-semibold mb-0 sc-tabular-nums">{{ number_format($preview['passMarks'], 2) }}</div>
                </div>
            </div>
            <div class="col-md-3">
                <div class="p-3 rounded-2 border" style="border-color: var(--sc-border) !important;">
                    <div class="small text-secondary">Eligible Students</div>
                    <div class="h5 fw-semibold mb-0 sc-tabular-nums">{{ $eligibleStudents->count() }}</div>
                </div>
            </div>
        </div>

        <dl class="row small mb-4">
            <dt class="col-sm-3 text-secondary">Availability (UTC)</dt>
            <dd class="col-sm-9 sc-tabular-nums">{{ $exam->start_at?->format('Y-m-d H:i') }} to {{ $exam->end_at?->format('Y-m-d H:i') }} ({{ (int) ($exam->duration_seconds / 60) }} min limit)</dd>

            <dt class="col-sm-3 text-secondary">Attempt &amp; Marking</dt>
            <dd class="col-sm-9">{{ $exam->attempt_limit }} attempt(s) &bull; Negative marking ratio: {{ number_format((float) $exam->negative_marking_ratio, 2) }} &bull; Release: {{ $exam->release_mode->label() }}</dd>

            <dt class="col-sm-3 text-secondary">Randomization</dt>
            <dd class="col-sm-9">Questions: {{ $exam->shuffle_questions ? 'Shuffled' : 'Fixed' }} &bull; Options: {{ $exam->shuffle_options ? 'Shuffled' : 'Fixed' }}</dd>

            <dt class="col-sm-3 text-secondary">Secure Mode</dt>
            <dd class="col-sm-9">{{ $exam->secure_mode_enabled ? 'Enabled (10s fullscreen lock, flag threshold '.$exam->policySetting('interruption_flag_threshold', 3).')' : 'Standard Browser Mode' }}</dd>
        </dl>

        <div class="d-flex justify-content-between align-items-center flex-wrap gap-2">
            <x-sc.button href="{{ route('teacher.exams.edit', ['exam' => $exam, 'step' => 6]) }}" variant="ghost">Back</x-sc.button>
            <div class="d-flex gap-2">
                <x-sc.button href="{{ route('teacher.exams.preview', $exam) }}" variant="secondary">Open Full Paper Preview</x-sc.button>
                <form method="POST" action="{{ route('teacher.exams.publish', $exam) }}">
                    @csrf
                    <x-sc.button type="submit" variant="primary">Publish Examination</x-sc.button>
                </form>
            </div>
        </div>
    </x-sc.card>
@endif

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', function () {
    const container = document.getElementById('poolRulesContainer');
    const addBtn = document.getElementById('addRuleRowBtn');
    if (!container || !addBtn) return;

    let ruleIndex = container.querySelectorAll('.sc-pool-rule-row').length;

    const refreshAvailability = async (row) => {
        const badge = row.querySelector('.sc-pool-availability');
        if (!badge) return;

        const payload = {
            topic_id: row.querySelector('[data-rule-field="topic_id"]')?.value || null,
            difficulty: row.querySelector('[data-rule-field="difficulty"]')?.value || null,
            question_type: row.querySelector('[data-rule-field="question_type"]')?.value || null,
            question_count: row.querySelector('[data-rule-field="question_count"]')?.value || 1,
        };

        try {
            const resp = await fetch(@json(route('teacher.exams.pool-check')), {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.content || '',
                    'Accept': 'application/json',
                },
                body: JSON.stringify(payload),
            });
            if (!resp.ok) return;
            const data = await resp.json();
            badge.textContent = `${data.available} matching`;
            badge.className = 'badge sc-pool-availability ' + (data.sufficient ? 'bg-success-subtle text-success' : 'bg-danger-subtle text-danger');
        } catch (err) {
            // Non-blocking UI hint; server enforces pool sufficiency on save/publish.
        }
    };

    container.addEventListener('change', (e) => {
        const row = e.target.closest('.sc-pool-rule-row');
        if (row) refreshAvailability(row);
    });

    container.addEventListener('click', (e) => {
        if (e.target.closest('.sc-remove-rule')) {
            const rows = container.querySelectorAll('.sc-pool-rule-row');
            if (rows.length > 1) {
                e.target.closest('.sc-pool-rule-row').remove();
            }
        }
    });

    addBtn.addEventListener('click', () => {
        const template = container.querySelector('.sc-pool-rule-row');
        if (!template) return;
        const clone = template.cloneNode(true);
        clone.querySelectorAll('[name]').forEach((el) => {
            el.name = el.name.replace(/\[\d+\]/, `[${ruleIndex}]`);
            if (el.tagName === 'SELECT') el.selectedIndex = 0;
            if (el.type === 'number') el.value = '';
        });
        const badge = clone.querySelector('.sc-pool-availability');
        if (badge) {
            badge.textContent = 'Select criteria';
            badge.className = 'badge sc-pool-availability bg-secondary-subtle text-secondary';
        }
        container.appendChild(clone);
        ruleIndex++;
    });
});
</script>
@endpush
@endsection
