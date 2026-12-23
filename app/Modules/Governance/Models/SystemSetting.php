<?php

namespace App\Modules\Governance\Models;

use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Institution-wide platform configuration setting stored in MySQL/MariaDB.
 */
class SystemSetting extends Model
{
    public $timestamps = false;

    public $incrementing = false;

    protected $primaryKey = 'setting_key';

    protected $keyType = 'string';

    protected $fillable = [
        'setting_key',
        'setting_value',
        'value_type',
        'updated_by',
        'updated_at',
    ];

    protected function casts(): array
    {
        return [
            'updated_at' => 'datetime',
        ];
    }

    public function updatedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'updated_by');
    }
}
