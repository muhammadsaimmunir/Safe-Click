<?php

namespace App\Modules\AttemptEngine\Models;

use App\Modules\QuestionBank\Models\QuestionOption;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Persisted student-specific MCQ option ordering (BR-03).
 */
class AttemptOptionOrder extends Model
{
    public $timestamps = false;

    protected $fillable = [
        'attempt_question_id',
        'question_option_id',
        'display_order',
    ];

    public function attemptQuestion(): BelongsTo
    {
        return $this->belongsTo(AttemptQuestion::class, 'attempt_question_id');
    }

    public function questionOption(): BelongsTo
    {
        return $this->belongsTo(QuestionOption::class, 'question_option_id');
    }
}
