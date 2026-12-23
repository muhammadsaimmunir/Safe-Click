@extends('layouts.portal', ['portalRole' => 'admin', 'activeNav' => 'users'])

@section('title', 'Users Management — SafeClick')

@section('breadcrumbs')
    <li class="breadcrumb-item"><a href="{{ route('admin.dashboard') }}" class="text-decoration-none" style="color: var(--sc-text-secondary);">Admin</a></li>
    <li class="breadcrumb-item active" aria-current="page" style="color: var(--sc-text);">Users</li>
@endsection

@section('account_menu')
    @include('admin.partials.account-menu')
@endsection

@section('content')
<div class="d-flex align-items-center justify-content-between flex-wrap gap-2 mb-4">
    <div>
        <h1 class="h4 fw-semibold mb-1" style="color: var(--sc-navy);">Users</h1>
        <p class="mb-0" style="font-size: 0.875rem; color: var(--sc-text-secondary);">Provision accounts, assign authorized roles, and manage account status.</p>
    </div>
    <x-sc.button variant="primary" data-bs-toggle="modal" data-bs-target="#createUserModal">
        <x-sc.icon name="plus" :size="16" />
        <span>Create User</span>
    </x-sc.button>
</div>

@if($errors->any())
    <x-sc.alert variant="danger" class="mb-4">{{ $errors->first() }}</x-sc.alert>
@endif

<x-sc.card class="mb-4" padding="p-3">
    <form method="GET" action="{{ route('admin.users.index') }}" class="row g-2 align-items-end">
        <div class="col-md-5">
            <label for="userSearch" class="sc-label">Search</label>
            <input id="userSearch" name="search" type="text" class="form-control sc-input" placeholder="Search by name or email..." value="{{ $filters['search'] ?? '' }}">
        </div>
        <div class="col-md-3">
            <label for="roleFilter" class="sc-label">Role</label>
            <select id="roleFilter" name="role" class="form-select sc-input">
                <option value="">All Roles</option>
                @foreach($roles as $role)
                    <option value="{{ $role->value }}" @selected(($filters['role'] ?? '') === $role->value)>{{ $role->label() }}</option>
                @endforeach
            </select>
        </div>
        <div class="col-md-2">
            <label for="statusFilter" class="sc-label">Status</label>
            <select id="statusFilter" name="status" class="form-select sc-input">
                <option value="">All Statuses</option>
                @foreach($statuses as $st)
                    <option value="{{ $st->value }}" @selected(($filters['status'] ?? '') === $st->value)>{{ ucfirst($st->value) }}</option>
                @endforeach
            </select>
        </div>
        <div class="col-md-2 d-flex gap-2">
            <x-sc.button type="submit" variant="secondary" class="w-100">Filter</x-sc.button>
        </div>
    </form>
</x-sc.card>

@if($users->isEmpty())
    <x-sc.empty-state icon="users" title="No users match your filters" description="Try clearing filters or create a new institution account.">
        <x-slot:action>
            <x-sc.button href="{{ route('admin.users.index') }}" variant="secondary" size="sm">Clear Filters</x-sc.button>
        </x-slot:action>
    </x-sc.empty-state>
