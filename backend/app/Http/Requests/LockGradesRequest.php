<?php

namespace App\Http\Requests;

use App\Enums\TermCode;
use Illuminate\Validation\Rule;

class LockGradesRequest extends BaseSmsRequest
{
    protected function prepareForValidation(): void
    {
        $this->mergeCamelCaseAliases([
            'classId' => 'class_id',
            'subjectId' => 'subject_id',
            'termCode' => 'term_code',
            'isLocked' => 'is_locked',
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'class_id' => ['required', 'integer', Rule::exists('classes', 'id')->whereNull('deleted_at')],
            'subject_id' => ['nullable', 'integer', Rule::exists('subjects', 'id')->whereNull('deleted_at')],
            'term_code' => ['required', Rule::in(TermCode::values())],
            'is_locked' => ['nullable', 'boolean'],
        ];
    }
}
