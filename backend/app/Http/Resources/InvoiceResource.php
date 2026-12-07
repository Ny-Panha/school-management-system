<?php

namespace App\Http\Resources;

use App\Models\Invoice;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin Invoice */
class InvoiceResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $total = (float) $this->total_amount;
        $paid = (float) $this->paid_amount;

        return [
            'id' => $this->id,
            'invoiceNumber' => $this->invoice_number,
            'studentId' => $this->student_id,
            'academicYearId' => $this->academic_year_id,
            'enrollmentId' => $this->enrollment_id,
            'title' => $this->title,
            'description' => $this->description,
            'subtotal' => (float) $this->subtotal,
            'discount' => (float) $this->discount,
            'totalAmount' => $total,
            'paidAmount' => $paid,
            'remainingAmount' => round(max(0, $total - $paid), 2),
            'currency' => $this->currency?->value ?? $this->currency,
            'status' => $this->status?->value ?? $this->status,
            'statusLabelKm' => $this->status?->labelKm(),
            'issueDate' => $this->issue_date?->toDateString(),
            'dueDate' => $this->due_date?->toDateString(),
            'student' => $this->whenLoaded('student', fn () => [
                'id' => $this->student->id,
                'studentCode' => $this->student->student_code,
                'firstName' => $this->student->first_name,
                'lastName' => $this->student->last_name,
                'khmerName' => $this->student->khmer_name,
            ]),
            'academicYear' => $this->whenLoaded('academicYear', fn () => [
                'id' => $this->academicYear->id,
                'name' => $this->academicYear->name,
            ]),
            'payments' => $this->whenLoaded('payments', fn () => PaymentResource::collection($this->payments)->resolve($request)),
            'createdAt' => $this->created_at?->toIso8601String(),
            'updatedAt' => $this->updated_at?->toIso8601String(),
        ];
    }
}
