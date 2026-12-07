<?php

namespace App\Http\Requests;

use App\Enums\EnrollmentStatus;
use Illuminate\Validation\Rule;

class UpdateEnrollmentRequest extends BaseSmsRequest
{
    protected function prepareForValidation(): void
    {
        $this->mergeCamelCaseAliases([
            'classId' => 'class_id',
            'rollNumber' => 'roll_number',
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'class_id' => ['sometimes', 'required', 'integer', Rule::exists('classes', 'id')->whereNull('deleted_at')],
            'roll_number' => ['nullable', 'string', 'max:20'],
            'status' => ['sometimes', 'required', Rule::in(EnrollmentStatus::values())],
        ];
    }
}
