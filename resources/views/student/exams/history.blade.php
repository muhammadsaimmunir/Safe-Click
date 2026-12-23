@extends('layouts.portal', ['portalRole' => 'student', 'activeNav' => 'history'])

@section('title', 'Attempt History — SafeClick')

@section('breadcrumbs')
    <li class="breadcrumb-item"><a href="{{ route('student.dashboard') }}" class="text-decoration-none" style="color: var(--sc-text-secondary);">Student</a></li>
    <li class="breadcrumb-item active" aria-current="page" style="color: var(--sc-text);">Attempt History</li>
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
    <h1 class="h4 fw-semibold mb-1" style="color: var(--sc-navy);">Attempt History</h1>
    <p class="mb-0" style="font-size: 0.875rem; color: var(--sc-text-secondary);">Track active, submitted, pending review, and released examination attempts.</p>
</div>

@if($attempts->isEmpty())
    <x-sc.empty-state icon="history" title="No attempts recorded yet" description="Started and submitted examination attempts will appear here." />
@else
    <x-sc.table :headers="['Examination', 'Attempt #', 'Started (UTC)', 'Submitted (UTC)', 'Status', 'Score', 'Action']">
        @foreach($attempts as $attempt)
            @php $res = $attempt->result; @endphp
            <tr>
                <td>
                    <div class="fw-medium">{{ $attempt->exam?->title }}</div>
                    <div style="font-size: 0.75rem; color: var(--sc-text-secondary);">{{ $attempt->exam?->subject?->name ?? 'General' }}</div>
                </td>
                <td class="sc-tabular-nums">#{{ $attempt->attempt_number }}</td>
                <td class="sc-tabular-nums">{{ $attempt->started_at?->format('Y-m-d H:i') }}</td>
                <td class="sc-tabular-nums">{{ $attempt->submitted_at?->format('Y-m-d H:i') ?? 'Active' }}</td>
                <td><x-sc.badge variant="{{ $attempt->status->badgeVariant() }}">{{ $attempt->status->label() }}</x-sc.badge></td>
                <td class="sc-tabular-nums">
                    @if($res && $res->released_at !== null)
                        {{ number_format((float) $res->total_score, 2) }} / {{ number_format((float) $res->max_score, 2) }}
                    @elseif($attempt->isInProgress())
                        —
                    @else
                        Awaiting Release
                    @endif
                </td>
                <td>
                    @if($attempt->isInProgress())
                        <x-sc.button href="{{ route('attempts.show', $attempt) }}" variant="primary" size="sm">Resume</x-sc.button>
                    @elseif($res && $res->released_at !== null)
                        <x-sc.button href="{{ route('student.results.show', $attempt) }}" variant="secondary" size="sm">Result</x-sc.button>
                    @else
                        <x-sc.button href="{{ route('attempts.confirmation', $attempt) }}" variant="ghost" size="sm">Status</x-sc.button>
                    @endif
                </td>
            </tr>
        @endforeach
        <x-slot:footer>
            {{ $attempts->links() }}
        </x-slot:footer>
    </x-sc.table>
@endif
@endsection
