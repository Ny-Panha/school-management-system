<?php

namespace App\Http\Requests;

use App\Enums\GenderType;
use App\Enums\UserStatus;
use App\Models\Teacher;
use Illuminate\Validation\Rule;

class UpdateTeacherRequest extends BaseSmsRequest
{
    protected function prepareForValidation(): void
    {
        $this->mergeCamelCaseAliases([
            'fullName' => 'full_name',
            'teacherCode' => 'teacher_code',
            'firstName' => 'first_name',
            'lastName' => 'last_name',
            'khmerName' => 'khmer_name',
            'hireDate' => 'hire_date',
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        $routeParam = $this->route('teacher');
        $teacher = $routeParam instanceof Teacher ? $routeParam : Teacher::query()->find($routeParam);
        $teacherId = $teacher?->id;
        $userId = $teacher?->user_id;

        return [
            'username' => ['sometimes', 'required', 'string', 'max:60', Rule::unique('users', 'username')->whereNull('deleted_at')->ignore($userId)],
            'email' => ['sometimes', 'required', 'email', 'max:160', Rule::unique('users', 'email')->whereNull('deleted_at')->ignore($userId)],
            'password' => ['nullable', 'string', 'min:8', 'max:128'],
            'full_name' => ['nullable', 'string', 'max:160'],
            'phone' => ['nullable', 'string', 'max:30'],
            'status' => ['sometimes', Rule::in(UserStatus::values())],
            'teacher_code' => ['sometimes', 'required', 'string', 'max:40', Rule::unique('teachers', 'teacher_code')->whereNull('deleted_at')->ignore($teacherId)],
            'first_name' => ['sometimes', 'required', 'string', 'max:80'],
            'last_name' => ['sometimes', 'required', 'string', 'max:80'],
            'khmer_name' => ['nullable', 'string', 'max:160'],
            'gender' => ['sometimes', 'required', Rule::in(GenderType::values())],
            'specialization' => ['nullable', 'string', 'max:120'],
            'hire_date' => ['nullable', 'date'],
            'address' => ['nullable', 'string', 'max:1000'],
        ];
    }
}
