<?php

namespace App\Models;

use App\Enums\ExamSessionStatus;
use App\Enums\TermCode;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

class ExamSession extends Model
{
    use SoftDeletes;

    protected $fillable = [
        'academic_year_id',
        'class_id',
        'subject_id',
        'term',
        'title',
        'exam_date',
        'start_time',
        'end_time',
        'room',
        'max_score',
        'status',
        'created_by',
    ];

    protected function casts(): array
    {
        return [
            'term' => TermCode::class,
            'exam_date' => 'date',
            'max_score' => 'decimal:2',
            'status' => ExamSessionStatus::class,
            'created_at' => 'datetime',
            'updated_at' => 'datetime',
            'deleted_at' => 'datetime',
        ];
    }

    public function academicYear(): BelongsTo
    {
        return $this->belongsTo(AcademicYear::class, 'academic_year_id');
    }

    public function schoolClass(): BelongsTo
    {
        return $this->belongsTo(SchoolClass::class, 'class_id');
    }

    public function subject(): BelongsTo
    {
        return $this->belongsTo(Subject::class, 'subject_id');
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }
}
