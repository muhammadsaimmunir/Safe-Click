<div class="row g-2 align-items-end p-2 border rounded-2 sc-pool-rule-row" style="border-color: var(--sc-border) !important; background: var(--sc-bg);">
    <div class="col-md-3">
        <label class="sc-label">Topic (Optional)</label>
        <select name="selection_rules[{{ $index }}][topic_id]" data-rule-field="topic_id" class="form-select form-select-sm sc-input">
            <option value="">Any Topic</option>
            @foreach($topics as $topic)
                <option value="{{ $topic->id }}" @selected((string)($rule?->topic_id ?? '') === (string)$topic->id)>
                    {{ $topic->domain?->subject?->name }} &rsaquo; {{ $topic->name }}
                </option>
            @endforeach
        </select>
    </div>
    <div class="col-md-2">
        <label class="sc-label">Difficulty</label>
        <select name="selection_rules[{{ $index }}][difficulty]" data-rule-field="difficulty" class="form-select form-select-sm sc-input">
            <option value="">Any</option>
            @foreach($difficulties as $d)
                <option value="{{ $d->value }}" @selected(($rule?->difficulty ?? '') === $d->value)>{{ $d->label() }}</option>
            @endforeach
        </select>
    </div>
    <div class="col-md-2">
        <label class="sc-label">Type</label>
        <select name="selection_rules[{{ $index }}][question_type]" data-rule-field="question_type" class="form-select form-select-sm sc-input">
            <option value="">Any</option>
            @foreach($questionTypes as $t)
                <option value="{{ $t->value }}" @selected(($rule?->question_type ?? '') === $t->value)>{{ $t->label() }}</option>
            @endforeach
        </select>
    </div>
    <div class="col-md-2">
        <label class="sc-label">Count</label>
        <input type="number" min="1" max="200" name="selection_rules[{{ $index }}][question_count]" data-rule-field="question_count" class="form-control form-control-sm sc-input" placeholder="e.g. 5" value="{{ $rule?->question_count }}">
    </div>
    <div class="col-md-2">
        <label class="sc-label">Marks / Q</label>
        <input type="number" step="0.25" min="0.25" name="selection_rules[{{ $index }}][marks_per_question]" class="form-control form-control-sm sc-input" placeholder="Default" value="{{ $rule?->marks_per_question }}">
    </div>
    <div class="col-md-1 d-flex flex-column align-items-end justify-content-between gap-1">
        @if($availability)
            <span class="badge sc-pool-availability {{ $availability['sufficient'] ? 'bg-success-subtle text-success' : 'bg-danger-subtle text-danger' }}">
                {{ $availability['available'] }} matching
            </span>
        @else
            <span class="badge sc-pool-availability bg-secondary-subtle text-secondary">Pool</span>
        @endif
        <button type="button" class="btn btn-sm btn-link text-danger p-0 sc-remove-rule">Remove</button>
    </div>
</div>
