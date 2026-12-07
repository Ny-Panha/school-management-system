<?php

namespace App\Http\Requests\Api\V1;

use Illuminate\Foundation\Http\FormRequest;

class LoginRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'identifier' => ['required', 'string', 'max:160'],
            'password' => ['required', 'string', 'max:128'],
            'deviceName' => ['nullable', 'string', 'max:80'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'identifier.required' => 'សូមបញ្ចូលអ៊ីមែល ឬឈ្មោះអ្នកប្រើប្រាស់',
            'identifier.max' => 'អ៊ីមែល ឬឈ្មោះអ្នកប្រើប្រាស់វែងពេក',
            'password.required' => 'សូមបញ្ចូលពាក្យសម្ងាត់',
            'password.max' => 'ពាក្យសម្ងាត់វែងពេក',
        ];
    }
}
