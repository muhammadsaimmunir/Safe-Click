@extends('layouts.portal', ['portalRole' => 'admin', 'activeNav' => 'overview', 'portalUserLabel' => 'UI Foundation Preview'])

@section('title', 'UI Foundation Showcase — SafeClick')

@section('breadcrumbs')
    <li class="breadcrumb-item"><a href="{{ url('/') }}" class="text-decoration-none" style="color: var(--sc-text-secondary);">SafeClick</a></li>
    <li class="breadcrumb-item active" aria-current="page" style="color: var(--sc-text);">UI Foundation</li>
@endsection

@section('account_menu')
    <li><a class="dropdown-item" href="{{ url('/') }}">Return Home</a></li>
@endsection

@section('content')
<div class="d-flex align-items-center justify-content-between flex-wrap gap-3 mb-4">
    <div>
        <h1 class="h4 fw-semibold mb-1" style="color: var(--sc-navy);">SafeClick UI Component Foundation</h1>
        <p class="mb-0" style="font-size: 0.875rem; color: var(--sc-text-secondary);">Bootstrap 5 customized with SafeClick design tokens, Lucide outline SVGs, and accessible states.</p>
    </div>
    <div class="d-flex gap-2">
        <x-sc.button variant="secondary" data-bs-toggle="modal" data-bs-target="#demoConfirmModal">
            <x-sc.icon name="shield-alert" :size="16" />
            <span>Open Dialog</span>
        </x-sc.button>
        <x-sc.button variant="primary">
            <x-sc.icon name="plus" :size="16" />
            <span>Primary Action</span>
        </x-sc.button>
    </div>
</div>

<div class="row g-4 mb-4">
    <div class="col-lg-6">
        <x-sc.card title="Buttons & Status Badges">
            <div class="d-flex flex-wrap gap-2 mb-3">
                <x-sc.button variant="primary">Primary</x-sc.button>
                <x-sc.button variant="secondary">Secondary</x-sc.button>
                <x-sc.button variant="ghost">Ghost</x-sc.button>
                <x-sc.button variant="danger">Danger</x-sc.button>
            </div>
            <div class="d-flex flex-wrap gap-2">
                <x-sc.badge variant="success">Active / Passed</x-sc.badge>
                <x-sc.badge variant="warning">Pending Review</x-sc.badge>
                <x-sc.badge variant="danger">Fullscreen Exited</x-sc.badge>
                <x-sc.badge variant="info">In Progress</x-sc.badge>
                <x-sc.badge variant="neutral">Archived</x-sc.badge>
            </div>
        </x-sc.card>
    </div>

    <div class="col-lg-6">
        <x-sc.card title="Accessible Form Controls & Alerts">
            <x-sc.input name="demo_email" label="Institution Email" type="email" value="instructor@safeclick.local" hint="Provisioned by institution administrator." />
            <x-sc.input name="demo_error" label="Validation Example" value="invalid" error="Enter a value between 0.00 and 10.00." />
            <x-sc.alert variant="info" title="Honest Browser Telemetry">
                Recorded browser events are observations requiring teacher review, not automatic proof of misconduct.
            </x-sc.alert>
        </x-sc.card>
    </div>
</div>

<div class="mb-4">
    <x-sc.table :headers="['Module', 'Role Scope', 'Status', 'Target Phase']">
        <tr>
            <td class="fw-medium">Authentication &amp; RBAC</td>
            <td>Admin / Teacher / Student</td>
            <td><x-sc.badge variant="info">Phase 5 Next</x-sc.badge></td>
            <td class="sc-tabular-nums">Phase 5</td>
        </tr>
        <tr>
            <td class="fw-medium">Core UI &amp; Database Baseline</td>
            <td>System-wide</td>
            <td><x-sc.badge variant="success">Ready</x-sc.badge></td>
            <td class="sc-tabular-nums">Phase 4</td>
        </tr>
        <x-slot:footer>
            <x-sc.pagination :from="1" :to="2" :total="2" :current-page="1" :last-page="1" />
        </x-slot:footer>
    </x-sc.table>
</div>

<div class="row g-4">
    <div class="col-lg-6">
        <x-sc.skeleton :rows="3" />
    </div>
    <div class="col-lg-6">
        <x-sc.empty-state title="No examinations scheduled" description="Create or import questions first, then configure a new examination.">
            <x-slot:action>
                <x-sc.button variant="primary" size="sm">Create Examination</x-sc.button>
            </x-slot:action>
        </x-sc.empty-state>
    </div>
</div>

<x-sc.modal id="demoConfirmModal" title="Confirmation Dialog Example">
    <p class="mb-0" style="font-size: 0.875rem; color: var(--sc-text-secondary);">
        This reusable Bootstrap 5 modal uses SafeClick surface tokens, 12px radius, and accessible focus handling.
    </p>
    <x-slot:footer>
        <x-sc.button variant="secondary" data-bs-dismiss="modal">Cancel</x-sc.button>
        <x-sc.button variant="primary" data-bs-dismiss="modal">Confirm</x-sc.button>
    </x-slot:footer>
</x-sc.modal>
@endsection
