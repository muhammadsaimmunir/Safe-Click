@extends('layouts.portal', ['portalRole' => 'teacher', 'activeNav' => 'import'])

@section('title', 'Bulk Question Import — SafeClick')

@section('breadcrumbs')
    <li class="breadcrumb-item"><a href="{{ route('teacher.dashboard') }}" class="text-decoration-none" style="color: var(--sc-text-secondary);">Teacher</a></li>
    <li class="breadcrumb-item active" aria-current="page" style="color: var(--sc-text);">Import Questions</li>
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
        <h1 class="h4 fw-semibold mb-1" style="color: var(--sc-navy);">Bulk Question Import</h1>
        <p class="mb-0" style="font-size: 0.875rem; color: var(--sc-text-secondary);">Upload teacher-owned or open-licensed questions using the documented CSV template.</p>
    </div>
    <x-sc.button href="{{ route('teacher.questions.template') }}" variant="secondary">
        <x-sc.icon name="download" :size="16" />
        <span>Download CSV Template</span>
    </x-sc.button>
</div>

@if($errors->any())
    <x-sc.alert variant="danger" class="mb-4">{{ $errors->first() }}</x-sc.alert>
@endif

<x-sc.card title="Step 1: Upload & Validate File" subtitle="Max 5 MB • UTF-8 CSV {{ $xlsxSupported ? 'or XLSX' : '(XLSX adapter inactive; use CSV)' }}" class="mb-4">
    <form method="POST" action="{{ route('teacher.questions.import.preview') }}" enctype="multipart/form-data" class="row g-3 align-items-end">
        @csrf
        <div class="col-md-8">
            <label for="import_file" class="sc-label">Question Import File</label>
            <input id="import_file" name="file" type="file" accept=".csv,.txt,.xlsx" class="form-control sc-input" required>
        </div>
        <div class="col-md-4">
            <x-sc.button type="submit" variant="primary" class="w-100">
                <x-sc.icon name="upload" :size="16" />
                <span>Validate &amp; Preview</span>
            </x-sc.button>
        </div>
    </form>
</x-sc.card>

@if($preview)
    @php
        $validRows = $preview->preview_payload_json ?? [];
        $rowErrors = $preview->error_summary_json ?? [];
    @endphp

    <x-sc.card title="Step 2: Validation Preview — {{ $preview->file_name }}" class="mb-4">
        <div class="d-flex flex-wrap gap-2 mb-3">
            <x-sc.badge variant="success">{{ count($validRows) }} Valid Rows</x-sc.badge>
            <x-sc.badge variant="{{ count($rowErrors) > 0 ? 'danger' : 'neutral' }}">{{ count($rowErrors) }} Row Errors</x-sc.badge>
            <x-sc.badge variant="info">Status: {{ ucfirst($preview->status) }}</x-sc.badge>
        </div>

        @if(count($rowErrors) > 0)
            <div class="mb-4">
                <h3 class="h6 fw-semibold mb-2" style="color: var(--sc-danger-text);">Row-Level Validation Errors</h3>
                <x-sc.table :headers="['Row #', 'Error Description']">
                    @foreach($rowErrors as $err)
                        <tr>
                            <td class="sc-tabular-nums fw-medium">Row {{ $err['row_no'] }}</td>
                            <td style="color: var(--sc-danger-text);">{{ $err['message'] }}</td>
                        </tr>
                    @endforeach
                </x-sc.table>
            </div>
        @endif

        @if(count($validRows) > 0)
            <h3 class="h6 fw-semibold mb-2">Valid Questions Preview</h3>
            <x-sc.table :headers="['Row #', 'Topic', 'Type', 'Difficulty', 'Question Stem', 'Marks']">
                @foreach($validRows as $row)
                    <tr>
                        <td class="sc-tabular-nums">{{ $row['row_no'] }}</td>
                        <td>{{ $row['subject'] }} &rsaquo; {{ $row['topic'] }}</td>
                        <td><x-sc.badge variant="info">{{ $row['type'] }}</x-sc.badge></td>
                        <td>{{ ucfirst($row['difficulty']) }}</td>
                        <td>{{ $row['body'] }}</td>
                        <td class="sc-tabular-nums">{{ number_format((float) $row['marks'], 2) }}</td>
                    </tr>
                @endforeach
            </x-sc.table>

            @if($preview->status === 'previewed')
                <form method="POST" action="{{ route('teacher.questions.import.commit') }}" class="mt-4 d-flex justify-content-end gap-2">
                    @csrf
                    <input type="hidden" name="preview_token" value="{{ $preview->preview_token }}">
                    <x-sc.button type="submit" variant="primary">Confirm &amp; Import {{ count($validRows) }} Valid Questions</x-sc.button>
                </form>
            @endif
        @endif
    </x-sc.card>
@endif

@if($recentImports->isNotEmpty())
    <x-sc.card title="Recent Import History" padding="p-0">
        <x-sc.table :headers="['File Name', 'Total Rows', 'Imported', 'Errors', 'Status', 'Created (UTC)']">
            @foreach($recentImports as $imp)
                <tr>
                    <td class="fw-medium">{{ $imp->file_name }}</td>
                    <td class="sc-tabular-nums">{{ $imp->total_rows }}</td>
                    <td class="sc-tabular-nums">{{ $imp->imported_rows }}</td>
                    <td class="sc-tabular-nums">{{ $imp->failed_rows }}</td>
                    <td><x-sc.badge variant="{{ $imp->status === 'committed' ? 'success' : 'info' }}">{{ ucfirst($imp->status) }}</x-sc.badge></td>
                    <td class="sc-tabular-nums">{{ $imp->created_at?->format('Y-m-d H:i') }}</td>
                </tr>
            @endforeach
        </x-sc.table>
    </x-sc.card>
@endif
@endsection
