<?php

namespace App\Http\Resources;

use App\Models\Payment;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin Payment */
class PaymentResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'receiptNumber' => $this->receipt_number,
            'invoiceId' => $this->invoice_id,
            'receivedBy' => $this->received_by,
            'amount' => (float) $this->amount,
            'currency' => $this->currency?->value ?? $this->currency,
            'method' => $this->method?->value ?? $this->method,
            'methodLabelKm' => $this->method?->labelKm(),
            'status' => $this->status?->value ?? $this->status,
            'statusLabelKm' => $this->status?->labelKm(),
            'referenceNo' => $this->reference_no,
            'paidAt' => $this->paid_at?->toIso8601String(),
            'voidReason' => $this->void_reason,
            'voidedAt' => $this->voided_at?->toIso8601String(),
            'note' => $this->note,
            'receiver' => $this->whenLoaded('receiver', fn () => $this->receiver ? [
                'id' => $this->receiver->id,
                'fullName' => $this->receiver->full_name,
            ] : null),
            'invoice' => $this->whenLoaded('invoice', fn () => [
                'id' => $this->invoice->id,
                'invoiceNumber' => $this->invoice->invoice_number,
                'title' => $this->invoice->title,
                'status' => $this->invoice->status?->value ?? $this->invoice->status,
                'paidAmount' => (float) $this->invoice->paid_amount,
                'totalAmount' => (float) $this->invoice->total_amount,
            ]),
            'createdAt' => $this->created_at?->toIso8601String(),
            'updatedAt' => $this->updated_at?->toIso8601String(),
        ];
    }
}
