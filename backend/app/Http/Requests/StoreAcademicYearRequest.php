<?php

namespace App\Http\Requests;

use Illuminate\Validation\Rule;

class StoreAcademicYearRequest extends BaseSmsRequest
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
        return [
            'name' => [
                'required',
                'string',
                'max:60',
                Rule::unique('academic_years', 'name')->whereNull('deleted_at'),
            ],
            'start_date' => ['required', 'date'],
            'end_date' => ['required', 'date', 'after:start_date'],
            'is_current' => ['nullable', 'boolean'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'name.required' => 'សូមបញ្ចូលឈ្មោះឆ្នាំសិក្សា',
            'name.unique' => 'ឈ្មោះឆ្នាំសិក្សានេះមានរួចហើយ',
            'start_date.required' => 'សូមជ្រើសរើសថ្ងៃចាប់ផ្តើម',
            'end_date.required' => 'សូមជ្រើសរើសថ្ងៃបញ្ចប់',
            'end_date.after' => 'ថ្ងៃបញ្ចប់ត្រូវតែក្រោយថ្ងៃចាប់ផ្តើម',
        ];
    }
}
