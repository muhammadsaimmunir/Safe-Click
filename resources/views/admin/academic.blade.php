@extends('layouts.portal', ['portalRole' => 'admin', 'activeNav' => 'topics'])

@section('title', 'Domains & Topics — SafeClick')

@section('breadcrumbs')
    <li class="breadcrumb-item"><a href="{{ route('admin.dashboard') }}" class="text-decoration-none" style="color: var(--sc-text-secondary);">Admin</a></li>
    <li class="breadcrumb-item active" aria-current="page" style="color: var(--sc-text);">Domains &amp; Topics</li>
@endsection

@section('account_menu')
    @include('admin.partials.account-menu')
@endsection

@section('content')
<div class="d-flex align-items-center justify-content-between flex-wrap gap-2 mb-4">
    <div>
        <h1 class="h4 fw-semibold mb-1" style="color: var(--sc-navy);">Domains &amp; Topics</h1>
        <p class="mb-0" style="font-size: 0.875rem; color: var(--sc-text-secondary);">Organize subject domains and granular topics for question banks.</p>
    </div>
    <div class="d-flex gap-2">
        <x-sc.button variant="secondary" data-bs-toggle="modal" data-bs-target="#createDomainModal">
            <x-sc.icon name="plus" :size="16" />
            <span>Add Domain</span>
        </x-sc.button>
        <x-sc.button variant="primary" data-bs-toggle="modal" data-bs-target="#createTopicModal">
            <x-sc.icon name="plus" :size="16" />
            <span>Add Topic</span>
        </x-sc.button>
    </div>
</div>

@if($errors->any())
    <x-sc.alert variant="danger" class="mb-4">{{ $errors->first() }}</x-sc.alert>
@endif

<div class="row g-4">
    <div class="col-lg-4">
        <x-sc.card title="Subjects & Domains">
            @forelse($subjects as $subject)
                <div class="mb-3">
                    <div class="fw-semibold mb-1" style="font-size: 0.875rem;">{{ $subject->name }}</div>
                    <div class="d-flex flex-column gap-1 ps-2 border-start" style="border-color: var(--sc-border) !important;">
                        @forelse($subject->domains as $domain)
                            <a href="{{ route('admin.academic.index', ['domain_id' => $domain->id]) }}"
                               class="text-decoration-none py-1 px-2 rounded-2"
                               style="font-size: 0.8125rem; color: {{ (string)($filters['domain_id'] ?? '') === (string)$domain->id ? 'var(--sc-primary)' : 'var(--sc-text-secondary)' }}; background: {{ (string)($filters['domain_id'] ?? '') === (string)$domain->id ? 'var(--sc-primary-subtle)' : 'transparent' }};">
                                {{ $domain->name }}
                            </a>
                        @empty
                            <span class="ps-2" style="font-size: 0.75rem; color: var(--sc-text-muted);">No domains yet</span>
                        @endforelse
                    </div>
                </div>
            @empty
                <p class="mb-0 text-secondary" style="font-size: 0.875rem;">Create a subject first.</p>
            @endforelse
        </x-sc.card>
    </div>

    <div class="col-lg-8">
        <x-sc.card class="mb-3" padding="p-3">
            <form method="GET" action="{{ route('admin.academic.index') }}" class="row g-2 align-items-end">
                <div class="col-md-6">
                    <label for="topicSearch" class="sc-label">Search Topics</label>
                    <input id="topicSearch" name="search" type="text" class="form-control sc-input" value="{{ $filters['search'] ?? '' }}" placeholder="Search topic name...">
                </div>
                <div class="col-md-4">
                    <label for="topicStatus" class="sc-label">Status</label>
                    <select id="topicStatus" name="status" class="form-select sc-input">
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

        @if($topics->isEmpty())
            <x-sc.empty-state title="No topics found" description="Add a topic under an existing domain or clear filters." />
        @else
            <x-sc.table :headers="['Topic Name', 'Domain', 'Subject', 'Status', 'Action']">
                @foreach($topics as $topic)
                    <tr>
                        <td class="fw-medium">{{ $topic->name }}</td>
                        <td>{{ $topic->domain?->name }}</td>
                        <td>{{ $topic->domain?->subject?->name }}</td>
                        <td><x-sc.badge variant="{{ $topic->status === 'active' ? 'success' : 'neutral' }}">{{ ucfirst($topic->status) }}</x-sc.badge></td>
                        <td>
                            <form method="POST" action="{{ route('admin.topics.toggle', $topic) }}">
                                @csrf
                                @method('PATCH')
                                <x-sc.button type="submit" variant="ghost" size="sm">{{ $topic->status === 'active' ? 'Archive' : 'Restore' }}</x-sc.button>
                            </form>
                        </td>
                    </tr>
                @endforeach
                <x-slot:footer>
                    {{ $topics->links() }}
                </x-slot:footer>
            </x-sc.table>
        @endif
    </div>
</div>

<x-sc.modal id="createDomainModal" title="Add Domain">
    <form method="POST" action="{{ route('admin.domains.store') }}">
        @csrf
        <div class="mb-3">
            <label for="domain_subject_id" class="sc-label">Subject</label>
            <select id="domain_subject_id" name="subject_id" class="form-select sc-input" required>
                @foreach($subjects as $subject)
                    <option value="{{ $subject->id }}">{{ $subject->name }}</option>
                @endforeach
            </select>
        </div>
        <x-sc.input name="name" label="Domain Name" required />
        <div class="d-flex justify-content-end gap-2">
            <x-sc.button variant="secondary" data-bs-dismiss="modal">Cancel</x-sc.button>
            <x-sc.button type="submit" variant="primary">Save Domain</x-sc.button>
        </div>
    </form>
</x-sc.modal>

<x-sc.modal id="createTopicModal" title="Add Topic">
    <form method="POST" action="{{ route('admin.topics.store') }}">
        @csrf
        <div class="mb-3">
            <label for="topic_domain_id" class="sc-label">Domain</label>
            <select id="topic_domain_id" name="domain_id" class="form-select sc-input" required>
                @foreach($domains as $domain)
                    <option value="{{ $domain->id }}">{{ $domain->subject?->name }} &mdash; {{ $domain->name }}</option>
                @endforeach
            </select>
        </div>
        <x-sc.input name="name" label="Topic Name" required />
        <div class="d-flex justify-content-end gap-2">
            <x-sc.button variant="secondary" data-bs-dismiss="modal">Cancel</x-sc.button>
            <x-sc.button type="submit" variant="primary">Save Topic</x-sc.button>
        </div>
    </form>
</x-sc.modal>
@endsection
