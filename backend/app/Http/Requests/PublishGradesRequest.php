<?php

namespace App\Http\Requests;

use App\Enums\AssessmentType;
use App\Enums\TermCode;
use Illuminate\Validation\Rule;

class PublishGradesRequest extends BaseSmsRequest
{
    protected function prepareForValidation(): void
    {
        $this->mergeCamelCaseAliases([
            'classId' => 'class_id',
            'subjectId' => 'subject_id',
            'termCode' => 'term_code',
            'assessmentType' => 'assessment_type',
            'isPublished' => 'is_published',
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
            'term_code' => ['required', Rule::in(TermCode::values())],
            'assessment_type' => ['nullable', Rule::in(AssessmentType::values())],
            'is_published' => ['nullable', 'boolean'],
        ];
    }
}
