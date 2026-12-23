<?php

namespace App\Modules\Examination\Models;

use App\Models\User;
use App\Modules\Academic\Models\Subject;
use App\Modules\Examination\Domain\ExamReleaseMode;
use App\Modules\Examination\Domain\ExamSelectionMode;
use App\Modules\Examination\Domain\ExamStatus;
use Database\Factories\ExamFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Core SafeClick examination definition covering configuration, scheduling, policy flags, and lifecycle.
 */
class Exam extends Model
{
    use HasFactory;

    protected $attributes = [
        'attempt_limit' => 1,
        'pass_threshold_percent' => 50.00,
        'total_marks' => 0.00,
        'negative_marking_ratio' => 0.0000,
        'shuffle_questions' => true,
        'shuffle_options' => true,
        'secure_mode_enabled' => true,
        'release_mode' => 'manual',
        'selection_mode' => 'manual',
        'status' => 'draft',
    ];

    protected $fillable = [
        'created_by',
        'subject_id',
        'title',
        'description',
        'instructions',
        'duration_seconds',
        'start_at',
        'end_at',
        'attempt_limit',
        'pass_threshold_percent',
        'total_marks',
        'negative_marking_ratio',
        'shuffle_questions',
        'shuffle_options',
        'secure_mode_enabled',
        'release_mode',
        'selection_mode',
        'settings_json',
        'status',
        'published_at',
        'closed_at',
        'archived_at',
    ];

    protected function casts(): array
    {
        return [
            'start_at' => 'datetime',
            'end_at' => 'datetime',
            'published_at' => 'datetime',
            'closed_at' => 'datetime',
            'archived_at' => 'datetime',
            'pass_threshold_percent' => 'decimal:2',
            'total_marks' => 'decimal:2',
            'negative_marking_ratio' => 'decimal:4',
            'shuffle_questions' => 'boolean',
            'shuffle_options' => 'boolean',
            'secure_mode_enabled' => 'boolean',
            'release_mode' => ExamReleaseMode::class,
            'selection_mode' => ExamSelectionMode::class,
            'status' => ExamStatus::class,
            'settings_json' => 'array',
        ];
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function subject(): BelongsTo
    {
        return $this->belongsTo(Subject::class, 'subject_id');
    }

    public function examQuestions(): HasMany
    {
        return $this->hasMany(ExamQuestion::class, 'exam_id')->orderBy('order_no');
    }

    public function selectionRules(): HasMany
    {
        return $this->hasMany(ExamSelectionRule::class, 'exam_id')->orderBy('id');
    }

    public function assignments(): HasMany
    {
        return $this->hasMany(ExamAssignment::class, 'exam_id')->orderBy('id');
    }

    public function hasStartedAttempts(): bool
    {
        if (! Schema::hasTable('attempts')) {
            return false;
        }

        return DB::table('attempts')->where('exam_id', $this->id)->exists();
    }

    public function isEditableDraft(): bool
    {
        return $this->status === ExamStatus::Draft && ! $this->hasStartedAttempts();
    }

    public function policySetting(string $key, mixed $default = null): mixed
    {
        return $this->settings_json[$key] ?? $default;
    }

    protected static function newFactory(): ExamFactory
    {
        return ExamFactory::new();
    }
}
