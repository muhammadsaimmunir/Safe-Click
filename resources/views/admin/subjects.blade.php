@extends('layouts.portal', ['portalRole' => 'admin', 'activeNav' => 'subjects'])

@section('title', 'Subjects Management — SafeClick')

@section('breadcrumbs')
    <li class="breadcrumb-item"><a href="{{ route('admin.dashboard') }}" class="text-decoration-none" style="color: var(--sc-text-secondary);">Admin</a></li>
    <li class="breadcrumb-item active" aria-current="page" style="color: var(--sc-text);">Subjects</li>
@endsection

@section('account_menu')
    @include('admin.partials.account-menu')
@endsection

@section('content')
<div class="d-flex align-items-center justify-content-between flex-wrap gap-2 mb-4">
    <div>
        <h1 class="h4 fw-semibold mb-1" style="color: var(--sc-navy);">Subjects</h1>
        <p class="mb-0" style="font-size: 0.875rem; color: var(--sc-text-secondary);">Organize top-level academic subjects for question categorization.</p>
    </div>
    <x-sc.button variant="primary" data-bs-toggle="modal" data-bs-target="#createSubjectModal">
        <x-sc.icon name="plus" :size="16" />
        <span>Create Subject</span>
    </x-sc.button>
</div>

@if($errors->any())
    <x-sc.alert variant="danger" class="mb-4">{{ $errors->first() }}</x-sc.alert>
@endif

<x-sc.card class="mb-4" padding="p-3">
    <form method="GET" action="{{ route('admin.subjects.index') }}" class="row g-2 align-items-end">
        <div class="col-md-6">
            <label for="subjectSearch" class="sc-label">Search Subjects</label>
            <input id="subjectSearch" name="search" type="text" class="form-control sc-input" placeholder="Search by code or name..." value="{{ $filters['search'] ?? '' }}">
        </div>
        <div class="col-md-4">
            <label for="subjectStatus" class="sc-label">Status</label>
            <select id="subjectStatus" name="status" class="form-select sc-input">
                <option value="">All Statuses</option>
                <option value="active" @selected(($filters['status'] ?? '') === 'active')>Active</option>
                <option value="archived" @selected(($filters['status'] ?? '') === 'archived')>Archived</option>
            </select>
        </div>
        <div class="col-md-2">
            <x-sc.button type="submit" variant="secondary" class="w-100">Filter</x-sc.button>
        </div>
    </form>
</x-sc.card>

@if($subjects->isEmpty())
    <x-sc.empty-state title="No subjects found" description="Create your first academic subject or adjust search filters.">
        <x-slot:action>
            <x-sc.button href="{{ route('admin.subjects.index') }}" variant="secondary" size="sm">Clear Filters</x-sc.button>
        </x-slot:action>
    </x-sc.empty-state>
@else
    <x-sc.table :headers="['Code', 'Subject Name', 'Domains', 'Topics', 'Status', 'Actions']">
        @foreach($subjects as $subject)
            <tr>
                <td class="sc-tabular-nums fw-medium">{{ $subject->code ?? '—' }}</td>
                <td class="fw-medium">{{ $subject->name }}</td>
                <td class="sc-tabular-nums">{{ $subject->domains_count }}</td>
                <td class="sc-tabular-nums">{{ $subject->topics_count }}</td>
                <td>
                    <x-sc.badge variant="{{ $subject->status === 'active' ? 'success' : 'neutral' }}">
                        {{ ucfirst($subject->status) }}
                    </x-sc.badge>
                </td>
                <td>
                    <div class="d-flex gap-2">
                        <x-sc.button variant="secondary" size="sm" data-bs-toggle="modal" data-bs-target="#editSubject-{{ $subject->id }}">Edit</x-sc.button>
                        <form method="POST" action="{{ route('admin.subjects.toggle', $subject) }}">
                            @csrf
                            @method('PATCH')
                            <x-sc.button type="submit" variant="ghost" size="sm">{{ $subject->status === 'active' ? 'Archive' : 'Restore' }}</x-sc.button>
                        </form>
                    </div>
                </td>
            </tr>

            <x-sc.modal id="editSubject-{{ $subject->id }}" title="Edit Subject">
                <form method="POST" action="{{ route('admin.subjects.update', $subject) }}">
                    @csrf
                    @method('PUT')
                    <x-sc.input id="sub_code_{{ $subject->id }}" name="code" label="Subject Code" :value="$subject->code" />
                    <x-sc.input id="sub_name_{{ $subject->id }}" name="name" label="Subject Name" :value="$subject->name" required />
                    <div class="mb-3">
                        <label for="sub_status_{{ $subject->id }}" class="sc-label">Status</label>
                        <select id="sub_status_{{ $subject->id }}" name="status" class="form-select sc-input">
                            <option value="active" @selected($subject->status === 'active')>Active</option>
                            <option value="archived" @selected($subject->status === 'archived')>Archived</option>
                        </select>
                    </div>
                    <div class="d-flex justify-content-end gap-2">
                        <x-sc.button variant="secondary" data-bs-dismiss="modal">Cancel</x-sc.button>
                        <x-sc.button type="submit" variant="primary">Save Subject</x-sc.button>
                    </div>
                </form>
            </x-sc.modal>
        @endforeach

        <x-slot:footer>
            {{ $subjects->links() }}
        </x-slot:footer>
    </x-sc.table>
@endif

<x-sc.modal id="createSubjectModal" title="Create Subject">
    <form method="POST" action="{{ route('admin.subjects.store') }}">
        @csrf
        <x-sc.input name="code" label="Subject Code (Optional)" placeholder="CS-101" />
        <x-sc.input name="name" label="Subject Name" required />
        <input type="hidden" name="status" value="active">
        <div class="d-flex justify-content-end gap-2">
            <x-sc.button variant="secondary" data-bs-dismiss="modal">Cancel</x-sc.button>
            <x-sc.button type="submit" variant="primary">Create Subject</x-sc.button>
        </div>
    </form>
</x-sc.modal>
@endsection
