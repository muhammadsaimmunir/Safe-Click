<?php

namespace App\Modules\Academic\Models;

use App\Models\User;
use Database\Factories\StudentGroupFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

class StudentGroup extends Model
{
    use HasFactory;

    protected $table = 'student_groups';

    protected $fillable = [
        'name',
        'class_id',
        'created_by',
    ];

    public function academicClass(): BelongsTo
    {
        return $this->belongsTo(AcademicClass::class, 'class_id');
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function members(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'group_memberships', 'group_id', 'student_id')
            ->withPivot('joined_at');
    }

    protected static function newFactory()
    {
        return StudentGroupFactory::new();
    }
}
