@extends('layouts.portal', ['portalRole' => 'admin', 'activeNav' => 'roles'])

@section('title', 'Roles & Permissions — SafeClick')

@section('breadcrumbs')
    <li class="breadcrumb-item"><a href="{{ route('admin.dashboard') }}" class="text-decoration-none" style="color: var(--sc-text-secondary);">Admin</a></li>
    <li class="breadcrumb-item active" aria-current="page" style="color: var(--sc-text);">Roles &amp; Permissions</li>
@endsection

@section('account_menu')
    @include('admin.partials.account-menu')
@endsection

@section('content')
<div class="mb-4">
    <h1 class="h4 fw-semibold mb-1" style="color: var(--sc-navy);">Roles &amp; Permissions</h1>
    <p class="mb-0" style="font-size: 0.875rem; color: var(--sc-text-secondary);">Institutional RBAC boundaries enforced at both route middleware and record policy layers.</p>
</div>

<div class="row g-3 mb-4">
    <div class="col-md-4">
        <x-sc.card title="Administrator" subtitle="{{ $counts['admin'] }} active accounts">
            <p class="mb-0" style="font-size: 0.875rem; color: var(--sc-text-secondary);">Full user lifecycle, academic structure, institutional settings, and audit trail visibility.</p>
        </x-sc.card>
    </div>
    <div class="col-md-4">
        <x-sc.card title="Teacher" subtitle="{{ $counts['teacher'] }} active accounts">
            <p class="mb-0" style="font-size: 0.875rem; color: var(--sc-text-secondary);">Scoped to own question bank, own examinations, live monitoring, written grading, and exports.</p>
        </x-sc.card>
    </div>
    <div class="col-md-4">
        <x-sc.card title="Student" subtitle="{{ $counts['student'] }} active accounts">
            <p class="mb-0" style="font-size: 0.875rem; color: var(--sc-text-secondary);">Restricted to assigned examinations, personal attempts, and own released results.</p>
        </x-sc.card>
    </div>
</div>

@php
    $matrix = [
        ['Manage users and roles', 'Yes', 'No', 'No'],
        ['Manage subjects, domains, topics, classes & groups', 'Yes', 'No', 'No'],
        ['Manage question bank & CSV imports', 'Oversee', 'Own', 'No'],
        ['Create & schedule examinations', 'All', 'Own', 'No'],
        ['Attempt assigned examinations', 'No', 'No', 'Yes'],
        ['Grade written responses', 'Oversee', 'Own Exams', 'No'],
        ['View results & exports', 'All', 'Own Exams', 'Own Released'],
        ['Review system audit trail', 'Yes', 'No', 'No'],
    ];
@endphp

<x-sc.table :headers="['Capability', 'Administrator', 'Teacher', 'Student']">
    @foreach($matrix as [$cap, $a, $t, $s])
        <tr>
            <td class="fw-medium">{{ $cap }}</td>
            <td><x-sc.badge variant="{{ $a === 'No' ? 'neutral' : 'success' }}">{{ $a }}</x-sc.badge></td>
            <td><x-sc.badge variant="{{ $t === 'No' ? 'neutral' : 'info' }}">{{ $t }}</x-sc.badge></td>
            <td><x-sc.badge variant="{{ $s === 'No' ? 'neutral' : 'success' }}">{{ $s }}</x-sc.badge></td>
        </tr>
    @endforeach
</x-sc.table>
@endsection
