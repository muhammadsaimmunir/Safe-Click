<?php

namespace App\Modules\AttemptEngine\Models;

use App\Models\User;
use App\Modules\AttemptEngine\Domain\AttemptStatus;
use App\Modules\Evaluation\Models\ExamResult;
use App\Modules\Examination\Models\Exam;
use App\Modules\Monitoring\Models\ActivityLog;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

/**
 * Authoritative server record for a student's attempt lifecycle and deadlines (FR-09, FR-14).
 */
class Attempt extends Model
{
    protected $fillable = [
        'exam_id',
        'student_id',
        'attempt_number',
        'started_at',
        'effective_end_at',
        'submitted_at',
        'status',
        'submission_reason',
        'active_lock_flag',
        'interruption_count',
        'flagged_for_review',
        'review_notes',
        'interruption_started_at',
        'paused_seconds',
    ];

    protected function casts(): array
    {
        return [
            'started_at' => 'datetime',
            'effective_end_at' => 'datetime',
            'submitted_at' => 'datetime',
            'interruption_started_at' => 'datetime',
            'flagged_for_review' => 'boolean',
            'status' => AttemptStatus::class,
        ];
    }

    public function exam(): BelongsTo
    {
        return $this->belongsTo(Exam::class, 'exam_id');
    }

    public function student(): BelongsTo
    {
        return $this->belongsTo(User::class, 'student_id');
    }

    public function attemptQuestions(): HasMany
    {
        return $this->hasMany(AttemptQuestion::class, 'attempt_id')->orderBy('order_no');
    }

    public function answers(): HasMany
    {
        return $this->hasMany(Answer::class, 'attempt_id');
    }

    public function result(): HasOne
    {
        return $this->hasOne(ExamResult::class, 'attempt_id');
    }

    public function activityLogs(): HasMany
    {
        return $this->hasMany(ActivityLog::class, 'attempt_id')->orderBy('event_time')->orderBy('id');
    }

    public function isInProgress(): bool
    {
        return $this->status === AttemptStatus::InProgress;
    }
}
