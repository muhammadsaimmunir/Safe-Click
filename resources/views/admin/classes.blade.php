@extends('layouts.portal', ['portalRole' => 'admin', 'activeNav' => 'classes'])

@section('title', 'Classes & Groups — SafeClick')

@section('breadcrumbs')
    <li class="breadcrumb-item"><a href="{{ route('admin.dashboard') }}" class="text-decoration-none" style="color: var(--sc-text-secondary);">Admin</a></li>
    <li class="breadcrumb-item active" aria-current="page" style="color: var(--sc-text);">Classes &amp; Groups</li>
@endsection

@section('account_menu')
    @include('admin.partials.account-menu')
@endsection

@section('content')
<div class="d-flex align-items-center justify-content-between flex-wrap gap-2 mb-4">
    <div>
        <h1 class="h4 fw-semibold mb-1" style="color: var(--sc-navy);">Classes &amp; Groups</h1>
        <p class="mb-0" style="font-size: 0.875rem; color: var(--sc-text-secondary);">Organize cohorts, assign instructors, and manage student class/group memberships.</p>
    </div>
    <div class="d-flex gap-2">
        <x-sc.button variant="secondary" data-bs-toggle="modal" data-bs-target="#createGroupModal">
            <x-sc.icon name="plus" :size="16" />
            <span>Create Group</span>
        </x-sc.button>
        <x-sc.button variant="primary" data-bs-toggle="modal" data-bs-target="#createClassModal">
            <x-sc.icon name="plus" :size="16" />
            <span>Create Class</span>
        </x-sc.button>
    </div>
</div>

@if($errors->any())
    <x-sc.alert variant="danger" class="mb-4">{{ $errors->first() }}</x-sc.alert>
@endif

<div class="row g-4 mb-4">
    <div class="col-lg-5">
        <x-sc.table :headers="['Class Name', 'Instructor', 'Students']">
            @forelse($classes as $cls)
                <tr style="{{ $selectedClass?->id === $cls->id ? 'background-color: var(--sc-primary-subtle);' : '' }}">
                    <td>
                        <a href="{{ route('admin.classes.index', ['class_id' => $cls->id]) }}" class="fw-medium text-decoration-none" style="color: var(--sc-text);">
                            {{ $cls->name }}
                        </a>
                    </td>
                    <td>{{ $cls->teacher?->name ?? 'Unassigned' }}</td>
                    <td class="sc-tabular-nums">{{ $cls->students_count }}</td>
                </tr>
            @empty
                <tr><td colspan="3" class="text-center text-secondary py-4">No classes created yet.</td></tr>
            @endforelse
        </x-sc.table>
    </div>

    <div class="col-lg-7">
        @if($selectedClass)
            <x-sc.card title="{{ $selectedClass->name }}" subtitle="Instructor: {{ $selectedClass->teacher?->name ?? 'Unassigned' }}">
                <x-slot:actions>
                    <x-sc.button variant="secondary" size="sm" data-bs-toggle="modal" data-bs-target="#enrollStudentsModal">
                        <x-sc.icon name="plus" :size="14" />
                        <span>Enroll Students</span>
                    </x-sc.button>
                </x-slot:actions>

                <form method="POST" action="{{ route('admin.classes.teacher', $selectedClass) }}" class="row g-2 align-items-end mb-4">
                    @csrf
                    @method('PUT')
                    <div class="col-sm-8">
                        <label for="assign_teacher" class="sc-label">Assigned Instructor</label>
                        <select id="assign_teacher" name="teacher_id" class="form-select sc-input">
                            <option value="">Unassigned</option>
                            @foreach($teachers as $teacher)
                                <option value="{{ $teacher->id }}" @selected($selectedClass->teacher_id === $teacher->id)>{{ $teacher->name }} ({{ $teacher->email }})</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-sm-4">
                        <x-sc.button type="submit" variant="secondary" class="w-100">Assign Instructor</x-sc.button>
                    </div>
                </form>

                <h3 class="h6 fw-semibold mb-2">Enrolled Students ({{ $selectedClass->students->count() }})</h3>
                @if($selectedClass->students->isEmpty())
                    <p class="text-secondary mb-0" style="font-size: 0.875rem;">No students enrolled in this class yet.</p>
                @else
                    <div class="table-responsive">
                        <table class="sc-table">
                            <thead>
                                <tr>
                                    <th>Student</th>
                                    <th>Email</th>
                                    <th>Action</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach($selectedClass->students as $stu)
                                    <tr>
                                        <td class="fw-medium">{{ $stu->name }}</td>
                                        <td>{{ $stu->email }}</td>
                                        <td>
                                            <form method="POST" action="{{ route('admin.classes.remove-student', [$selectedClass, $stu]) }}">
                                                @csrf
                                                @method('DELETE')
                                                <x-sc.button type="submit" variant="ghost" size="sm">Remove</x-sc.button>
                                            </form>
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @endif
            </x-sc.card>
        @else
            <x-sc.empty-state title="Select or create a class" description="Create an academic class to assign teachers and enroll students." />
        @endif
    </div>
</div>

