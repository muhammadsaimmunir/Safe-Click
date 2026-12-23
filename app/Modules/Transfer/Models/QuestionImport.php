<?php

namespace App\Modules\Transfer\Models;

use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class QuestionImport extends Model
{
    public $timestamps = false;

    protected $table = 'imports';

    protected $fillable = [
        'uploaded_by',
        'file_name',
        'stored_path',
        'file_hash',
        'preview_token',
        'total_rows',
        'imported_rows',
        'failed_rows',
        'status',
        'preview_payload_json',
        'error_summary_json',
        'committed_at',
        'created_at',
    ];

    protected function casts(): array
    {
        return [
            'preview_payload_json' => 'array',
            'error_summary_json' => 'array',
            'committed_at' => 'datetime',
            'created_at' => 'datetime',
        ];
    }

    public function uploader(): BelongsTo
    {
        return $this->belongsTo(User::class, 'uploaded_by');
    }
}
