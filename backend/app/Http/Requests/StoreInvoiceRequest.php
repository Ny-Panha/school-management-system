<?php

namespace App\Http\Requests;

use App\Enums\CurrencyCode;
use App\Enums\InvoiceStatus;
use Illuminate\Validation\Rule;

class StoreInvoiceRequest extends BaseSmsRequest
{
    protected function prepareForValidation(): void
    {
        $this->mergeCamelCaseAliases([
            'studentId' => 'student_id',
            'academicYearId' => 'academic_year_id',
            'enrollmentId' => 'enrollment_id',
            'issueDate' => 'issue_date',
            'dueDate' => 'due_date',
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'student_id' => ['required', 'integer', Rule::exists('students', 'id')->whereNull('deleted_at')],
            'academic_year_id' => ['required', 'integer', Rule::exists('academic_years', 'id')->whereNull('deleted_at')],
            'enrollment_id' => ['nullable', 'integer', Rule::exists('enrollments', 'id')->whereNull('deleted_at')],
            'title' => ['required', 'string', 'max:160'],
            'description' => ['nullable', 'string', 'max:2000'],
            'subtotal' => ['required', 'numeric', 'min:0'],
            'discount' => ['nullable', 'numeric', 'min:0', 'lte:subtotal'],
            'currency' => ['required', Rule::in(CurrencyCode::values())],
            'status' => ['nullable', Rule::in([InvoiceStatus::DRAFT->value, InvoiceStatus::UNPAID->value])],
            'issue_date' => ['required', 'date'],
            'due_date' => ['required', 'date', 'after_or_equal:issue_date'],
        ];
    }
}
