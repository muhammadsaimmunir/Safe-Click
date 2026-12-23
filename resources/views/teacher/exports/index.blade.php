@extends('layouts.portal', ['portalRole' => 'teacher', 'activeNav' => 'exports'])

@section('title', 'Exports & Reports — SafeClick')

@section('breadcrumbs')
    <li class="breadcrumb-item"><a href="{{ route('teacher.dashboard') }}" class="text-decoration-none" style="color: var(--sc-text-secondary);">Teacher</a></li>
    <li class="breadcrumb-item active" aria-current="page" style="color: var(--sc-text);">Exports</li>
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
    <h1 class="h4 fw-semibold mb-1" style="color: var(--sc-navy);">Authorized Report Exports</h1>
    <p class="mb-0" style="font-size: 0.875rem; color: var(--sc-text-secondary);">
        Download formula-safe UTF-8 CSV reports (and optional XLSX when enabled on host) strictly scoped to your classes and examinations.
    </p>
</div>

<x-sc.alert variant="info" class="mb-4">
    <strong>Spreadsheet Formula Safety &amp; Scope Policy (BR-09):</strong> Cells beginning with formula prefixes (<code>=</code>, <code>+</code>, <code>-</code>, <code>@</code>, tab, CR) are safely quoted before streaming, and every export action is logged in the immutable audit trail.
</x-sc.alert>

<div class="row g-4">
    {{-- Exam Results Export --}}
    <div class="col-lg-4">
        <x-sc.card title="Examination Results" subtitle="Detailed score, status, and release timestamps" class="h-100">
            @if($exams->isEmpty())
                <p class="small text-secondary mb-0">No examinations created yet.</p>
            @else
                <form id="scExamExportForm" method="GET" action="{{ route('teacher.exams.results.export.csv', $exams->first()) }}">
                    <div class="mb-3">
                        <label for="expExamId" class="sc-label">Examination</label>
                        <select id="expExamId" class="form-select sc-input">
                            @foreach($exams as $ex)
                                <option value="{{ $ex->id }}"
                                        data-csv-url="{{ route('teacher.exams.results.export.csv', $ex) }}"
                                        data-xlsx-url="{{ route('teacher.exams.results.export.xlsx', $ex) }}">
                                    {{ $ex->title }} ({{ $ex->status->label() }})
                                </option>
                            @endforeach
                        </select>
                    </div>
                    <div class="mb-3">
                        <label for="expExamStatus" class="sc-label">Attempt Scope</label>
                        <select id="expExamStatus" name="status" class="form-select sc-input">
                            <option value="all">All Finalized Attempts</option>
                            <option value="graded_only">Graded Only</option>
                            <option value="released_only">Released Only</option>
                        </select>
                    </div>
                    <div class="mb-3">
                        <label for="expExamClass" class="sc-label">Filter by Class (Optional)</label>
                        <select id="expExamClass" name="class_id" class="form-select sc-input">
                            <option value="">All Assigned Students</option>
                            @foreach($classes as $cls)
                                <option value="{{ $cls->id }}">{{ $cls->name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="d-grid gap-2">
                        <x-sc.button type="submit" variant="primary">Download CSV</x-sc.button>
                        @if($xlsxSupported)
                            <button type="button" id="scDownloadXlsxBtn" class="btn sc-btn sc-btn-secondary">Download XLSX</button>
                        @else
                            <span class="small text-secondary text-center">Optional XLSX disabled (PhpSpreadsheet not installed)</span>
                        @endif
                    </div>
                </form>
            @endif
        </x-sc.card>
    </div>

    {{-- Class Progress Export --}}
    <div class="col-lg-4">
        <x-sc.card title="Class Progress Summary" subtitle="Student completion and average scores per class" class="h-100">
            @if($classes->isEmpty())
                <p class="small text-secondary mb-0">No active classes assigned to you.</p>
            @else
                <form id="scClassExportForm" method="GET" action="{{ route('teacher.classes.progress.export.csv', $classes->first()) }}">
                    <div class="mb-3">
                        <label for="expClassId" class="sc-label">Assigned Class</label>
                        <select id="expClassId" class="form-select sc-input">
                            @foreach($classes as $cls)
                                <option value="{{ $cls->id }}" data-csv-url="{{ route('teacher.classes.progress.export.csv', $cls) }}">
                                    {{ $cls->name }} ({{ $cls->students_count }} students)
                                </option>
                            @endforeach
                        </select>
                    </div>
                    <div class="d-grid">
                        <x-sc.button type="submit" variant="primary">Download Class Progress CSV</x-sc.button>
                    </div>
                </form>
            @endif
        </x-sc.card>
    </div>

    {{-- Attempt & Interruption Summary Export --}}
    <div class="col-lg-4">
        <x-sc.card title="Attempt & Interruption Summary" subtitle="Cross-exam attempt status and observation counts" class="h-100">
            <form method="GET" action="{{ route('teacher.attempts.export.csv') }}">
                <div class="mb-3">
                    <label for="attExpExam" class="sc-label">Examination (Optional)</label>
                    <select id="attExpExam" name="exam_id" class="form-select sc-input">
                        <option value="">All My Examinations</option>
                        @foreach($exams as $ex)
                            <option value="{{ $ex->id }}">{{ $ex->title }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="mb-3">
                    <label for="attExpStatus" class="sc-label">Attempt Status (Optional)</label>
                    <select id="attExpStatus" name="status" class="form-select sc-input">
                        <option value="">All Statuses</option>
                        @foreach(['in_progress', 'auto_submitted', 'pending_review', 'graded', 'released'] as $st)
                            <option value="{{ $st }}">{{ ucwords(str_replace('_', ' ', $st)) }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="d-grid">
                    <x-sc.button type="submit" variant="primary">Download Attempt Summary CSV</x-sc.button>
                </div>
            </form>
        </x-sc.card>
    </div>
</div>

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', function () {
    const examSelect = document.getElementById('expExamId');
    const examForm = document.getElementById('scExamExportForm');
    const xlsxBtn = document.getElementById('scDownloadXlsxBtn');
    if (examSelect && examForm) {
        examSelect.addEventListener('change', () => {
            const opt = examSelect.selectedOptions[0];
            if (opt?.dataset.csvUrl) examForm.action = opt.dataset.csvUrl;
        });
        if (xlsxBtn) {
            xlsxBtn.addEventListener('click', () => {
                const opt = examSelect.selectedOptions[0];
                if (opt?.dataset.xlsxUrl) {
                    examForm.action = opt.dataset.xlsxUrl;
                    examForm.submit();
                    examForm.action = opt.dataset.csvUrl;
                }
            });
        }
    }

    const classSelect = document.getElementById('expClassId');
    const classForm = document.getElementById('scClassExportForm');
    if (classSelect && classForm) {
        classSelect.addEventListener('change', () => {
            const opt = classSelect.selectedOptions[0];
            if (opt?.dataset.csvUrl) classForm.action = opt.dataset.csvUrl;
        });
    }
});
</script>
@endpush
@endsection
