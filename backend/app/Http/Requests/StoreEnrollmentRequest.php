<?php

namespace App\Http\Requests;

use App\Enums\EnrollmentStatus;
use Illuminate\Validation\Rule;

class StoreEnrollmentRequest extends BaseSmsRequest
{
    protected function prepareForValidation(): void
    {
        $this->mergeCamelCaseAliases([
            'studentId' => 'student_id',
            'classId' => 'class_id',
            'academicYearId' => 'academic_year_id',
            'rollNumber' => 'roll_number',
            'enrolledAt' => 'enrolled_at',
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'student_id' => ['required', 'integer', Rule::exists('students', 'id')->whereNull('deleted_at')],
            'class_id' => ['required', 'integer', Rule::exists('classes', 'id')->whereNull('deleted_at')],
            'academic_year_id' => ['nullable', 'integer', Rule::exists('academic_years', 'id')->whereNull('deleted_at')],
            'roll_number' => ['nullable', 'string', 'max:20'],
            'status' => ['nullable', Rule::in(EnrollmentStatus::values())],
            'enrolled_at' => ['nullable', 'date'],
        ];
    }
}
