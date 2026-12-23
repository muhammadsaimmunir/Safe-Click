@extends('layouts.portal', ['portalRole' => 'teacher', 'activeNav' => 'overview'])

@section('title', 'Teacher Overview — SafeClick')

@section('breadcrumbs')
    <li class="breadcrumb-item active" aria-current="page" style="color: var(--sc-text);">Teacher / Overview</li>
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
        <h1 class="h4 fw-semibold mb-1" style="color: var(--sc-navy);">Teacher Overview</h1>
        <p class="mb-0" style="font-size: 0.875rem; color: var(--sc-text-secondary);">Welcome, {{ $teacher->name }}. Your assigned classes and examinations are synced from the database.</p>
    </div>
    <div class="d-flex gap-2">
        <x-sc.button href="{{ route('teacher.exams.index') }}" variant="secondary">
            <x-sc.icon name="file-text" :size="16" />
            <span>My Examinations</span>
        </x-sc.button>
        <x-sc.button href="{{ route('teacher.exams.create') }}" variant="primary">
            <x-sc.icon name="plus" :size="16" />
            <span>Create Exam</span>
        </x-sc.button>
    </div>
</div>

<div class="row g-3 mb-4">
    <div class="col-md-3">
        <x-sc.card>
            <div class="text-secondary mb-1" style="font-size: 0.8125rem;">Assigned Classes</div>
            <div class="h4 fw-semibold mb-0 sc-tabular-nums">{{ $assignedClasses->count() }}</div>
        </x-sc.card>
    </div>
    <div class="col-md-3">
        <x-sc.card>
            <div class="text-secondary mb-1" style="font-size: 0.8125rem;">Total Examinations</div>
            <div class="h4 fw-semibold mb-0 sc-tabular-nums">{{ $examsCount }}</div>
        </x-sc.card>
    </div>
    <div class="col-md-3">
        <x-sc.card>
            <div class="text-secondary mb-1" style="font-size: 0.8125rem;">Published Exams</div>
            <div class="h4 fw-semibold mb-0 sc-tabular-nums">{{ $publishedExamsCount }}</div>
        </x-sc.card>
    </div>
    <div class="col-md-3">
        <x-sc.card>
            <div class="text-secondary mb-1" style="font-size: 0.8125rem;">Account Status</div>
            <x-sc.badge variant="success">Active</x-sc.badge>
        </x-sc.card>
    </div>
</div>

<div class="mb-4">
    <h2 class="h6 fw-semibold mb-3" style="color: var(--sc-navy);">Recent Examinations</h2>
    @if($recentExams->isEmpty())
        <x-sc.empty-state icon="file-text" title="No examinations scheduled" description="Create your first examination using the multi-step Exam Builder.">
            <x-slot:action>
                <x-sc.button href="{{ route('teacher.exams.create') }}" variant="primary" size="sm">Create Examination</x-sc.button>
            </x-slot:action>
        </x-sc.empty-state>
    @else
        <x-sc.table :headers="['Title', 'Subject', 'Questions', 'Total Marks', 'Window (UTC)', 'Status', 'Actions']">
            @foreach($recentExams as $exam)
                <tr>
                    <td class="fw-medium">{{ $exam->title }}</td>
                    <td>{{ $exam->subject?->name ?? 'General' }}</td>
                    <td class="sc-tabular-nums">{{ $exam->exam_questions_count }}</td>
                    <td class="sc-tabular-nums">{{ number_format((float) $exam->total_marks, 2) }}</td>
                    <td class="sc-tabular-nums">{{ $exam->start_at?->format('Y-m-d H:i') }} &ndash; {{ $exam->end_at?->format('Y-m-d H:i') }}</td>
                    <td><x-sc.badge variant="{{ $exam->status->badgeVariant() }}">{{ $exam->status->label() }}</x-sc.badge></td>
                    <td>
                        <div class="d-flex gap-1">
                            @if($exam->isEditableDraft())
                                <x-sc.button href="{{ route('teacher.exams.edit', $exam) }}" variant="secondary" size="sm">Build</x-sc.button>
                            @endif
                            <x-sc.button href="{{ route('teacher.exams.preview', $exam) }}" variant="ghost" size="sm">Preview</x-sc.button>
                        </div>
                    </td>
                </tr>
            @endforeach
        </x-sc.table>
    @endif
</div>

<div>
    <h2 class="h6 fw-semibold mb-3" style="color: var(--sc-navy);">Assigned Classes</h2>
    @if($assignedClasses->isEmpty())
        <x-sc.empty-state title="No classes assigned yet" description="Contact your administrator to be assigned to academic classes." />
    @else
        <x-sc.table :headers="['Class Name', 'Enrolled Students', 'Status']">
            @foreach($assignedClasses as $class)
                <tr>
                    <td class="fw-medium">{{ $class->name }}</td>
                    <td class="sc-tabular-nums">{{ $class->students_count }}</td>
                    <td><x-sc.badge variant="success">{{ ucfirst($class->status) }}</x-sc.badge></td>
                </tr>
            @endforeach
        </x-sc.table>
    @endif
</div>
@endsection
