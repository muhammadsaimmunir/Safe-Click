<?php

namespace App\Modules\QuestionBank\Models;

use App\Models\User;
use App\Modules\Academic\Models\Topic;
use Database\Factories\QuestionFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Logical question identity pointing to its latest immutable QuestionVersion snapshot.
 */
class Question extends Model
{
    use HasFactory;

    protected $fillable = [
        'created_by',
        'topic_id',
        'current_version_id',
        'status',
    ];

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function topic(): BelongsTo
    {
        return $this->belongsTo(Topic::class);
    }

    public function currentVersion(): BelongsTo
    {
        return $this->belongsTo(QuestionVersion::class, 'current_version_id');
    }

    public function versions(): HasMany
    {
        return $this->hasMany(QuestionVersion::class)->orderByDesc('version_no');
    }

    protected static function newFactory()
    {
        return QuestionFactory::new();
    }
}
