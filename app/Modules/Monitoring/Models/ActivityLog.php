<?php

namespace App\Modules\Monitoring\Models;

use App\Modules\AttemptEngine\Models\Attempt;
use App\Modules\Monitoring\Domain\ActivityEventType;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Browser-reported observation record stored with authoritative server UTC timestamp (FR-12, BR-08).
 */
class ActivityLog extends Model
{
    public $timestamps = false;

    protected $fillable = [
        'attempt_id',
        'event_type',
        'event_time',
        'client_event_id',
        'details_json',
    ];

    protected function casts(): array
    {
        return [
            'event_type' => ActivityEventType::class,
            'event_time' => 'datetime',
            'details_json' => 'array',
        ];
    }

    public function attempt(): BelongsTo
    {
        return $this->belongsTo(Attempt::class, 'attempt_id');
    }
}
