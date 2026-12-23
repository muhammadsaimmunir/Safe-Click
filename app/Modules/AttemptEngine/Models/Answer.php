<?php

namespace App\Modules\AttemptEngine\Models;

use App\Modules\Evaluation\Models\TeacherFeedback;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;

/**
 * Persisted student response with monotonic client_seq guard against stale autosaves (FR-10).
 */
class Answer extends Model
{
    public $timestamps = false;

    protected $fillable = [
        'attempt_id',
        'attempt_question_id',
        'selected_option_id',
        'selected_option_ids_json',
        'answer_text',
        'awarded_marks',
        'client_seq',
        'saved_at',
    ];

    protected function casts(): array
    {
        return [
            'selected_option_ids_json' => 'array',
            'awarded_marks' => 'decimal:2',
            'saved_at' => 'datetime',
        ];
    }

    public function attempt(): BelongsTo
    {
        return $this->belongsTo(Attempt::class, 'attempt_id');
    }

    public function attemptQuestion(): BelongsTo
    {
        return $this->belongsTo(AttemptQuestion::class, 'attempt_question_id');
    }

    public function feedback(): HasOne
    {
        return $this->hasOne(TeacherFeedback::class, 'answer_id');
    }
}
