<?php

namespace App\Http\Requests;

use Illuminate\Validation\Rule;

class BulkStoreEnrollmentRequest extends BaseSmsRequest
{
    protected function prepareForValidation(): void
    {
        $this->mergeCamelCaseAliases([
            'classId' => 'class_id',
            'academicYearId' => 'academic_year_id',
            'studentIds' => 'student_ids',
            'enrolledAt' => 'enrolled_at',
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'class_id' => ['required', 'integer', Rule::exists('classes', 'id')->whereNull('deleted_at')],
            'academic_year_id' => ['nullable', 'integer', Rule::exists('academic_years', 'id')->whereNull('deleted_at')],
            'student_ids' => ['required', 'array', 'min:1'],
            'student_ids.*' => ['required', 'integer', 'distinct', Rule::exists('students', 'id')->whereNull('deleted_at')],
            'enrolled_at' => ['nullable', 'date'],
        ];
    }
}
