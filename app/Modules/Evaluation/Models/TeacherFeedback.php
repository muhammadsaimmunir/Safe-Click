<?php

namespace App\Modules\Evaluation\Models;

use App\Models\User;
use App\Modules\AttemptEngine\Models\Answer;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Instructor marks and qualitative feedback bound to a student's written answer (FR-16).
 */
class TeacherFeedback extends Model
{
    protected $table = 'teacher_feedback';

    public $timestamps = false;

    protected $fillable = [
        'answer_id',
        'teacher_id',
        'marks',
        'feedback_text',
        'updated_at',
    ];

    protected function casts(): array
    {
        return [
            'marks' => 'decimal:2',
            'updated_at' => 'datetime',
        ];
    }

    public function answer(): BelongsTo
    {
        return $this->belongsTo(Answer::class, 'answer_id');
    }

    public function teacher(): BelongsTo
    {
        return $this->belongsTo(User::class, 'teacher_id');
    }
}
