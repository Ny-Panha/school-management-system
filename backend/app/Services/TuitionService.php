<?php

namespace App\Services;

use App\Enums\CurrencyCode;
use App\Enums\EnrollmentStatus;
use App\Enums\InvoiceStatus;
use App\Enums\NotificationType;
use App\Enums\PaymentMethod;
use App\Enums\PaymentStatus;
use App\Enums\UserRole;
use App\Exceptions\BusinessRuleException;
use App\Models\Enrollment;
use App\Models\Invoice;
use App\Models\Payment;
use App\Models\Student;
use App\Models\User;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class TuitionService
{
    public function __construct(private readonly NotificationService $notificationService) {}

    /**
     * @param  array{student_id?: int|string|null, academic_year_id?: int|string|null, status?: string|null, search?: string|null}  $filters
     */
    public function paginateInvoices(array $filters, User $actor, int $limit = 20): LengthAwarePaginator
    {
        $studentId = $filters['student_id'] ?? null;
        $yearId = $filters['academic_year_id'] ?? null;
        $status = $filters['status'] ?? null;
        $search = trim((string) ($filters['search'] ?? ''));

        return $this->scopedInvoicesQuery($actor)
            ->with(['student.user', 'academicYear', 'payments'])
            ->when($studentId, fn (Builder $q) => $q->where('student_id', $studentId))
            ->when($yearId, fn (Builder $q) => $q->where('academic_year_id', $yearId))
            ->when($status, fn (Builder $q) => $q->where('status', $status))
            ->when($search !== '', function (Builder $q) use ($search): void {
                $q->where(function (Builder $sub) use ($search): void {
                    $sub->where('invoice_number', 'like', "%{$search}%")
                        ->orWhere('title', 'like', "%{$search}%")
                        ->orWhereHas('student', function (Builder $sq) use ($search): void {
                            $sq->where('student_code', 'like', "%{$search}%")
                                ->orWhere('first_name', 'like', "%{$search}%")
                                ->orWhere('last_name', 'like', "%{$search}%")
                                ->orWhere('khmer_name', 'like', "%{$search}%");
                        });
                });
            })
            ->orderByDesc('id')
            ->paginate($limit)
            ->withQueryString();
    }

    public function scopedInvoicesQuery(User $actor): Builder
    {
        $query = Invoice::query();

        if ($actor->role === UserRole::ADMIN) {
            return $query;
        }

        if ($actor->role === UserRole::STUDENT) {
            $studentId = $actor->student?->id;

            return $studentId ? $query->where('student_id', $studentId) : $query->whereRaw('1 = 0');
        }

        if ($actor->role === UserRole::PARENT) {
            $studentIds = $actor->parentProfile?->students()->pluck('students.id')->all() ?? [];

            return $studentIds !== [] ? $query->whereIn('student_id', $studentIds) : $query->whereRaw('1 = 0');
        }

        return $query->whereRaw('1 = 0');
    }

    public function canViewInvoice(User $actor, Invoice $invoice): bool
    {
        return $this->scopedInvoicesQuery($actor)->whereKey($invoice->id)->exists();
    }

    /**
     * @param  array{student_id?: int|string|null, invoice_id?: int|string|null, method?: string|null, status?: string|null}  $filters
     */
    public function paginatePayments(array $filters, User $actor, int $limit = 20): LengthAwarePaginator
    {
        $invoiceId = $filters['invoice_id'] ?? null;
        $studentId = $filters['student_id'] ?? null;
        $method = $filters['method'] ?? null;
        $status = $filters['status'] ?? null;

        return Payment::query()
            ->with(['invoice.student.user', 'receiver:id,full_name'])
            ->whereHas('invoice', function (Builder $iq) use ($actor, $studentId): void {
                if ($actor->role === UserRole::STUDENT) {
                    $iq->where('student_id', $actor->student?->id ?? 0);
                } elseif ($actor->role === UserRole::PARENT) {
                    $ids = $actor->parentProfile?->students()->pluck('students.id')->all() ?? [];
                    $iq->whereIn('student_id', $ids !== [] ? $ids : [0]);
                } elseif ($actor->role !== UserRole::ADMIN) {
                    $iq->whereRaw('1 = 0');
                }

                if ($studentId) {
                    $iq->where('student_id', $studentId);
                }
            })
            ->when($invoiceId, fn (Builder $q) => $q->where('invoice_id', $invoiceId))
            ->when($method, fn (Builder $q) => $q->where('method', $method))
            ->when($status, fn (Builder $q) => $q->where('status', $status))
            ->orderByDesc('paid_at')
            ->orderByDesc('id')
            ->paginate($limit)
            ->withQueryString();
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function createInvoice(User $actor, array $data): Invoice
    {
        return DB::transaction(function () use ($actor, $data): Invoice {
            $subtotalCents = $this->toCents($data['subtotal']);
            $discountCents = $this->toCents($data['discount'] ?? 0);

            if ($discountCents > $subtotalCents) {
                throw new BusinessRuleException(422, 'VALIDATION_ERROR', 'បញ្ចុះតម្លៃមិនអាចធំជាងចំនួនទឹកប្រាក់ដើមបានទេ');
            }

            $totalCents = $subtotalCents - $discountCents;
            $status = InvoiceStatus::tryFrom((string) ($data['status'] ?? InvoiceStatus::UNPAID->value))
                ?? InvoiceStatus::UNPAID;

            if (! in_array($status, [InvoiceStatus::DRAFT, InvoiceStatus::UNPAID], true)) {
                $status = InvoiceStatus::UNPAID;
            }

            $student = Student::query()->with(['user', 'studentParents.parentProfile.user'])->findOrFail($data['student_id']);

            $invoice = Invoice::query()->create([
                'invoice_number' => $this->generateUniqueCode('INV'),
                'student_id' => $student->id,
                'academic_year_id' => (int) $data['academic_year_id'],
                'enrollment_id' => isset($data['enrollment_id']) && $data['enrollment_id'] !== '' ? (int) $data['enrollment_id'] : null,
                'created_by' => $actor->id,
                'title' => trim((string) $data['title']),
                'description' => isset($data['description']) && trim((string) $data['description']) !== ''
                    ? trim((string) $data['description'])
                    : null,
                'subtotal' => $this->fromCents($subtotalCents),
                'discount' => $this->fromCents($discountCents),
                'total_amount' => $this->fromCents($totalCents),
                'paid_amount' => '0.00',
                'currency' => CurrencyCode::from((string) ($data['currency'] ?? CurrencyCode::USD->value)),
                'status' => $status,
                'issue_date' => $data['issue_date'] ?? now()->toDateString(),
                'due_date' => $data['due_date'],
            ]);

            if ($status === InvoiceStatus::UNPAID) {
                $this->notifyInvoiceIssued($actor, $student, $invoice);
            }

            return $invoice->load(['student.user', 'academicYear', 'payments']);
        });
    }

    /**
     * Bulk-generate invoices for all ACTIVE students in a class.
     *
     * @param  array<string, mixed>  $data
     * @return Collection<int, Invoice>
     */
    public function bulkCreateByClass(User $actor, array $data): Collection
    {
        return DB::transaction(function () use ($actor, $data): Collection {
            $enrollments = Enrollment::query()
                ->with(['student.user', 'student.studentParents.parentProfile.user'])
                ->where('class_id', $data['class_id'])
                ->where('status', EnrollmentStatus::ACTIVE->value)
                ->get();

            if ($enrollments->isEmpty()) {
                throw new BusinessRuleException(400, 'BUSINESS_RULE_VIOLATION', 'ថ្នាក់រៀននេះមិនមានសិស្សសកម្មសម្រាប់ចេញវិក្កយបត្រទេ');
            }

            $created = collect();

            foreach ($enrollments as $enrollment) {
                $invoice = $this->createInvoice($actor, [
                    ...$data,
                    'student_id' => $enrollment->student_id,
                    'academic_year_id' => $data['academic_year_id'] ?? $enrollment->academic_year_id,
                    'enrollment_id' => $enrollment->id,
                ]);
                $created->push($invoice);
            }

            return $created;
        });
    }

    public function cancelInvoice(Invoice $invoice): Invoice
    {
        return DB::transaction(function () use ($invoice): Invoice {
            $locked = Invoice::query()->lockForUpdate()->findOrFail($invoice->id);

            $hasCompleted = $locked->payments()
                ->where('status', PaymentStatus::COMPLETED->value)
                ->exists();

            if ($hasCompleted || $this->toCents($locked->paid_amount) > 0) {
                throw new BusinessRuleException(
                    400,
                    'BUSINESS_RULE_VIOLATION',
                    'មិនអាចបោះបង់វិក្កយបត្រដែលមានការបង់ប្រាក់រួចហើយបានទេ (សូមមោឃៈការបង់ប្រាក់ជាមុនសិន)'
                );
            }

            $locked->update(['status' => InvoiceStatus::CANCELLED]);

            return $locked->fresh(['student.user', 'academicYear', 'payments']);
        });
    }

    /**
     * Record a tuition payment atomically using lockForUpdate() and exact cent math.
     *
     * @param  array<string, mixed>  $data
     */
    public function recordPayment(User $actor, array $data): Payment
    {
        return DB::transaction(function () use ($actor, $data): Payment {
            $invoice = Invoice::query()
                ->with(['student.user', 'student.studentParents.parentProfile.user'])
                ->lockForUpdate()
                ->findOrFail($data['invoice_id']);

            if ($invoice->status === InvoiceStatus::CANCELLED) {
                throw new BusinessRuleException(400, 'BUSINESS_RULE_VIOLATION', 'មិនអាចបង់ប្រាក់លើវិក្កយបត្រដែលបានបោះបង់ទេ');
            }

            if ($invoice->status === InvoiceStatus::PAID) {
                throw new BusinessRuleException(400, 'BUSINESS_RULE_VIOLATION', 'វិក្កយបត្រនេះត្រូវបានបង់ប្រាក់រួចរាល់ហើយ');
            }

            $amountCents = $this->toCents($data['amount']);
            if ($amountCents <= 0) {
                throw new BusinessRuleException(422, 'VALIDATION_ERROR', 'ចំនួនទឹកប្រាក់បង់ត្រូវតែធំជាង ០');
            }

            $totalCents = $this->toCents($invoice->total_amount);
            $paidCents = $this->toCents($invoice->paid_amount);

            if (($paidCents + $amountCents) > $totalCents) {
                $remaining = $this->fromCents(max(0, $totalCents - $paidCents));
                throw new BusinessRuleException(
                    400,
                    'BUSINESS_RULE_VIOLATION',
                    "ទឹកប្រាក់បង់លើសពីចំនួននៅខ្វះ ({$remaining} {$invoice->currency->value})"
                );
            }

            $payment = Payment::query()->create([
                'receipt_number' => $this->generateUniqueCode('RCP'),
                'invoice_id' => $invoice->id,
                'received_by' => $actor->id,
                'amount' => $this->fromCents($amountCents),
                'currency' => $invoice->currency,
                'method' => PaymentMethod::from((string) $data['method']),
                'status' => PaymentStatus::COMPLETED,
                'reference_no' => isset($data['reference_no']) && trim((string) $data['reference_no']) !== ''
                    ? trim((string) $data['reference_no'])
                    : null,
                'paid_at' => $data['paid_at'] ?? now(),
                'note' => isset($data['note']) && trim((string) $data['note']) !== ''
                    ? trim((string) $data['note'])
                    : null,
            ]);

            $this->recalculateInvoiceStatus($invoice);
            $this->notifyPaymentRecorded($actor, $invoice->student, $invoice->fresh(), $payment);

            return $payment->load(['invoice.student.user', 'receiver:id,full_name']);
        });
    }

    /**
     * Void or refund a payment inside DB::transaction with lockForUpdate() and sync invoice.
     *
     * @param  array{status?: string, void_reason: string}  $data
     */
    public function voidPayment(Payment $payment, array $data): Payment
    {
        return DB::transaction(function () use ($payment, $data): Payment {
            $lockedPayment = Payment::query()->lockForUpdate()->findOrFail($payment->id);

            if (in_array($lockedPayment->status, [PaymentStatus::VOIDED, PaymentStatus::REFUNDED], true)) {
                throw new BusinessRuleException(400, 'BUSINESS_RULE_VIOLATION', 'ការបង់ប្រាក់នេះត្រូវបានមោឃៈ ឬសងប្រាក់វិញរួចហើយ');
            }

            $targetStatus = PaymentStatus::tryFrom((string) ($data['status'] ?? PaymentStatus::VOIDED->value))
                ?? PaymentStatus::VOIDED;

            if (! in_array($targetStatus, [PaymentStatus::VOIDED, PaymentStatus::REFUNDED], true)) {
                $targetStatus = PaymentStatus::VOIDED;
            }

            $invoice = Invoice::query()->lockForUpdate()->findOrFail($lockedPayment->invoice_id);

            $lockedPayment->update([
                'status' => $targetStatus,
                'void_reason' => trim((string) $data['void_reason']),
                'voided_at' => now(),
            ]);

            $this->recalculateInvoiceStatus($invoice);

            return $lockedPayment->fresh(['invoice.student.user', 'receiver:id,full_name']);
        });
    }

    private function recalculateInvoiceStatus(Invoice $invoice): void
    {
        $completedAmounts = Payment::query()
            ->where('invoice_id', $invoice->id)
            ->where('status', PaymentStatus::COMPLETED->value)
            ->pluck('amount');

        $paidCents = 0;
        foreach ($completedAmounts as $amt) {
            $paidCents += $this->toCents($amt);
        }

        $totalCents = $this->toCents($invoice->total_amount);
        $isPastDue = $invoice->due_date && $invoice->due_date->lt(now()->startOfDay());

        if ($invoice->status === InvoiceStatus::CANCELLED) {
            $newStatus = InvoiceStatus::CANCELLED;
        } elseif ($paidCents >= $totalCents && $totalCents >= 0) {
            $newStatus = InvoiceStatus::PAID;
        } elseif ($paidCents > 0) {
            $newStatus = InvoiceStatus::PARTIAL;
        } elseif ($isPastDue) {
            $newStatus = InvoiceStatus::OVERDUE;
        } else {
            $newStatus = InvoiceStatus::UNPAID;
        }

        $invoice->update([
            'paid_amount' => $this->fromCents($paidCents),
            'status' => $newStatus,
        ]);
    }

    private function toCents(mixed $amount): int
    {
        return (int) round(((float) $amount) * 100);
    }

    private function fromCents(int $cents): string
    {
        return number_format($cents / 100, 2, '.', '');
    }

    private function generateUniqueCode(string $prefix): string
    {
        return $prefix.'-'.now()->format('Ymd').'-'.strtoupper(Str::random(6));
    }

    private function notifyInvoiceIssued(User $actor, Student $student, Invoice $invoice): void
    {
        $studentName = $student->khmer_name ?: trim("{$student->first_name} {$student->last_name}");
        $recipientIds = $this->notificationService->resolveStudentAndParentUserIds($student);

        $this->notificationService->sendToUsers(
            $recipientIds,
            NotificationType::INVOICE,
            "វិក្កយបត្រថ្មី៖ {$invoice->invoice_number}",
            "វិក្កយបត្រ «{$invoice->title}» សម្រាប់ {$studentName} ចំនួន {$invoice->total_amount} {$invoice->currency->value} (ផុតកំណត់ {$invoice->due_date->toDateString()})",
            $actor->id,
            'INVOICE',
            $invoice->id,
        );
    }

    private function notifyPaymentRecorded(User $actor, Student $student, Invoice $invoice, Payment $payment): void
    {
        $studentName = $student->khmer_name ?: trim("{$student->first_name} {$student->last_name}");
        $recipientIds = $this->notificationService->resolveStudentAndParentUserIds($student);

        $this->notificationService->sendToUsers(
            $recipientIds,
            NotificationType::PAYMENT,
            "បង្កាន់ដៃបង់ប្រាក់៖ {$payment->receipt_number}",
            "ទទួលបានការបង់ប្រាក់ {$payment->amount} {$payment->currency->value} សម្រាប់ {$studentName} (វិក្កយបត្រ {$invoice->invoice_number}) — ស្ថានភាព៖ {$invoice->status->labelKm()}",
            $actor->id,
            'PAYMENT',
            $payment->id,
        );
    }
}
