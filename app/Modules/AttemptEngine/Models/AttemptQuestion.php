<?php

namespace App\Modules\AttemptEngine\Models;

use App\Modules\QuestionBank\Models\QuestionVersion;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

/**
 * Persisted student-specific question order and review flag for an exam attempt (BR-03).
 */
class AttemptQuestion extends Model
{
    public $timestamps = false;

    protected $fillable = [
        'attempt_id',
        'question_version_id',
        'marks',
        'order_no',
        'is_marked_for_review',
    ];

    protected function casts(): array
    {
        return [
            'marks' => 'decimal:2',
            'is_marked_for_review' => 'boolean',
        ];
    }

    public function attempt(): BelongsTo
    {
        return $this->belongsTo(Attempt::class, 'attempt_id');
    }

    public function questionVersion(): BelongsTo
    {
        return $this->belongsTo(QuestionVersion::class, 'question_version_id');
    }

    public function optionOrders(): HasMany
    {
        return $this->hasMany(AttemptOptionOrder::class, 'attempt_question_id')->orderBy('display_order');
    }

    public function answer(): HasOne
    {
        return $this->hasOne(Answer::class, 'attempt_question_id');
    }
}
