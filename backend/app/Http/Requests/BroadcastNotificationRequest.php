<?php

namespace App\Http\Requests;

use App\Enums\NotificationType;
use Illuminate\Validation\Rule;

class BroadcastNotificationRequest extends BaseSmsRequest
{
    protected function prepareForValidation(): void
    {
        $this->mergeCamelCaseAliases([
            'targetType' => 'target_type',
            'targetIds' => 'target_ids',
            'includeParents' => 'include_parents',
        ]);

        if (is_string($this->input('target_ids'))) {
            $parts = array_values(array_filter(array_map('trim', explode(',', (string) $this->input('target_ids')))));
            $this->merge(['target_ids' => $parts]);
        }
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'target_type' => ['required', Rule::in(['USER', 'CLASS', 'ROLE'])],
            'target_ids' => ['required', 'array', 'min:1'],
            'include_parents' => ['nullable', 'boolean'],
            'type' => ['nullable', Rule::in(NotificationType::values())],
            'title' => ['required', 'string', 'max:180'],
            'body' => ['required', 'string', 'max:5000'],
        ];
    }
}
