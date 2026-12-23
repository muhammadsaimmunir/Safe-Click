@extends('layouts.portal', ['portalRole' => 'teacher', 'activeNav' => 'exams'])

@section('title', 'Assign Examination — SafeClick')

@section('breadcrumbs')
    <li class="breadcrumb-item"><a href="{{ route('teacher.dashboard') }}" class="text-decoration-none" style="color: var(--sc-text-secondary);">Teacher</a></li>
    <li class="breadcrumb-item"><a href="{{ route('teacher.exams.index') }}" class="text-decoration-none" style="color: var(--sc-text-secondary);">My Examinations</a></li>
    <li class="breadcrumb-item active" aria-current="page" style="color: var(--sc-text);">Assignments</li>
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
    $selectedClassIds = $exam->assignments->pluck('class_id')->filter()->all();
    $selectedGroupIds = $exam->assignments->pluck('group_id')->filter()->all();
    $selectedStudentIds = $exam->assignments->pluck('student_id')->filter()->all();
@endphp

<div class="d-flex align-items-center justify-content-between flex-wrap gap-2 mb-4">
    <div>
        <h1 class="h4 fw-semibold mb-1" style="color: var(--sc-navy);">Assign Examination: {{ $exam->title }}</h1>
        <p class="mb-0" style="font-size: 0.875rem; color: var(--sc-text-secondary);">
            Overlapping assignments across classes, student groups, and individual accounts automatically resolve to one access entry per student.
        </p>
    </div>
    <div class="d-flex gap-2">
        @if($exam->isEditableDraft())
            <x-sc.button href="{{ route('teacher.exams.edit', ['exam' => $exam, 'step' => 6]) }}" variant="secondary">Back to Builder</x-sc.button>
        @endif
        <x-sc.button href="{{ route('teacher.exams.index') }}" variant="ghost">All Examinations</x-sc.button>
    </div>
</div>

@if($errors->any())
    <x-sc.alert variant="danger" class="mb-4">{{ $errors->first() }}</x-sc.alert>
@endif

<div class="row g-4">
    <div class="col-lg-7">
        <form method="POST" action="{{ route('teacher.exams.assign.store', $exam) }}">
            @csrf
            <input type="hidden" name="mode" value="sync">

            <x-sc.card title="Target Cohorts & Students" class="mb-4">
                <div class="mb-4">
                    <h3 class="h6 fw-semibold mb-2">Classes</h3>
                    @if($classes->isEmpty())
                        <p class="text-secondary small mb-0">No active classes assigned to you.</p>
                    @else
                        <div class="row g-2">
                            @foreach($classes as $class)
                                <div class="col-md-6">
                                    <label class="d-flex align-items-center gap-2 p-2 border rounded-2" style="border-color: var(--sc-border) !important; cursor: pointer;">
                                        <input type="checkbox" class="form-check-input mt-0" name="class_ids[]" value="{{ $class->id }}" @checked(in_array($class->id, $selectedClassIds, true))>
                                        <span class="small fw-medium flex-grow-1">{{ $class->name }}</span>
                                        <x-sc.badge variant="neutral">{{ $class->students_count }}</x-sc.badge>
                                    </label>
                                </div>
                            @endforeach
                        </div>
                    @endif
                </div>

                <div class="mb-4">
                    <h3 class="h6 fw-semibold mb-2">Student Groups</h3>
                    @if($groups->isEmpty())
                        <p class="text-secondary small mb-0">No student groups available.</p>
                    @else
                        <div class="row g-2">
                            @foreach($groups as $group)
                                <div class="col-md-6">
                                    <label class="d-flex align-items-center gap-2 p-2 border rounded-2" style="border-color: var(--sc-border) !important; cursor: pointer;">
                                        <input type="checkbox" class="form-check-input mt-0" name="group_ids[]" value="{{ $group->id }}" @checked(in_array($group->id, $selectedGroupIds, true))>
                                        <span class="small fw-medium flex-grow-1">{{ $group->name }}</span>
                                        <x-sc.badge variant="neutral">{{ $group->members_count }}</x-sc.badge>
                                    </label>
                                </div>
                            @endforeach
                        </div>
                    @endif
                </div>

                <div class="mb-4">
                    <label for="individualStudents" class="sc-label">Individual Students</label>
                    <select id="individualStudents" name="student_ids[]" class="form-select sc-input" multiple size="6">
                        @foreach($students as $stu)
                            <option value="{{ $stu->id }}" @selected(in_array($stu->id, $selectedStudentIds, true))>{{ $stu->name }} ({{ $stu->email }})</option>
                        @endforeach
                    </select>
                    <div class="form-text">Hold Ctrl / Cmd to select or deselect multiple students.</div>
                </div>

                <div class="d-flex justify-content-end">
                    <x-sc.button type="submit" variant="primary">Save Assignments</x-sc.button>
                </div>
            </x-sc.card>
        </form>
    </div>

    <div class="col-lg-5">
        <x-sc.card title="Resolved Eligible Students ({{ $eligibleStudents->count() }})" subtitle="Deduplicated effective student access roster">
            @if($eligibleStudents->isEmpty())
                <x-sc.empty-state icon="users" title="No students assigned" description="Select at least one class, group, or student to grant access." />
            @else
                <div class="list-group list-group-flush">
                    @foreach($eligibleStudents as $stu)
                        <div class="list-group-item px-0 d-flex justify-content-between align-items-center">
                            <div>
                                <div class="fw-medium small">{{ $stu->name }}</div>
                                <div class="text-secondary" style="font-size: 0.75rem;">{{ $stu->email }}</div>
                            </div>
                            <x-sc.badge variant="success">Eligible</x-sc.badge>
                        </div>
                    @endforeach
                </div>
            @endif
        </x-sc.card>
    </div>
</div>
@endsection
