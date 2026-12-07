<?php

namespace App\Http\Requests;

use Illuminate\Validation\Rule;

class StoreSchoolClassRequest extends BaseSmsRequest
{
    protected function prepareForValidation(): void
    {
        $this->mergeCamelCaseAliases([
            'academicYearId' => 'academic_year_id',
            'homeroomTeacherId' => 'homeroom_teacher_id',
            'gradeLevel' => 'grade_level',
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'academic_year_id' => [
                'required',
                'integer',
                Rule::exists('academic_years', 'id')->whereNull('deleted_at'),
            ],
            'homeroom_teacher_id' => [
                'nullable',
                'integer',
                Rule::exists('teachers', 'id')->whereNull('deleted_at'),
            ],
            'code' => [
                'required',
                'string',
                'max:40',
                Rule::unique('classes', 'code')->where(
                    fn ($q) => $q->where('academic_year_id', $this->input('academic_year_id'))
                        ->whereNull('deleted_at')
                ),
            ],
            'name' => ['required', 'string', 'max:120'],
            'grade_level' => ['required', 'string', 'max:40'],
            'section' => ['nullable', 'string', 'max:20'],
            'room' => ['nullable', 'string', 'max:40'],
            'capacity' => ['required', 'integer', 'min:1', 'max:500'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'academic_year_id.required' => 'សូមជ្រើសរើសឆ្នាំសិក្សា',
            'code.required' => 'សូមបញ្ចូលកូដថ្នាក់រៀន',
            'code.unique' => 'កូដថ្នាក់រៀននេះមានរួចហើយក្នុងឆ្នាំសិក្សានេះ',
            'name.required' => 'សូមបញ្ចូលឈ្មោះថ្នាក់រៀន',
            'grade_level.required' => 'សូមបញ្ចូលកម្រិតថ្នាក់',
            'capacity.min' => 'ចំនួនកំណត់សិស្សត្រូវធំជាង ០',
        ];
    }
}
