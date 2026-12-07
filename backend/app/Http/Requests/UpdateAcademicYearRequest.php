<?php

namespace App\Http\Requests;

use App\Models\AcademicYear;
use Illuminate\Validation\Rule;

class UpdateAcademicYearRequest extends BaseSmsRequest
{
    protected function prepareForValidation(): void
    {
        $this->mergeCamelCaseAliases([
            'startDate' => 'start_date',
            'endDate' => 'end_date',
            'isCurrent' => 'is_current',
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        $routeParam = $this->route('academic_year') ?? $this->route('academicYear');
        $yearId = $routeParam instanceof AcademicYear ? $routeParam->id : $routeParam;

        return [
            'name' => [
                'sometimes',
                'required',
                'string',
                'max:60',
                Rule::unique('academic_years', 'name')->whereNull('deleted_at')->ignore($yearId),
            ],
            'start_date' => ['sometimes', 'required', 'date'],
            'end_date' => ['sometimes', 'required', 'date', 'after:start_date'],
            'is_current' => ['nullable', 'boolean'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'name.unique' => 'ឈ្មោះឆ្នាំសិក្សានេះមានរួចហើយ',
            'end_date.after' => 'ថ្ងៃបញ្ចប់ត្រូវតែក្រោយថ្ងៃចាប់ផ្តើម',
        ];
    }
}
