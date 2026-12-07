<?php

namespace App\Models;

use App\Enums\AssessmentType;
use App\Enums\TermCode;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Grade extends Model
{
    protected $fillable = [
        'enrollment_id',
        'subject_id',
        'recorded_by',
        'term_code',
        'assessment_type',
        'assessment_label',
        'score',
        'max_score',
        'weight',
        'letter_grade',
        'gpa_point',
        'is_published',
        'is_locked',
        'remark',
    ];

    protected function casts(): array
    {
        return [
            'term_code' => TermCode::class,
            'assessment_type' => AssessmentType::class,
            'score' => 'decimal:2',
            'max_score' => 'decimal:2',
            'weight' => 'decimal:2',
            'gpa_point' => 'decimal:2',
            'is_published' => 'boolean',
            'is_locked' => 'boolean',
            'created_at' => 'datetime',
            'updated_at' => 'datetime',
        ];
    }

    public function enrollment(): BelongsTo
    {
        return $this->belongsTo(Enrollment::class, 'enrollment_id');
    }

    public function subject(): BelongsTo
    {
        return $this->belongsTo(Subject::class, 'subject_id');
    }

    public function recorder(): BelongsTo
    {
        return $this->belongsTo(Teacher::class, 'recorded_by');
    }
}
