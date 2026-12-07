<?php

namespace App\Models;

use App\Enums\GenderType;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Teacher extends Model
{
    use SoftDeletes;

    protected $fillable = [
        'user_id',
        'teacher_code',
        'first_name',
        'last_name',
        'khmer_name',
        'gender',
        'specialization',
        'hire_date',
        'address',
        'avatar_url',
    ];

    protected function casts(): array
    {
        return [
            'gender' => GenderType::class,
            'hire_date' => 'date',
            'created_at' => 'datetime',
            'updated_at' => 'datetime',
            'deleted_at' => 'datetime',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function homeroomClasses(): HasMany
    {
        return $this->hasMany(SchoolClass::class, 'homeroom_teacher_id');
    }

    public function schedules(): HasMany
    {
        return $this->hasMany(Schedule::class, 'teacher_id');
    }

    public function recordedGrades(): HasMany
    {
        return $this->hasMany(Grade::class, 'recorded_by');
    }
}
