<?php

namespace App\Http\Requests;

use App\Enums\GenderType;
use App\Enums\UserStatus;
use App\Models\Student;
use Illuminate\Validation\Rule;

class UpdateStudentRequest extends BaseSmsRequest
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
        $routeParam = $this->route('student');
        $student = $routeParam instanceof Student ? $routeParam : Student::query()->find($routeParam);
        $studentId = $student?->id;
        $userId = $student?->user_id;

        return [
            'username' => ['sometimes', 'required', 'string', 'max:60', Rule::unique('users', 'username')->whereNull('deleted_at')->ignore($userId)],
            'email' => ['sometimes', 'required', 'email', 'max:160', Rule::unique('users', 'email')->whereNull('deleted_at')->ignore($userId)],
            'password' => ['nullable', 'string', 'min:8', 'max:128'],
            'full_name' => ['nullable', 'string', 'max:160'],
            'phone' => ['nullable', 'string', 'max:30'],
            'status' => ['sometimes', Rule::in(UserStatus::values())],
            'student_code' => ['sometimes', 'required', 'string', 'max:40', Rule::unique('students', 'student_code')->whereNull('deleted_at')->ignore($studentId)],
            'first_name' => ['sometimes', 'required', 'string', 'max:80'],
            'last_name' => ['sometimes', 'required', 'string', 'max:80'],
            'khmer_name' => ['nullable', 'string', 'max:160'],
            'gender' => ['sometimes', 'required', Rule::in(GenderType::values())],
            'date_of_birth' => ['sometimes', 'required', 'date', 'before:today'],
            'admission_date' => ['nullable', 'date'],
            'address' => ['nullable', 'string', 'max:1000'],
            'emergency_phone' => ['nullable', 'string', 'max:30'],
        ];
    }
}
