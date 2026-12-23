<?php

namespace App\Modules\QuestionBank\Models;

use App\Modules\QuestionBank\Domain\QuestionDifficulty;
use App\Modules\QuestionBank\Domain\QuestionType;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Immutable snapshot of question content, marks, options, and answer keys (SRS §5.9).
 */
class QuestionVersion extends Model
{
    public $timestamps = false;

    protected $fillable = [
        'question_id',
        'version_no',
        'type',
        'difficulty',
        'body',
        'marks',
        'rubric_text',
        'explanation',
        'tags_json',
        'source_attribution',
        'content_hash',
        'created_at',
    ];

    protected function casts(): array
    {
        return [
            'type' => QuestionType::class,
            'difficulty' => QuestionDifficulty::class,
            'marks' => 'decimal:2',
            'tags_json' => 'array',
            'created_at' => 'datetime',
        ];
    }

    public function question(): BelongsTo
    {
        return $this->belongsTo(Question::class);
    }

    public function options(): HasMany
    {
        return $this->hasMany(QuestionOption::class, 'question_version_id')->orderBy('display_order');
    }
}
