<?php

namespace App\Modules\Evaluation\Models;

use App\Modules\AttemptEngine\Models\Attempt;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Aggregated score and release state for a finalized exam attempt (BR-06, BR-07).
 */
class ExamResult extends Model
{
    protected $table = 'results';

    public $timestamps = false;

    protected $fillable = [
        'attempt_id',
        'objective_score',
        'written_score',
        'total_score',
        'max_score',
        'percentage',
        'is_passed',
        'released_at',
        'graded_at',
    ];

    protected function casts(): array
    {
        return [
            'objective_score' => 'decimal:2',
            'written_score' => 'decimal:2',
            'total_score' => 'decimal:2',
            'max_score' => 'decimal:2',
            'percentage' => 'decimal:2',
            'is_passed' => 'boolean',
            'released_at' => 'datetime',
            'graded_at' => 'datetime',
        ];
    }

    public function attempt(): BelongsTo
    {
        return $this->belongsTo(Attempt::class, 'attempt_id');
    }
}
