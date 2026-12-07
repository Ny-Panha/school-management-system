<?php

namespace App\Http\Requests;

use App\Enums\AssessmentType;
use App\Enums\TermCode;
use Illuminate\Validation\Rule;

class BatchGradeRequest extends BaseSmsRequest
{
    protected function prepareForValidation(): void
    {
        $rawRecords = $this->input('records');

        if (! is_array($rawRecords) && ($this->has('enrollment_id') || $this->has('enrollmentId'))) {
            $rawRecords = [$this->all()];
        }

        if (is_array($rawRecords)) {
            $normalized = [];
            foreach ($rawRecords as $key => $row) {
                if (is_array($row)) {
                    $normalized[$key] = [
                        'enrollment_id' => $row['enrollment_id'] ?? $row['enrollmentId'] ?? null,
                        'subject_id' => $row['subject_id'] ?? $row['subjectId'] ?? $this->input('subject_id') ?? $this->input('subjectId'),
                        'recorded_by' => $row['recorded_by'] ?? $row['recordedBy'] ?? null,
                        'term_code' => $row['term_code'] ?? $row['termCode'] ?? $this->input('term_code') ?? $this->input('termCode'),
                        'assessment_type' => $row['assessment_type'] ?? $row['assessmentType'] ?? $this->input('assessment_type') ?? $this->input('assessmentType'),
                        'assessment_label' => $row['assessment_label'] ?? $row['assessmentLabel'] ?? $this->input('assessment_label') ?? $this->input('assessmentLabel') ?? '',
                        'score' => $row['score'] ?? null,
                        'max_score' => $row['max_score'] ?? $row['maxScore'] ?? $this->input('max_score') ?? $this->input('maxScore'),
                        'weight' => $row['weight'] ?? $this->input('weight'),
                        'is_published' => $row['is_published'] ?? $row['isPublished'] ?? $this->input('is_published') ?? $this->input('isPublished') ?? true,
                        'remark' => $row['remark'] ?? null,
                    ];
                }
            }
            $this->merge(['records' => $normalized]);
        }
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'records' => ['required', 'array', 'min:1'],
            'records.*.enrollment_id' => ['required', 'integer', Rule::exists('enrollments', 'id')->whereNull('deleted_at')],
            'records.*.subject_id' => ['required', 'integer', Rule::exists('subjects', 'id')->whereNull('deleted_at')],
            'records.*.recorded_by' => ['nullable', 'integer', Rule::exists('teachers', 'id')->whereNull('deleted_at')],
            'records.*.term_code' => ['required', Rule::in(TermCode::values())],
            'records.*.assessment_type' => ['required', Rule::in(AssessmentType::values())],
            'records.*.assessment_label' => ['nullable', 'string', 'max:80'],
            'records.*.score' => ['required', 'numeric', 'min:0'],
            'records.*.max_score' => ['nullable', 'numeric', 'gt:0', 'max:1000'],
            'records.*.weight' => ['nullable', 'numeric', 'gt:0', 'lte:100'],
            'records.*.is_published' => ['nullable', 'boolean'],
            'records.*.remark' => ['nullable', 'string', 'max:500'],
        ];
    }
}
