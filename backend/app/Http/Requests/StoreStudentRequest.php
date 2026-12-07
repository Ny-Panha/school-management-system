<?php

namespace App\Http\Requests;

use App\Enums\GenderType;
use App\Enums\UserStatus;
use Illuminate\Validation\Rule;

class StoreStudentRequest extends BaseSmsRequest
{
    protected function prepareForValidation(): void
    {
        $this->mergeCamelCaseAliases([
            'fullName' => 'full_name',
            'studentCode' => 'student_code',
            'firstName' => 'first_name',
            'lastName' => 'last_name',
            'khmerName' => 'khmer_name',
            'dateOfBirth' => 'date_of_birth',
            'admissionDate' => 'admission_date',
            'emergencyPhone' => 'emergency_phone',
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'username' => ['required', 'string', 'max:60', Rule::unique('users', 'username')->whereNull('deleted_at')],
            'email' => ['required', 'email', 'max:160', Rule::unique('users', 'email')->whereNull('deleted_at')],
            'password' => ['required', 'string', 'min:8', 'max:128'],
            'full_name' => ['nullable', 'string', 'max:160'],
            'phone' => ['nullable', 'string', 'max:30'],
            'status' => ['nullable', Rule::in(UserStatus::values())],
            'student_code' => ['required', 'string', 'max:40', Rule::unique('students', 'student_code')->whereNull('deleted_at')],
            'first_name' => ['required', 'string', 'max:80'],
            'last_name' => ['required', 'string', 'max:80'],
            'khmer_name' => ['nullable', 'string', 'max:160'],
            'gender' => ['required', Rule::in(GenderType::values())],
            'date_of_birth' => ['required', 'date', 'before:today'],
            'admission_date' => ['nullable', 'date'],
            'address' => ['nullable', 'string', 'max:1000'],
            'emergency_phone' => ['nullable', 'string', 'max:30'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'username.unique' => 'ឈ្មោះអ្នកប្រើប្រាស់នេះត្រូវបានប្រើរួចហើយ',
            'email.unique' => 'អ៊ីមែលនេះត្រូវបានប្រើរួចហើយ',
            'student_code.unique' => 'អត្តលេខសិស្សនេះមានរួចហើយ',
            'password.min' => 'ពាក្យសម្ងាត់ត្រូវមានយ៉ាងតិច ៨ តួអក្សរ',
        ];
    }
}
