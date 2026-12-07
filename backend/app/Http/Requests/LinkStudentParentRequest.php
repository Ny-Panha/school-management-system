<?php

namespace App\Http\Requests;

use App\Enums\RelationshipType;
use Illuminate\Validation\Rule;

class LinkStudentParentRequest extends BaseSmsRequest
{
    protected function prepareForValidation(): void
    {
        $this->mergeCamelCaseAliases([
            'parentId' => 'parent_id',
            'isPrimary' => 'is_primary',
            'receiveAlerts' => 'receive_alerts',
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'parent_id' => ['required', 'integer', Rule::exists('parents', 'id')->whereNull('deleted_at')],
            'relationship' => ['required', Rule::in(RelationshipType::values())],
            'is_primary' => ['nullable', 'boolean'],
            'receive_alerts' => ['nullable', 'boolean'],
        ];
    }
}
