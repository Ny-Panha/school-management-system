<?php

namespace App\Http\Requests;

use App\Enums\AssignmentStatus;
use Illuminate\Validation\Rule;

class StoreAssignmentRequest extends BaseSmsRequest
{
    protected function prepareForValidation(): void
    {
        $this->mergeCamelCaseAliases([
            'academicYearId' => 'academic_year_id',
            'classId' => 'class_id',
            'subjectId' => 'subject_id',
            'teacherId' => 'teacher_id',
            'dueAt' => 'due_at',
            'maxScore' => 'max_score',
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'academic_year_id' => ['nullable', 'integer', Rule::exists('academic_years', 'id')->whereNull('deleted_at')],
            'class_id' => ['required', 'integer', Rule::exists('classes', 'id')->whereNull('deleted_at')],
            'subject_id' => ['required', 'integer', Rule::exists('subjects', 'id')->whereNull('deleted_at')],
            'teacher_id' => ['nullable', 'integer', Rule::exists('teachers', 'id')->whereNull('deleted_at')],
            'title' => ['required', 'string', 'max:160'],
            'description' => ['nullable', 'string', 'max:5000'],
            'due_at' => ['required', 'date'],
            'max_score' => ['nullable', 'numeric', 'gt:0', 'max:1000'],
            'status' => ['nullable', Rule::in(AssignmentStatus::values())],
        ];
    }
}
