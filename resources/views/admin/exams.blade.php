@extends('layouts.portal', ['portalRole' => 'admin', 'activeNav' => 'exams'])

@section('title', 'Examinations Oversight — SafeClick')

@section('breadcrumbs')
    <li class="breadcrumb-item"><a href="{{ route('admin.dashboard') }}" class="text-decoration-none" style="color: var(--sc-text-secondary);">Admin</a></li>
    <li class="breadcrumb-item active" aria-current="page" style="color: var(--sc-text);">Examinations</li>
@endsection

@section('account_menu')
    @include('admin.partials.account-menu')
@endsection

@section('content')
<div class="mb-4">
    <h1 class="h4 fw-semibold mb-1" style="color: var(--sc-navy);">Examinations</h1>
    <p class="mb-0" style="font-size: 0.875rem; color: var(--sc-text-secondary);">Institution-wide examination schedule and status oversight.</p>
</div>

<x-sc.card class="mb-4" padding="p-3">
    <form method="GET" action="{{ route('admin.exams.index') }}" class="row g-2 align-items-end">
        <div class="col-md-5">
            <label for="examSearch" class="sc-label">Search Title</label>
            <input id="examSearch" name="search" type="text" class="form-control sc-input" value="{{ $filters['search'] ?? '' }}" placeholder="Search examination title...">
        </div>
        <div class="col-md-3">
            <label for="examStatus" class="sc-label">Status</label>
            <select id="examStatus" name="status" class="form-select sc-input">
                <option value="">All Statuses</option>
                @foreach(['draft', 'published', 'active', 'closed', 'archived'] as $st)
                    <option value="{{ $st }}" @selected(($filters['status'] ?? '') === $st)>{{ ucfirst($st) }}</option>
                @endforeach
            </select>
        </div>
        <div class="col-md-2">
            <label for="examSubject" class="sc-label">Subject</label>
            <select id="examSubject" name="subject_id" class="form-select sc-input">
                <option value="">All Subjects</option>
                @foreach($subjects as $sub)
                    <option value="{{ $sub->id }}" @selected((string)($filters['subject_id'] ?? '') === (string)$sub->id)>{{ $sub->name }}</option>
                @endforeach
            </select>
        </div>
        <div class="col-md-2">
            <x-sc.button type="submit" variant="secondary" class="w-100">Filter</x-sc.button>
        </div>
    </form>
</x-sc.card>

@if($exams->isEmpty())
    <x-sc.empty-state icon="file-text" title="No examinations created yet" description="Examinations authored by teachers in Phase 7+ will appear here with real schedules and attempt summaries." />
@else
    <x-sc.table :headers="['Title', 'Instructor', 'Subject', 'Window (UTC)', 'Duration', 'Secure Mode', 'Status']">
        @foreach($exams as $exam)
            <tr>
                <td class="fw-medium">{{ $exam->title }}</td>
                <td>{{ $exam->creator?->name }}</td>
                <td>{{ $exam->subject?->name ?? 'General' }}</td>
                <td class="sc-tabular-nums">{{ $exam->start_at?->format('Y-m-d H:i') }} &ndash; {{ $exam->end_at?->format('Y-m-d H:i') }}</td>
                <td class="sc-tabular-nums">{{ (int) ($exam->duration_seconds / 60) }} min</td>
                <td><x-sc.badge variant="{{ $exam->secure_mode_enabled ? 'info' : 'neutral' }}">{{ $exam->secure_mode_enabled ? 'Enabled' : 'Standard' }}</x-sc.badge></td>
                <td><x-sc.badge variant="{{ $exam->status->badgeVariant() }}">{{ $exam->status->label() }}</x-sc.badge></td>
            </tr>
        @endforeach
        <x-slot:footer>
            {{ $exams->links() }}
        </x-slot:footer>
    </x-sc.table>
@endif
@endsection
