<?php

namespace App\Http\Requests;

use App\Enums\ExamSessionStatus;
use App\Enums\TermCode;
use Illuminate\Validation\Rule;

class StoreExamSessionRequest extends BaseSmsRequest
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
            'academic_year_id' => ['nullable', 'integer', Rule::exists('academic_years', 'id')->whereNull('deleted_at')],
            'class_id' => ['required', 'integer', Rule::exists('classes', 'id')->whereNull('deleted_at')],
            'subject_id' => ['required', 'integer', Rule::exists('subjects', 'id')->whereNull('deleted_at')],
            'term' => ['required', Rule::in(TermCode::values())],
            'title' => ['required', 'string', 'max:160'],
            'exam_date' => ['required', 'date'],
            'start_time' => ['required', 'date_format:H:i'],
            'end_time' => ['required', 'date_format:H:i', 'after:start_time'],
            'room' => ['nullable', 'string', 'max:40'],
            'max_score' => ['nullable', 'numeric', 'gt:0', 'max:1000'],
            'status' => ['nullable', Rule::in(ExamSessionStatus::values())],
        ];
    }
}
