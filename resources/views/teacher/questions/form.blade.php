@extends('layouts.portal', ['portalRole' => 'teacher', 'activeNav' => 'questions'])

@section('title', ($question ? 'Edit Question' : 'Create Question') . ' — SafeClick')

@section('breadcrumbs')
    <li class="breadcrumb-item"><a href="{{ route('teacher.dashboard') }}" class="text-decoration-none" style="color: var(--sc-text-secondary);">Teacher</a></li>
    <li class="breadcrumb-item"><a href="{{ route('teacher.questions.index') }}" class="text-decoration-none" style="color: var(--sc-text-secondary);">Question Bank</a></li>
    <li class="breadcrumb-item active" aria-current="page" style="color: var(--sc-text);">{{ $question ? 'Edit Question' : 'Create Question' }}</li>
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
@php
    $ver = $question?->currentVersion;
    $currentType = old('type', $ver?->type?->value ?? 'single_mcq');
    $existingOptions = $ver?->options?->values() ?? collect();
    $oldOptions = old('options', $existingOptions->pluck('option_text')->all() ?: ['', '', '', '']);
    $oldCorrectSingle = old('correct_option', $existingOptions->search(fn ($o) => $o->is_correct));
    $oldCorrectMulti = old('correct_options', $existingOptions->filter(fn ($o) => $o->is_correct)->keys()->all());
@endphp

<div class="mb-4">
    <h1 class="h4 fw-semibold mb-1" style="color: var(--sc-navy);">{{ $question ? 'Edit Question (New Snapshot Version)' : 'Create Question' }}</h1>
    @if($question)
        <x-sc.alert variant="info" class="mt-3">
            Saving edits creates a new immutable question version (v{{ ($ver?->version_no ?? 1) + 1 }}) so existing examinations and historical attempts remain unaltered.
        </x-sc.alert>
    @endif
</div>

@if($errors->any())
    <x-sc.alert variant="danger" class="mb-4">{{ $errors->first() }}</x-sc.alert>
@endif

<form method="POST" action="{{ $question ? route('teacher.questions.update', $question) : route('teacher.questions.store') }}">
    @csrf
    @if($question)
        @method('PUT')
    @endif

    <div class="row g-4">
        <div class="col-lg-8">
            <x-sc.card title="Question Content">
                <div class="mb-3">
                    <label for="q_type" class="sc-label">Question Type</label>
                    <select id="q_type" name="type" class="form-select sc-input">
                        @foreach($types as $t)
                            <option value="{{ $t->value }}" @selected($currentType === $t->value)>{{ $t->label() }}</option>
                        @endforeach
                    </select>
                </div>

                <div class="mb-3">
                    <label for="q_body" class="sc-label">Question Stem</label>
                    <textarea id="q_body" name="body" rows="4" class="form-control sc-input" required>{{ old('body', $ver?->body) }}</textarea>
                </div>

                <div id="mcqOptionsSection" class="mb-3">
                    <label class="sc-label">Answer Options (Select Correct Answer)</label>
                    <div class="d-flex flex-column gap-2" id="optionRows">
                        @for($i = 0; $i < max(4, count($oldOptions)); $i++)
                            <div class="input-group">
                                <div class="input-group-text bg-white">
                                    <input class="form-check-input mt-0 single-correct-radio" type="radio" name="correct_option" value="{{ $i }}" aria-label="Mark option {{ $i + 1 }} correct" @checked((string)$oldCorrectSingle === (string)$i)>
                                    <input class="form-check-input mt-0 multi-correct-check d-none" type="checkbox" name="correct_options[]" value="{{ $i }}" aria-label="Mark option {{ $i + 1 }} correct" @checked(in_array($i, (array)$oldCorrectMulti))>
                                </div>
                                <input type="text" name="options[{{ $i }}]" class="form-control sc-input" placeholder="Option {{ chr(65 + $i) }}" value="{{ $oldOptions[$i] ?? '' }}">
                            </div>
                        @endfor
                    </div>
                </div>

                <div id="writtenRubricSection" class="mb-3">
                    <label for="q_rubric" class="sc-label">Grading Rubric (For Written Questions)</label>
                    <textarea id="q_rubric" name="rubric_text" rows="2" class="form-control sc-input">{{ old('rubric_text', $ver?->rubric_text) }}</textarea>
                </div>

                <div class="mb-0">
                    <label for="q_explanation" class="sc-label">Post-Release Explanation (Optional)</label>
                    <textarea id="q_explanation" name="explanation" rows="2" class="form-control sc-input">{{ old('explanation', $ver?->explanation) }}</textarea>
                </div>
            </x-sc.card>
        </div>

        <div class="col-lg-4">
            <x-sc.card title="Metadata & Categorization">
                <div class="mb-3">
                    <label for="q_topic_id" class="sc-label">Subject / Domain / Topic</label>
                    <select id="q_topic_id" name="topic_id" class="form-select sc-input" required>
                        @foreach($topics as $topic)
                            <option value="{{ $topic->id }}" @selected((string)old('topic_id', $question?->topic_id) === (string)$topic->id)>
                                {{ $topic->domain?->subject?->name }} &rsaquo; {{ $topic->domain?->name }} &rsaquo; {{ $topic->name }}
                            </option>
                        @endforeach
                    </select>
                </div>

                <div class="mb-3">
                    <label for="q_difficulty" class="sc-label">Difficulty</label>
                    <select id="q_difficulty" name="difficulty" class="form-select sc-input" required>
                        @foreach($difficulties as $d)
                            <option value="{{ $d->value }}" @selected(old('difficulty', $ver?->difficulty?->value ?? 'medium') === $d->value)>{{ $d->label() }}</option>
                        @endforeach
                    </select>
                </div>

                <x-sc.input id="q_marks" name="marks" label="Marks" type="number" step="0.25" min="0.25" :value="old('marks', $ver?->marks ?? '1.00')" required />

                <x-sc.input id="q_tags" name="tags" label="Tags (comma-separated)" :value="old('tags', $ver?->tags_json ? implode(', ', $ver->tags_json) : '')" placeholder="arrays, sorting, midterm" />

                <x-sc.input id="q_source" name="source_attribution" label="Source Attribution" :value="old('source_attribution', $ver?->source_attribution ?? 'Teacher-authored')" />

                <div class="d-flex justify-content-end gap-2 mt-4">
                    <x-sc.button href="{{ route('teacher.questions.index') }}" variant="secondary">Cancel</x-sc.button>
                    <x-sc.button type="submit" variant="primary">Save Question</x-sc.button>
                </div>
            </x-sc.card>
        </div>
    </div>
</form>
@endsection

@push('scripts')
<script>
(function () {
    const typeSelect = document.getElementById('q_type');
    const mcqSection = document.getElementById('mcqOptionsSection');
    const rubricSection = document.getElementById('writtenRubricSection');
    const radios = document.querySelectorAll('.single-correct-radio');
    const checks = document.querySelectorAll('.multi-correct-check');

    function syncTypeUi() {
        const val = typeSelect.value;
        const isObjective = val === 'single_mcq' || val === 'multi_mcq';
        mcqSection.classList.toggle('d-none', !isObjective);
        rubricSection.classList.toggle('d-none', isObjective);
        radios.forEach(r => r.classList.toggle('d-none', val !== 'single_mcq'));
        checks.forEach(c => c.classList.toggle('d-none', val !== 'multi_mcq'));
    }

    typeSelect?.addEventListener('change', syncTypeUi);
    syncTypeUi();
})();
</script>
@endpush
