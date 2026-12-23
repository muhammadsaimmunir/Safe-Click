<?php

namespace App\Modules\Examination\Models;

use App\Modules\Academic\Models\Domain;
use App\Modules\Academic\Models\Subject;
use App\Modules\Academic\Models\Topic;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Parameterized random question-pool criterion bound to an examination (FR-07).
 */
class ExamSelectionRule extends Model
{
    protected $fillable = [
        'exam_id',
        'subject_id',
        'domain_id',
        'topic_id',
        'difficulty',
        'question_type',
        'question_count',
        'marks_per_question',
    ];

    protected function casts(): array
    {
        return [
            'marks_per_question' => 'decimal:2',
        ];
    }

    public function exam(): BelongsTo
    {
        return $this->belongsTo(Exam::class, 'exam_id');
    }

    public function subject(): BelongsTo
    {
        return $this->belongsTo(Subject::class, 'subject_id');
    }

    public function domain(): BelongsTo
    {
        return $this->belongsTo(Domain::class, 'domain_id');
    }

    public function topic(): BelongsTo
    {
        return $this->belongsTo(Topic::class, 'topic_id');
    }
}
