<?php

namespace App\Modules\Examination\Models;

use App\Modules\QuestionBank\Models\QuestionVersion;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Frozen QuestionVersion reference pinned into an examination with per-exam marks and base ordering.
 */
class ExamQuestion extends Model
{
    public $timestamps = false;

    protected $fillable = [
        'exam_id',
        'question_version_id',
        'marks',
        'order_no',
        'selection_source',
        'selection_rule_id',
    ];

    protected function casts(): array
    {
        return [
            'marks' => 'decimal:2',
        ];
    }

    public function exam(): BelongsTo
    {
        return $this->belongsTo(Exam::class, 'exam_id');
    }

    public function questionVersion(): BelongsTo
    {
        return $this->belongsTo(QuestionVersion::class, 'question_version_id');
    }
}
