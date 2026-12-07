<?php

namespace App\Http\Requests;

use Illuminate\Validation\Rule;

class StoreSubjectRequest extends BaseSmsRequest
{
    protected function prepareForValidation(): void
    {
        $this->mergeCamelCaseAliases([
            'khmerName' => 'khmer_name',
            'maxScore' => 'max_score',
            'passScore' => 'pass_score',
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'code' => [
                'required',
                'string',
                'max:40',
                Rule::unique('subjects', 'code')->whereNull('deleted_at'),
            ],
            'name' => ['required', 'string', 'max:120'],
            'khmer_name' => ['nullable', 'string', 'max:160'],
            'credits' => ['required', 'numeric', 'min:0', 'max:20'],
            'max_score' => ['required', 'numeric', 'gt:0', 'max:1000'],
            'pass_score' => ['required', 'numeric', 'min:0', 'lte:max_score'],
            'description' => ['nullable', 'string', 'max:2000'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'code.required' => 'សូមបញ្ចូលកូដមុខវិជ្ជា',
            'code.unique' => 'កូដមុខវិជ្ជានេះមានរួចហើយ',
            'name.required' => 'សូមបញ្ចូលឈ្មោះមុខវិជ្ជា',
            'pass_score.lte' => 'ពិន្ទុជាប់មិនអាចធំជាងពិន្ទុពេញបានទេ',
        ];
    }
}