@else
    <x-sc.table :headers="['Name', 'Email', 'Role', 'Status', 'Last Login (UTC)', 'Actions']">
        @foreach($users as $u)
            <tr>
                <td class="fw-medium">{{ $u->name }}</td>
                <td>{{ $u->email }}</td>
                <td>
                    <x-sc.badge variant="{{ $u->role->value === 'admin' ? 'info' : 'neutral' }}" icon="shield-check">
                        {{ $u->role->label() }}
                    </x-sc.badge>
                </td>
                <td>
                    <x-sc.badge variant="{{ $u->isActive() ? 'success' : 'danger' }}">
                        {{ ucfirst($u->status->value) }}
                    </x-sc.badge>
                </td>
                <td class="sc-tabular-nums">{{ $u->last_login_at?->format('Y-m-d H:i') ?? 'Never' }}</td>
                <td>
                    <div class="d-flex gap-2">
                        <x-sc.button
                            variant="secondary"
                            size="sm"
                            data-bs-toggle="modal"
                            data-bs-target="#editUserModal-{{ $u->id }}"
                        >Edit</x-sc.button>
                        <form method="POST" action="{{ route('admin.users.toggle-status', $u) }}">
                            @csrf
                            @method('PATCH')
                            <x-sc.button type="submit" variant="{{ $u->isActive() ? 'ghost' : 'secondary' }}" size="sm">
                                {{ $u->isActive() ? 'Deactivate' : 'Activate' }}
                            </x-sc.button>
                        </form>
                    </div>
                </td>
            </tr>

            <x-sc.modal id="editUserModal-{{ $u->id }}" title="Edit User — {{ $u->name }}">
                <form method="POST" action="{{ route('admin.users.update', $u) }}">
                    @csrf
                    @method('PUT')
                    <x-sc.input id="edit_name_{{ $u->id }}" name="name" label="Full Name" :value="$u->name" required />
                    <x-sc.input id="edit_email_{{ $u->id }}" name="email" label="Email" type="email" :value="$u->email" required />
                    <div class="mb-3">
                        <label for="edit_role_{{ $u->id }}" class="sc-label">Role</label>
                        <select id="edit_role_{{ $u->id }}" name="role" class="form-select sc-input">
                            @foreach($roles as $role)
                                <option value="{{ $role->value }}" @selected($u->role === $role)>{{ $role->label() }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="mb-3">
                        <label for="edit_status_{{ $u->id }}" class="sc-label">Status</label>
                        <select id="edit_status_{{ $u->id }}" name="status" class="form-select sc-input">
                            @foreach($statuses as $st)
                                <option value="{{ $st->value }}" @selected($u->status === $st)>{{ ucfirst($st->value) }}</option>
                            @endforeach
                        </select>
                    </div>
                    <x-sc.input id="edit_pwd_{{ $u->id }}" name="password" label="New Password (Optional)" type="password" hint="Leave blank to keep current password." />
                    <div class="d-flex justify-content-end gap-2">
                        <x-sc.button variant="secondary" data-bs-dismiss="modal">Cancel</x-sc.button>
                        <x-sc.button type="submit" variant="primary">Save User</x-sc.button>
                    </div>
                </form>
            </x-sc.modal>
        @endforeach

        <x-slot:footer>
            {{ $users->links() }}
        </x-slot:footer>
    </x-sc.table>
@endif

<x-sc.modal id="createUserModal" title="Create Institution User">
    <form method="POST" action="{{ route('admin.users.store') }}">
        @csrf
        <x-sc.input name="name" label="Full Name" required />
        <x-sc.input name="email" label="Institution Email" type="email" required />
        <div class="mb-3">
            <label for="create_role" class="sc-label">Role</label>
            <select id="create_role" name="role" class="form-select sc-input">
                @foreach($roles as $role)
                    <option value="{{ $role->value }}">{{ $role->label() }}</option>
                @endforeach
            </select>
        </div>
        <div class="mb-3">
            <label for="create_status" class="sc-label">Status</label>
            <select id="create_status" name="status" class="form-select sc-input">
                @foreach($statuses as $st)
                    <option value="{{ $st->value }}">{{ ucfirst($st->value) }}</option>
                @endforeach
            </select>
        </div>
        <x-sc.input name="password" label="Initial Password" type="password" hint="Minimum 8 characters with uppercase, lowercase, and number." required />
        <div class="d-flex justify-content-end gap-2">
            <x-sc.button variant="secondary" data-bs-dismiss="modal">Cancel</x-sc.button>
            <x-sc.button type="submit" variant="primary">Create User</x-sc.button>
        </div>
    </form>
</x-sc.modal>
@endsection
