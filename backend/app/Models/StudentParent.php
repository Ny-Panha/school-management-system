<?php

namespace App\Models;

use App\Enums\RelationshipType;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class StudentParent extends Model
{
    protected $table = 'student_parents';

    protected $fillable = [
        'student_id',
        'parent_id',
        'relationship',
        'is_primary',
        'receive_alerts',
    ];

    protected function casts(): array
    {
        return [
            'relationship' => RelationshipType::class,
            'is_primary' => 'boolean',
            'receive_alerts' => 'boolean',
            'created_at' => 'datetime',
            'updated_at' => 'datetime',
        ];
    }

    public function student(): BelongsTo
    {
        return $this->belongsTo(Student::class, 'student_id');
    }

    public function parentProfile(): BelongsTo
    {
        return $this->belongsTo(ParentProfile::class, 'parent_id');
    }
}
