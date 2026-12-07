<?php

namespace App\Http\Requests;

use App\Enums\UserRole;
use App\Enums\UserStatus;
use App\Models\ParentProfile;
use Illuminate\Validation\Rule;

class UpdateParentRequest extends BaseSmsRequest
{
    protected function prepareForValidation(): void
    {
        $this->mergeCamelCaseAliases([
            'fullName' => 'full_name',
            'firstName' => 'first_name',
            'lastName' => 'last_name',
            'khmerName' => 'khmer_name',
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        $actor = $this->user();
        if ($actor && $actor->role === UserRole::PARENT) {
            return [
                'phone' => ['sometimes', 'required', 'string', 'max:30'],
                'occupation' => ['nullable', 'string', 'max:120'],
                'address' => ['nullable', 'string', 'max:1000'],
            ];
        }

        $routeParam = $this->route('parent');
        $parent = $routeParam instanceof ParentProfile ? $routeParam : ParentProfile::query()->find($routeParam);
        $userId = $parent?->user_id;

        return [
            'username' => ['sometimes', 'required', 'string', 'max:60', Rule::unique('users', 'username')->whereNull('deleted_at')->ignore($userId)],
            'email' => ['sometimes', 'required', 'email', 'max:160', Rule::unique('users', 'email')->whereNull('deleted_at')->ignore($userId)],
            'password' => ['nullable', 'string', 'min:8', 'max:128'],
            'full_name' => ['nullable', 'string', 'max:160'],
            'phone' => ['sometimes', 'required', 'string', 'max:30'],
            'status' => ['sometimes', Rule::in(UserStatus::values())],
            'first_name' => ['sometimes', 'required', 'string', 'max:80'],
            'last_name' => ['sometimes', 'required', 'string', 'max:80'],
            'khmer_name' => ['nullable', 'string', 'max:160'],
            'occupation' => ['nullable', 'string', 'max:120'],
            'address' => ['nullable', 'string', 'max:1000'],
        ];
    }
}
