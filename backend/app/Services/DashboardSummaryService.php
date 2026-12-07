<?php

namespace App\Services;

use App\Enums\AssignmentStatus;
use App\Enums\AttendanceStatus;
use App\Enums\EnrollmentStatus;
use App\Enums\ExamSessionStatus;
use App\Enums\InvoiceStatus;
use App\Enums\PaymentStatus;
use App\Enums\UserRole;
use App\Models\AcademicYear;
use App\Models\Assignment;
use App\Models\Attendance;
use App\Models\Enrollment;
use App\Models\ExamSession;
use App\Models\Invoice;
use App\Models\ParentProfile;
use App\Models\Payment;
use App\Models\Schedule;
use App\Models\SchoolClass;
use App\Models\SmsNotification;
use App\Models\Student;
use App\Models\Subject;
use App\Models\Teacher;
use App\Models\User;

class DashboardSummaryService
{
    /**
     * Live MySQL summary for ADMIN (shared between Web Dashboard and GET /api/v1/admin/dashboard).
     *
     * @return array<string, mixed>
     */
    public function forAdmin(User $user): array
    {
        $tz = (string) config('sms.display_timezone', 'Asia/Phnom_Penh');
        $now = now($tz);
        $today = $now->toDateString();
        $todayDow = (int) $now->dayOfWeekIso;

        $currentYear = AcademicYear::query()->where('is_current', true)->first();

        $todayAttCounts = Attendance::query()
            ->whereDate('attendance_date', $today)
            ->selectRaw('status, COUNT(*) as total')
            ->groupBy('status')
            ->pluck('total', 'status');

        $present = (int) ($todayAttCounts[AttendanceStatus::PRESENT->value] ?? 0);
        $absent = (int) ($todayAttCounts[AttendanceStatus::ABSENT->value] ?? 0);
        $late = (int) ($todayAttCounts[AttendanceStatus::LATE->value] ?? 0);
        $excused = (int) ($todayAttCounts[AttendanceStatus::EXCUSED->value] ?? 0);
        $attTotal = $present + $absent + $late + $excused;
        $attRate = $attTotal > 0 ? round((($present + $late) / $attTotal) * 100, 1) : 0.0;

        $invoiceQuery = Invoice::query()
            ->when($currentYear, fn ($q) => $q->where('academic_year_id', $currentYear->id));

        $invoiceStatusCounts = (clone $invoiceQuery)
            ->selectRaw('status, COUNT(*) as total')
            ->groupBy('status')
            ->pluck('total', 'status');

        $invoiceTotals = (clone $invoiceQuery)
            ->where('currency', 'USD')
            ->where('status', '!=', InvoiceStatus::CANCELLED->value)
            ->selectRaw('COALESCE(SUM(total_amount), 0) as billed, COALESCE(SUM(paid_amount), 0) as paid')
            ->first();

        $totalInvoiced = round((float) ($invoiceTotals?->billed ?? 0), 2);
        $totalCollected = round((float) ($invoiceTotals?->paid ?? 0), 2);
        $outstandingBalance = round(max(0.0, $totalInvoiced - $totalCollected), 2);
        $collectionRate = $totalInvoiced > 0 ? round(($totalCollected / $totalInvoiced) * 100, 1) : 0.0;

        $recentEnrollments = Enrollment::query()
            ->with(['student', 'schoolClass'])
            ->latest('id')
            ->limit(5)
            ->get()
            ->map(fn (Enrollment $e): array => [
                'id' => $e->id,
                'studentName' => $e->student?->khmer_name ?: trim(($e->student?->first_name ?? '').' '.($e->student?->last_name ?? '')),
                'studentCode' => $e->student?->student_code ?? '',
                'classCode' => $e->schoolClass?->code ?? '',
                'className' => $e->schoolClass?->name ?? '',
                'status' => $e->status?->value ?? (string) $e->status,
                'statusLabelKm' => $e->status?->labelKm() ?? (string) $e->status,
                'enrolledDate' => $e->enrolled_at?->toDateString() ?? $e->created_at?->toDateString(),
            ])
            ->values()
            ->all();

        $recentPayments = Payment::query()
            ->with(['invoice.student'])
            ->where('status', PaymentStatus::COMPLETED->value)
            ->latest('paid_at')
            ->latest('id')
            ->limit(5)
            ->get()
            ->map(fn (Payment $p): array => [
                'id' => $p->id,
                'receiptNumber' => $p->receipt_number,
                'invoiceNumber' => $p->invoice?->invoice_number ?? '',
                'studentName' => $p->invoice?->student?->khmer_name
                    ?: trim(($p->invoice?->student?->first_name ?? '').' '.($p->invoice?->student?->last_name ?? '')),
                'amount' => round((float) $p->amount, 2),
                'currency' => $p->currency?->value ?? ($p->invoice?->currency?->value ?? 'USD'),
                'method' => $p->method?->value ?? (string) $p->method,
                'methodLabelKm' => $p->method?->labelKm() ?? (string) $p->method,
                'paidAt' => $p->paid_at?->timezone($tz)->format('Y-m-d H:i') ?? $p->created_at?->timezone($tz)->format('Y-m-d H:i'),
            ])
            ->values()
            ->all();

        $upcomingExams = ExamSession::query()
            ->with(['schoolClass', 'subject'])
            ->when($currentYear, fn ($q) => $q->where('academic_year_id', $currentYear->id))
            ->where('status', ExamSessionStatus::SCHEDULED->value)
            ->whereDate('exam_date', '>=', $today)
            ->orderBy('exam_date')
            ->orderBy('start_time')
            ->limit(5)
            ->get()
            ->map(fn (ExamSession $ex): array => [
                'id' => $ex->id,
                'title' => $ex->title,
                'examDate' => $ex->exam_date?->toDateString(),
                'startTime' => substr((string) $ex->start_time, 0, 5),
                'endTime' => substr((string) $ex->end_time, 0, 5),
                'room' => $ex->room,
                'classCode' => $ex->schoolClass?->code ?? '',
                'className' => $ex->schoolClass?->name ?? '',
                'subjectName' => $ex->subject?->khmer_name ?: ($ex->subject?->name ?? ''),
                'status' => $ex->status?->value ?? (string) $ex->status,
                'statusLabelKm' => $ex->status?->labelKm() ?? (string) $ex->status,
            ])
            ->values()
            ->all();

        $todaySchedules = Schedule::query()
            ->with(['schoolClass', 'subject', 'teacher'])
            ->when(
                $currentYear,
                fn ($q) => $q->whereHas('schoolClass', fn ($cq) => $cq->where('academic_year_id', $currentYear->id)),
            )
            ->where('day_of_week', $todayDow)
            ->orderBy('start_time')
            ->limit(5)
            ->get()
            ->map(fn (Schedule $s): array => [
                'id' => $s->id,
                'startTime' => substr((string) $s->start_time, 0, 5),
                'endTime' => substr((string) $s->end_time, 0, 5),
                'room' => $s->room,
                'classCode' => $s->schoolClass?->code ?? '',
                'className' => $s->schoolClass?->name ?? '',
                'subjectName' => $s->subject?->khmer_name ?: ($s->subject?->name ?? ''),
                'teacherName' => $s->teacher?->khmer_name ?: trim(($s->teacher?->first_name ?? '').' '.($s->teacher?->last_name ?? '')),
            ])
            ->values()
            ->all();

        return [
            'academicYear' => $currentYear ? [
                'id' => $currentYear->id,
                'name' => $currentYear->name,
                'startDate' => $currentYear->start_date?->toDateString(),
                'endDate' => $currentYear->end_date?->toDateString(),
            ] : null,
            'counts' => [
                'students' => Student::query()->count(),
                'teachers' => Teacher::query()->count(),
                'parents' => ParentProfile::query()->count(),
                'classes' => SchoolClass::query()
                    ->when($currentYear, fn ($q) => $q->where('academic_year_id', $currentYear->id))
                    ->count(),
                'subjects' => Subject::query()->count(),
                'enrollments' => Enrollment::query()
                    ->where('status', EnrollmentStatus::ACTIVE->value)
                    ->when($currentYear, fn ($q) => $q->where('academic_year_id', $currentYear->id))
                    ->count(),
                'unreadNotifications' => SmsNotification::query()
                    ->where('recipient_user_id', $user->id)
                    ->where('is_read', false)
                    ->count(),
            ],
            'attendanceToday' => [
                'date' => $today,
                'present' => $present,
                'absent' => $absent,
                'late' => $late,
                'excused' => $excused,
                'total' => $attTotal,
                'ratePercent' => $attRate,
            ],
            'tuition' => [
                'currency' => 'USD',
                'unpaidCount' => (int) ($invoiceStatusCounts[InvoiceStatus::UNPAID->value] ?? 0),
                'partialCount' => (int) ($invoiceStatusCounts[InvoiceStatus::PARTIAL->value] ?? 0),
                'paidCount' => (int) ($invoiceStatusCounts[InvoiceStatus::PAID->value] ?? 0),
                'overdueCount' => (int) ($invoiceStatusCounts[InvoiceStatus::OVERDUE->value] ?? 0),
                'totalInvoiced' => $totalInvoiced,
                'totalCollected' => $totalCollected,
                'outstandingBalance' => $outstandingBalance,
                'collectionRatePercent' => $collectionRate,
            ],
            'recentEnrollments' => $recentEnrollments,
            'recentPayments' => $recentPayments,
            'upcomingExams' => $upcomingExams,
            'todaySchedules' => $todaySchedules,
        ];
    }

