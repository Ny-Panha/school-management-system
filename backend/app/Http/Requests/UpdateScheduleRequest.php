<?php

namespace App\Http\Requests;

use Illuminate\Validation\Rule;

class UpdateScheduleRequest extends BaseSmsRequest
{
    protected function prepareForValidation(): void
    {
        $this->mergeCamelCaseAliases([
            'classId' => 'class_id',
            'subjectId' => 'subject_id',
            'teacherId' => 'teacher_id',
            'dayOfWeek' => 'day_of_week',
            'startTime' => 'start_time',
            'endTime' => 'end_time',
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'class_id' => ['sometimes', 'required', 'integer', Rule::exists('classes', 'id')->whereNull('deleted_at')],
            'subject_id' => ['sometimes', 'required', 'integer', Rule::exists('subjects', 'id')->whereNull('deleted_at')],
            'teacher_id' => ['sometimes', 'required', 'integer', Rule::exists('teachers', 'id')->whereNull('deleted_at')],
            'day_of_week' => ['sometimes', 'required', 'integer', 'between:1,7'],
            'start_time' => ['sometimes', 'required', 'date_format:H:i'],
            'end_time' => ['sometimes', 'required', 'date_format:H:i'],
            'room' => ['nullable', 'string', 'max:40'],
        ];
    }
}
