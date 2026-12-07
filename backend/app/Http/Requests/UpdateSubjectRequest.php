<?php

namespace App\Http\Requests;

use App\Models\Subject;
use Illuminate\Validation\Rule;

class UpdateSubjectRequest extends BaseSmsRequest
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
        $routeParam = $this->route('subject');
        $subject = $routeParam instanceof Subject ? $routeParam : Subject::query()->find($routeParam);
        $subjectId = $subject?->id;

        return [
            'code' => [
                'sometimes',
                'required',
                'string',
                'max:40',
                Rule::unique('subjects', 'code')->whereNull('deleted_at')->ignore($subjectId),
            ],
            'name' => ['sometimes', 'required', 'string', 'max:120'],
            'khmer_name' => ['nullable', 'string', 'max:160'],
            'credits' => ['sometimes', 'required', 'numeric', 'min:0', 'max:20'],
            'max_score' => ['sometimes', 'required', 'numeric', 'gt:0', 'max:1000'],
            'pass_score' => ['sometimes', 'required', 'numeric', 'min:0', 'lte:max_score'],
            'description' => ['nullable', 'string', 'max:2000'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'code.unique' => 'កូដមុខវិជ្ជានេះមានរួចហើយ',
            'pass_score.lte' => 'ពិន្ទុជាប់មិនអាចធំជាងពិន្ទុពេញបានទេ',
        ];
    }
}