    /**
     * Live MySQL summary for TEACHER on Web Dashboard (scoped to assigned classes & schedules).
     *
     * @return array<string, mixed>
     */
    public function forTeacher(User $user): array
    {
        $tz = (string) config('sms.display_timezone', 'Asia/Phnom_Penh');
        $now = now($tz);
        $today = $now->toDateString();
        $todayDow = (int) $now->dayOfWeekIso;

        $currentYear = AcademicYear::query()->where('is_current', true)->first();
        $teacher = $user->teacher;

        $assignedClassIds = collect();
        if ($teacher) {
            $homeroomIds = SchoolClass::query()
                ->when($currentYear, fn ($q) => $q->where('academic_year_id', $currentYear->id))
                ->where('homeroom_teacher_id', $teacher->id)
                ->pluck('id');

            $scheduledIds = Schedule::query()
                ->when(
                    $currentYear,
                    fn ($q) => $q->whereHas('schoolClass', fn ($cq) => $cq->where('academic_year_id', $currentYear->id)),
                )
                ->where('teacher_id', $teacher->id)
                ->pluck('class_id');

            $assignedClassIds = $homeroomIds->merge($scheduledIds)->unique()->values();
        }

        $todaySchedules = $teacher
            ? Schedule::query()
                ->with(['schoolClass', 'subject'])
                ->when(
                    $currentYear,
                    fn ($q) => $q->whereHas('schoolClass', fn ($cq) => $cq->where('academic_year_id', $currentYear->id)),
                )
                ->where('teacher_id', $teacher->id)
                ->where('day_of_week', $todayDow)
                ->orderBy('start_time')
                ->get()
                ->map(fn (Schedule $s): array => [
                    'id' => $s->id,
                    'classId' => $s->class_id,
                    'startTime' => substr((string) $s->start_time, 0, 5),
                    'endTime' => substr((string) $s->end_time, 0, 5),
                    'room' => $s->room,
                    'classCode' => $s->schoolClass?->code ?? '',
                    'className' => $s->schoolClass?->name ?? '',
                    'subjectName' => $s->subject?->khmer_name ?: ($s->subject?->name ?? ''),
                ])
                ->values()
                ->all()
            : [];

        $todayMarkedCount = $assignedClassIds->isNotEmpty()
            ? Attendance::query()
                ->whereDate('attendance_date', $today)
                ->whereHas('enrollment', fn ($q) => $q->whereIn('class_id', $assignedClassIds))
                ->count()
            : 0;

        $upcomingExams = $assignedClassIds->isNotEmpty()
            ? ExamSession::query()
                ->with(['schoolClass', 'subject'])
                ->when($currentYear, fn ($q) => $q->where('academic_year_id', $currentYear->id))
                ->whereIn('class_id', $assignedClassIds)
                ->where('status', ExamSessionStatus::SCHEDULED->value)
                ->whereDate('exam_date', '>=', $today)
                ->orderBy('exam_date')
                ->orderBy('start_time')
                ->limit(5)
                ->get()
                ->map(fn (ExamSession $ex): array => [
                    'id' => $ex->id,
                    'title' => $ex->title,
                    'examDate' => $ex->exam_date?->toDateString(),
                    'startTime' => substr((string) $ex->start_time, 0, 5),
                    'endTime' => substr((string) $ex->end_time, 0, 5),
                    'room' => $ex->room,
                    'classCode' => $ex->schoolClass?->code ?? '',
                    'className' => $ex->schoolClass?->name ?? '',
                    'subjectName' => $ex->subject?->khmer_name ?: ($ex->subject?->name ?? ''),
                    'status' => $ex->status?->value ?? (string) $ex->status,
                    'statusLabelKm' => $ex->status?->labelKm() ?? (string) $ex->status,
                ])
                ->values()
                ->all()
            : [];

        $recentAssignments = $teacher
            ? Assignment::query()
                ->with(['schoolClass', 'subject'])
                ->withCount('submissions')
                ->where('teacher_id', $teacher->id)
                ->latest('id')
                ->limit(5)
                ->get()
                ->map(fn (Assignment $a): array => [
                    'id' => $a->id,
                    'title' => $a->title,
                    'classCode' => $a->schoolClass?->code ?? '',
                    'subjectName' => $a->subject?->khmer_name ?: ($a->subject?->name ?? ''),
                    'dueAt' => $a->due_at?->timezone($tz)->format('Y-m-d H:i'),
                    'status' => $a->status?->value ?? (string) $a->status,
                    'statusLabelKm' => $a->status?->labelKm() ?? (string) $a->status,
                    'submissionsCount' => (int) ($a->submissions_count ?? 0),
                ])
                ->values()
                ->all()
            : [];

        $publishedAssignmentsCount = $teacher
            ? Assignment::query()
                ->where('teacher_id', $teacher->id)
                ->where('status', AssignmentStatus::PUBLISHED->value)
                ->count()
            : 0;

        return [
            'academicYear' => $currentYear ? [
                'id' => $currentYear->id,
                'name' => $currentYear->name,
                'startDate' => $currentYear->start_date?->toDateString(),
                'endDate' => $currentYear->end_date?->toDateString(),
            ] : null,
            'counts' => [
                'assignedClasses' => $assignedClassIds->count(),
                'todayClasses' => count($todaySchedules),
                'todayMarkedAttendance' => $todayMarkedCount,
                'publishedAssignments' => $publishedAssignmentsCount,
                'unreadNotifications' => SmsNotification::query()
                    ->where('recipient_user_id', $user->id)
                    ->where('is_read', false)
                    ->count(),
            ],
            'todaySchedules' => $todaySchedules,
            'upcomingExams' => $upcomingExams,
            'recentAssignments' => $recentAssignments,
        ];
    }

    /**
     * Dispatches summary by role for Web DashboardController.
     *
     * @return array<string, mixed>
     */
    public function forWebUser(User $user): array
    {
        return $user->role === UserRole::ADMIN
            ? $this->forAdmin($user)
            : $this->forTeacher($user);
    }
}