<x-sc.card title="Student Groups ({{ $groups->count() }})" subtitle="Subgroups used for targeted examination assignments">
    @if($groups->isEmpty())
        <p class="text-secondary mb-0" style="font-size: 0.875rem;">No student groups created yet.</p>
    @else
        <div class="table-responsive">
            <table class="sc-table">
                <thead>
                    <tr>
                        <th>Group Name</th>
                        <th>Class</th>
                        <th>Members</th>
                        <th>Manage</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($groups as $grp)
                        <tr>
                            <td class="fw-medium">{{ $grp->name }}</td>
                            <td>{{ $grp->academicClass?->name ?? 'Cross-class' }}</td>
                            <td class="sc-tabular-nums">{{ $grp->members->count() }}</td>
                            <td>
                                <x-sc.button variant="secondary" size="sm" data-bs-toggle="modal" data-bs-target="#groupMembersModal-{{ $grp->id }}">
                                    Manage Members
                                </x-sc.button>
                            </td>
                        </tr>

                        <x-sc.modal id="groupMembersModal-{{ $grp->id }}" title="Members — {{ $grp->name }}">
                            <form method="POST" action="{{ route('admin.groups.add-members', $grp) }}" class="mb-3">
                                @csrf
                                <label for="grp_students_{{ $grp->id }}" class="sc-label">Add Students</label>
                                <select id="grp_students_{{ $grp->id }}" name="student_ids[]" class="form-select sc-input mb-2" multiple size="4">
                                    @foreach($students as $stu)
                                        <option value="{{ $stu->id }}">{{ $stu->name }} ({{ $stu->email }})</option>
                                    @endforeach
                                </select>
                                <x-sc.button type="submit" variant="primary" size="sm">Add Selected</x-sc.button>
                            </form>

                            <ul class="list-group list-group-flush">
                                @foreach($grp->members as $member)
                                    <li class="list-group-item d-flex justify-content-between align-items-center px-0">
                                        <span>{{ $member->name }}</span>
                                        <form method="POST" action="{{ route('admin.groups.remove-member', [$grp, $member]) }}">
                                            @csrf
                                            @method('DELETE')
                                            <x-sc.button type="submit" variant="ghost" size="sm">Remove</x-sc.button>
                                        </form>
                                    </li>
                                @endforeach
                            </ul>
                        </x-sc.modal>
                    @endforeach
                </tbody>
            </table>
        </div>
    @endif
</x-sc.card>

<x-sc.modal id="createClassModal" title="Create Class">
    <form method="POST" action="{{ route('admin.classes.store') }}">
        @csrf
        <x-sc.input name="name" label="Class Name" placeholder="BSCS Fall 2025 - Section B" required />
        <div class="mb-3">
            <label for="class_teacher_id" class="sc-label">Assigned Instructor (Optional)</label>
            <select id="class_teacher_id" name="teacher_id" class="form-select sc-input">
                <option value="">Unassigned</option>
                @foreach($teachers as $teacher)
                    <option value="{{ $teacher->id }}">{{ $teacher->name }}</option>
                @endforeach
            </select>
        </div>
        <div class="d-flex justify-content-end gap-2">
            <x-sc.button variant="secondary" data-bs-dismiss="modal">Cancel</x-sc.button>
            <x-sc.button type="submit" variant="primary">Create Class</x-sc.button>
        </div>
    </form>
</x-sc.modal>

@if($selectedClass)
<x-sc.modal id="enrollStudentsModal" title="Enroll Students in {{ $selectedClass->name }}">
    <form method="POST" action="{{ route('admin.classes.enroll', $selectedClass) }}">
        @csrf
        <label for="enroll_student_ids" class="sc-label">Select Students</label>
        <select id="enroll_student_ids" name="student_ids[]" class="form-select sc-input mb-3" multiple size="6" required>
            @foreach($students as $stu)
                <option value="{{ $stu->id }}">{{ $stu->name }} ({{ $stu->email }})</option>
            @endforeach
        </select>
        <div class="d-flex justify-content-end gap-2">
            <x-sc.button variant="secondary" data-bs-dismiss="modal">Cancel</x-sc.button>
            <x-sc.button type="submit" variant="primary">Enroll Selected</x-sc.button>
        </div>
    </form>
</x-sc.modal>
@endif

<x-sc.modal id="createGroupModal" title="Create Student Group">
    <form method="POST" action="{{ route('admin.groups.store') }}">
        @csrf
        <x-sc.input name="name" label="Group Name" placeholder="Lab Group B" required />
        <div class="mb-3">
            <label for="group_class_id" class="sc-label">Class (Optional)</label>
            <select id="group_class_id" name="class_id" class="form-select sc-input">
                <option value="">Cross-class group</option>
                @foreach($classes as $cls)
                    <option value="{{ $cls->id }}">{{ $cls->name }}</option>
                @endforeach
            </select>
        </div>
        <div class="d-flex justify-content-end gap-2">
            <x-sc.button variant="secondary" data-bs-dismiss="modal">Cancel</x-sc.button>
            <x-sc.button type="submit" variant="primary">Create Group</x-sc.button>
        </div>
    </form>
</x-sc.modal>
@endsection
