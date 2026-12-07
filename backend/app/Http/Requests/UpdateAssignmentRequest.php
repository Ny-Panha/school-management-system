<?php

namespace App\Http\Requests;

use App\Enums\AssignmentStatus;
use Illuminate\Validation\Rule;

class UpdateAssignmentRequest extends BaseSmsRequest
{
    protected function prepareForValidation(): void
    {
        $this->mergeCamelCaseAliases([
            'academicYearId' => 'academic_year_id',
            'classId' => 'class_id',
            'subjectId' => 'subject_id',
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
            'academic_year_id' => ['sometimes', 'required', 'integer', Rule::exists('academic_years', 'id')->whereNull('deleted_at')],
            'class_id' => ['sometimes', 'required', 'integer', Rule::exists('classes', 'id')->whereNull('deleted_at')],
            'subject_id' => ['sometimes', 'required', 'integer', Rule::exists('subjects', 'id')->whereNull('deleted_at')],
            'title' => ['sometimes', 'required', 'string', 'max:160'],
            'description' => ['nullable', 'string', 'max:5000'],
            'due_at' => ['sometimes', 'required', 'date'],
            'max_score' => ['sometimes', 'required', 'numeric', 'gt:0', 'max:1000'],
            'status' => ['sometimes', 'required', Rule::in(AssignmentStatus::values())],
        ];
    }
}
