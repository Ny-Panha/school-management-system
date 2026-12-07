<?php

namespace App\Http\Requests;

class UpdateGradeRequest extends BaseSmsRequest
{
    protected function prepareForValidation(): void
    {
        $this->mergeCamelCaseAliases([
            'maxScore' => 'max_score',
            'isPublished' => 'is_published',
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'score' => ['sometimes', 'required', 'numeric', 'min:0'],
            'max_score' => ['sometimes', 'required', 'numeric', 'gt:0', 'max:1000'],
            'weight' => ['sometimes', 'required', 'numeric', 'gt:0', 'lte:100'],
            'is_published' => ['sometimes', 'boolean'],
            'remark' => ['nullable', 'string', 'max:500'],
        ];
    }
}
