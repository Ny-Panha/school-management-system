<?php

namespace App\Http\Requests;

use App\Models\SchoolClass;
use Illuminate\Validation\Rule;

class UpdateSchoolClassRequest extends BaseSmsRequest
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
        $routeParam = $this->route('school_class') ?? $this->route('class') ?? $this->route('schoolClass');
        $classModel = $routeParam instanceof SchoolClass
            ? $routeParam
            : SchoolClass::query()->find($routeParam);

        $classId = $classModel?->id;
        $yearId = $this->input('academic_year_id', $classModel?->academic_year_id);

        return [
            'academic_year_id' => [
                'sometimes',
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
                'sometimes',
                'required',
                'string',
                'max:40',
                Rule::unique('classes', 'code')
                    ->where(fn ($q) => $q->where('academic_year_id', $yearId)->whereNull('deleted_at'))
                    ->ignore($classId),
            ],
            'name' => ['sometimes', 'required', 'string', 'max:120'],
            'grade_level' => ['sometimes', 'required', 'string', 'max:40'],
            'section' => ['nullable', 'string', 'max:20'],
            'room' => ['nullable', 'string', 'max:40'],
            'capacity' => ['sometimes', 'required', 'integer', 'min:1', 'max:500'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'code.unique' => 'កូដថ្នាក់រៀននេះមានរួចហើយក្នុងឆ្នាំសិក្សានេះ',
            'capacity.min' => 'ចំនួនកំណត់សិស្សត្រូវធំជាង ០',
        ];
    }
}
