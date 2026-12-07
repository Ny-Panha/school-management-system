<?php

namespace App\Http\Requests;

use App\Enums\ExamSessionStatus;
use App\Enums\TermCode;
use Illuminate\Validation\Rule;

class UpdateExamSessionRequest extends BaseSmsRequest
{
    protected function prepareForValidation(): void
    {
        $this->mergeCamelCaseAliases([
            'academicYearId' => 'academic_year_id',
            'classId' => 'class_id',
            'subjectId' => 'subject_id',
            'examDate' => 'exam_date',
            'startTime' => 'start_time',
            'endTime' => 'end_time',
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
            'term' => ['sometimes', 'required', Rule::in(TermCode::values())],
            'title' => ['sometimes', 'required', 'string', 'max:160'],
            'exam_date' => ['sometimes', 'required', 'date'],
            'start_time' => ['sometimes', 'required', 'date_format:H:i'],
            'end_time' => ['sometimes', 'required', 'date_format:H:i'],
            'room' => ['nullable', 'string', 'max:40'],
            'max_score' => ['sometimes', 'required', 'numeric', 'gt:0', 'max:1000'],
            'status' => ['sometimes', 'required', Rule::in(ExamSessionStatus::values())],
        ];
    }
}
