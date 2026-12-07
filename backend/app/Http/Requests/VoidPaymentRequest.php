<?php

namespace App\Http\Requests;

use App\Enums\PaymentStatus;
use Illuminate\Validation\Rule;

class VoidPaymentRequest extends BaseSmsRequest
{
    protected function prepareForValidation(): void
    {
        $this->mergeCamelCaseAliases([
            'voidReason' => 'void_reason',
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'status' => ['nullable', Rule::in([PaymentStatus::VOIDED->value, PaymentStatus::REFUNDED->value])],
            'void_reason' => ['required', 'string', 'min:2', 'max:1000'],
        ];
    }
}
