<?php

namespace App\Http\Requests\Api\V1;

use App\Http\Requests\BaseSmsRequest;

class ChangePasswordRequest extends BaseSmsRequest
{
    protected function prepareForValidation(): void
    {
        $this->mergeCamelCaseAliases([
            'currentPassword' => 'current_password',
            'newPassword' => 'new_password',
            'newPasswordConfirmation' => 'new_password_confirmation',
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'current_password' => ['required', 'string', 'max:128'],
            'new_password' => ['required', 'string', 'min:8', 'max:128', 'confirmed'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'current_password.required' => 'សូមបញ្ចូលពាក្យសម្ងាត់បច្ចុប្បន្ន',
            'new_password.required' => 'សូមបញ្ចូលពាក្យសម្ងាត់ថ្មី',
            'new_password.min' => 'ពាក្យសម្ងាត់ថ្មីត្រូវមានយ៉ាងតិច ៨ តួអក្សរ',
            'new_password.confirmed' => 'ការបញ្ជាក់ពាក្យសម្ងាត់ថ្មីមិនត្រូវគ្នាទេ',
        ];
    }
}
