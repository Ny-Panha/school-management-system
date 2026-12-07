<?php

namespace App\Http\Requests;

use Illuminate\Validation\Rule;

class StoreScheduleRequest extends BaseSmsRequest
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
            'class_id' => ['required', 'integer', Rule::exists('classes', 'id')->whereNull('deleted_at')],
            'subject_id' => ['required', 'integer', Rule::exists('subjects', 'id')->whereNull('deleted_at')],
            'teacher_id' => ['required', 'integer', Rule::exists('teachers', 'id')->whereNull('deleted_at')],
            'day_of_week' => ['required', 'integer', 'between:1,7'],
            'start_time' => ['required', 'date_format:H:i'],
            'end_time' => ['required', 'date_format:H:i', 'after:start_time'],
            'room' => ['nullable', 'string', 'max:40'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'day_of_week.between' => 'ថ្ងៃសិក្សាត្រូវស្ថិតនៅចន្លោះ ១ (ច័ន្ទ) ដល់ ៧ (អាទិត្យ)',
            'end_time.after' => 'ម៉ោងបញ្ចប់ត្រូវតែក្រោយម៉ោងចាប់ផ្តើម',
        ];
    }
}
