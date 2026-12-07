<?php

namespace App\Services;

use App\Enums\AttendanceStatus;
use App\Enums\EnrollmentStatus;
use App\Enums\NotificationType;
use App\Enums\UserRole;
use App\Exceptions\BusinessRuleException;
use App\Models\Attendance;
use App\Models\Enrollment;
use App\Models\Schedule;
use App\Models\SchoolClass;
use App\Models\Student;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class AttendanceService
{
    public function __construct(
        private readonly NotificationService $notificationService,
        private readonly PeopleService $peopleService,
    ) {}

    /**
     * @param  array{class_id?: int|string|null, schedule_id?: int|string|null, student_id?: int|string|null, enrollment_id?: int|string|null, date_from?: string|null, date_to?: string|null, status?: string|null}  $filters
     */
    public function paginate(array $filters, User $actor, int $limit = 20): LengthAwarePaginator
    {
        $classId = $filters['class_id'] ?? null;
        $scheduleId = $filters['schedule_id'] ?? null;
        $studentId = $filters['student_id'] ?? null;
        $enrollmentId = $filters['enrollment_id'] ?? null;
        $dateFrom = $filters['date_from'] ?? null;
        $dateTo = $filters['date_to'] ?? null;
        $status = $filters['status'] ?? null;

        return $this->scopedQuery($actor)
            ->with(['enrollment.student.user', 'enrollment.schoolClass', 'schedule.subject', 'marker:id,full_name'])
            ->when($classId, fn (Builder $q) => $q->whereHas('enrollment', fn (Builder $eq) => $eq->where('class_id', $classId)))
            ->when($scheduleId, fn (Builder $q) => $q->where('schedule_id', $scheduleId))
            ->when($studentId, fn (Builder $q) => $q->whereHas('enrollment', fn (Builder $eq) => $eq->where('student_id', $studentId)))
            ->when($enrollmentId, fn (Builder $q) => $q->where('enrollment_id', $enrollmentId))
            ->when($dateFrom, fn (Builder $q) => $q->whereDate('attendance_date', '>=', $dateFrom))
            ->when($dateTo, fn (Builder $q) => $q->whereDate('attendance_date', '<=', $dateTo))
            ->when($status, fn (Builder $q) => $q->where('status', $status))
            ->orderByDesc('attendance_date')
            ->orderByDesc('id')
            ->paginate($limit)
            ->withQueryString();
    }

    public function scopedQuery(User $actor): Builder
    {
        $query = Attendance::query();

        if ($actor->role === UserRole::ADMIN) {
            return $query;
        }

        if ($actor->role === UserRole::TEACHER) {
            $teacherId = $actor->teacher?->id;
            if (! $teacherId) {
                return $query->whereRaw('1 = 0');
            }

            return $query->whereHas('enrollment.schoolClass', function (Builder $cq) use ($teacherId): void {
                $cq->where('homeroom_teacher_id', $teacherId)
                    ->orWhereHas('schedules', fn (Builder $sq) => $sq->where('teacher_id', $teacherId));
            });
        }

        if ($actor->role === UserRole::STUDENT) {
            $studentId = $actor->student?->id;
            if (! $studentId) {
                return $query->whereRaw('1 = 0');
            }

            return $query->whereHas('enrollment', fn (Builder $eq) => $eq->where('student_id', $studentId));
        }

        if ($actor->role === UserRole::PARENT) {
            $studentIds = $actor->parentProfile?->students()->pluck('students.id')->all() ?? [];
            if ($studentIds === []) {
                return $query->whereRaw('1 = 0');
            }

            return $query->whereHas('enrollment', fn (Builder $eq) => $eq->whereIn('student_id', $studentIds));
        }

        return $query->whereRaw('1 = 0');
    }

    /**
     * Loads class roster for roll-call with any existing attendance status for the date/schedule.
     *
     * @return Collection<int, array<string, mixed>>
     */
    public function getRoster(User $actor, int $classId, string $date, ?int $scheduleId = null): Collection
    {
        $schoolClass = SchoolClass::query()->findOrFail($classId);
        $this->assertCanMarkAttendance($actor, $schoolClass, $scheduleId);

        $enrollments = Enrollment::query()
            ->with('student.user')
            ->where('class_id', $classId)
            ->where('status', EnrollmentStatus::ACTIVE->value)
            ->orderByRaw('COALESCE(roll_number, \'\') ASC')
            ->orderBy('id')
            ->get();

        $existingByEnrollment = Attendance::query()
            ->whereIn('enrollment_id', $enrollments->pluck('id'))
            ->whereDate('attendance_date', $date)
            ->when($scheduleId === null, fn (Builder $q) => $q->whereNull('schedule_id'), fn (Builder $q) => $q->where('schedule_id', $scheduleId))
            ->get()
            ->keyBy('enrollment_id');

        return $enrollments->map(function (Enrollment $enrollment) use ($existingByEnrollment): array {
            /** @var Attendance|null $att */
            $att = $existingByEnrollment->get($enrollment->id);

            return [
                'enrollmentId' => $enrollment->id,
                'rollNumber' => $enrollment->roll_number,
                'student' => $enrollment->student,
                'attendanceId' => $att?->id,
                'status' => $att?->status?->value,
                'note' => $att?->note,
            ];
        });
    }

    /**
     * @param  array{class_id: int|string, schedule_id?: int|string|null, attendance_date: string, records: array<int, array{enrollment_id: int|string, status: string, note?: string|null}>}  $data
     * @return Collection<int, Attendance>
     */
    public function batchUpsert(User $actor, array $data): Collection
    {
        $classId = (int) $data['class_id'];
        $scheduleId = isset($data['schedule_id']) && $data['schedule_id'] !== '' ? (int) $data['schedule_id'] : null;
        $attendanceDate = Carbon::parse((string) $data['attendance_date'])->toDateString();

        $schoolClass = SchoolClass::query()->findOrFail($classId);
        $this->assertCanMarkAttendance($actor, $schoolClass, $scheduleId);
        $this->assertWithinTeacherEditWindow($actor, $attendanceDate);

        if ($scheduleId !== null) {
            $schedule = Schedule::query()->findOrFail($scheduleId);
            if ((int) $schedule->class_id !== $classId) {
                throw new BusinessRuleException(400, 'BUSINESS_RULE_VIOLATION', 'កាលវិភាគនេះមិនស្ថិតក្នុងថ្នាក់រៀនដែលបានជ្រើសរើសទេ');
            }
        }

        return DB::transaction(function () use ($actor, $classId, $scheduleId, $attendanceDate, $data): Collection {
            $records = $data['records'];
            $enrollmentIds = array_values(array_unique(array_map(fn ($r) => (int) $r['enrollment_id'], $records)));

            $enrollments = Enrollment::query()
                ->with(['student.user', 'student.studentParents.parentProfile.user'])
                ->where('class_id', $classId)
                ->whereIn('id', $enrollmentIds)
                ->get()
                ->keyBy('id');

            if ($enrollments->count() !== count($enrollmentIds)) {
                throw new BusinessRuleException(400, 'BUSINESS_RULE_VIOLATION', 'មានសិស្សខ្លះមិនមែនជាសមាជិកក្នុងថ្នាក់រៀននេះទេ');
            }

            $saved = collect();

            foreach ($records as $record) {
                $enrollmentId = (int) $record['enrollment_id'];
                $status = AttendanceStatus::from((string) $record['status']);
                $note = isset($record['note']) && trim((string) $record['note']) !== ''
                    ? trim((string) $record['note'])
                    : null;

                $existing = Attendance::query()
                    ->where('enrollment_id', $enrollmentId)
                    ->whereDate('attendance_date', $attendanceDate)
                    ->when(
                        $scheduleId === null,
                        fn (Builder $q) => $q->whereNull('schedule_id'),
                        fn (Builder $q) => $q->where('schedule_id', $scheduleId),
                    )
                    ->first();

                if ($existing) {
                    $existing->update([
                        'marked_by' => $actor->id,
                        'status' => $status,
                        'note' => $note,
                    ]);
                    $attendance = $existing->fresh();
                } else {
                    $attendance = Attendance::query()->create([
                        'enrollment_id' => $enrollmentId,
                        'schedule_id' => $scheduleId,
                        'marked_by' => $actor->id,
                        'attendance_date' => $attendanceDate,
                        'status' => $status,
                        'note' => $note,
                    ]);
                }

                $attendance->load(['enrollment.student.user', 'enrollment.schoolClass', 'schedule.subject', 'marker:id,full_name']);
                $saved->push($attendance);

                if (in_array($status, [AttendanceStatus::ABSENT, AttendanceStatus::LATE], true)) {
                    /** @var Enrollment $enrollment */
                    $enrollment = $enrollments->get($enrollmentId);
                    $this->notifyAttendanceAlert($actor, $enrollment, $attendance, $status, $attendanceDate);
                }
            }

            return $saved;
        });
    }

    /**
     * @param  array{status: string, note?: string|null}  $data
     */
    public function updateSingle(User $actor, Attendance $attendance, array $data): Attendance
    {
        $attendance->loadMissing('enrollment.schoolClass', 'enrollment.student.user', 'enrollment.student.studentParents.parentProfile.user');
        $schoolClass = $attendance->enrollment->schoolClass;

        $this->assertCanMarkAttendance($actor, $schoolClass, $attendance->schedule_id);
        $this->assertWithinTeacherEditWindow($actor, $attendance->attendance_date->toDateString());

        return DB::transaction(function () use ($actor, $attendance, $data): Attendance {
            $status = AttendanceStatus::from((string) $data['status']);

            $attendance->update([
                'marked_by' => $actor->id,
                'status' => $status,
                'note' => array_key_exists('note', $data)
                    ? (trim((string) ($data['note'] ?? '')) ?: null)
                    : $attendance->note,
            ]);

            if (in_array($status, [AttendanceStatus::ABSENT, AttendanceStatus::LATE], true)) {
                $this->notifyAttendanceAlert(
                    $actor,
                    $attendance->enrollment,
                    $attendance,
                    $status,
                    $attendance->attendance_date->toDateString(),
                );
            }

            return $attendance->fresh(['enrollment.student.user', 'enrollment.schoolClass', 'schedule.subject', 'marker:id,full_name']);
        });
    }

    /**
     * @return array<string, mixed>
     */
    public function studentSummary(User $actor, Student $student, ?int $academicYearId = null, ?string $dateFrom = null, ?string $dateTo = null): array
    {
        if (! $this->peopleService->canViewStudent($actor, $student)) {
            throw new BusinessRuleException(403, 'FORBIDDEN', 'អ្នកមិនមានសិទ្ធិមើលរបាយការណ៍វត្តមានសិស្សនេះទេ');
        }

        $query = Attendance::query()
            ->whereHas('enrollment', function (Builder $eq) use ($student, $academicYearId): void {
                $eq->where('student_id', $student->id)
                    ->when($academicYearId, fn (Builder $q) => $q->where('academic_year_id', $academicYearId));
            })
            ->when($dateFrom, fn (Builder $q) => $q->whereDate('attendance_date', '>=', $dateFrom))
            ->when($dateTo, fn (Builder $q) => $q->whereDate('attendance_date', '<=', $dateTo));

        $counts = $query->selectRaw('status, COUNT(*) as total')
            ->groupBy('status')
            ->pluck('total', 'status');

        $present = (int) ($counts[AttendanceStatus::PRESENT->value] ?? 0);
        $absent = (int) ($counts[AttendanceStatus::ABSENT->value] ?? 0);
        $late = (int) ($counts[AttendanceStatus::LATE->value] ?? 0);
        $excused = (int) ($counts[AttendanceStatus::EXCUSED->value] ?? 0);
        $total = $present + $absent + $late + $excused;

        $ratePercent = $total > 0
            ? round((($present + $late) / $total) * 100, 2)
            : 100.0;

        return [
            'studentId' => $student->id,
            'academicYearId' => $academicYearId,
            'total' => $total,
            'present' => $present,
            'absent' => $absent,
            'late' => $late,
            'excused' => $excused,
            'ratePercent' => $ratePercent,
        ];
    }

    private function assertCanMarkAttendance(User $actor, SchoolClass $schoolClass, ?int $scheduleId = null): void
    {
        if ($actor->role === UserRole::ADMIN) {
            return;
        }

        if ($actor->role !== UserRole::TEACHER || ! $actor->teacher) {
            throw new BusinessRuleException(403, 'FORBIDDEN', 'មានតែអ្នកគ្រប់គ្រង ឬគ្រូបង្រៀនប៉ុណ្ណោះដែលអាចស្រង់វត្តមានបាន');
        }

        $teacherId = $actor->teacher->id;
        $isHomeroom = (int) $schoolClass->homeroom_teacher_id === (int) $teacherId;
        $teachesClass = $schoolClass->schedules()
            ->where('teacher_id', $teacherId)
            ->when($scheduleId !== null, fn (Builder $q) => $q->where('id', $scheduleId))
            ->exists();

        if (! $isHomeroom && ! $teachesClass) {
            throw new BusinessRuleException(403, 'FORBIDDEN', 'អ្នកមិនមានសិទ្ធិស្រង់វត្តមានសម្រាប់ថ្នាក់ ឬម៉ោងសិក្សានេះទេ');
        }
    }

    private function assertWithinTeacherEditWindow(User $actor, string $attendanceDate): void
    {
        if ($actor->role === UserRole::ADMIN) {
            return;
        }

        $windowDays = (int) config('sms.attendance_teacher_edit_window_days', 7);
        $daysDiff = Carbon::parse($attendanceDate)->startOfDay()->diffInDays(now()->startOfDay(), false);

        if ($daysDiff > $windowDays) {
            throw new BusinessRuleException(
                400,
                'BUSINESS_RULE_VIOLATION',
                "គ្រូបង្រៀនអាចកែវត្តមានបានតែក្នុងរយៈពេល {$windowDays} ថ្ងៃប៉ុណ្ណោះ"
            );
        }
    }

    private function notifyAttendanceAlert(
        User $actor,
        Enrollment $enrollment,
        Attendance $attendance,
        AttendanceStatus $status,
        string $date,
    ): void {
        if (! $enrollment->student) {
            return;
        }

        $student = $enrollment->student;
        $studentName = $student->khmer_name ?: trim("{$student->first_name} {$student->last_name}");
        $statusLabel = $status->labelKm();

        $recipientIds = $this->notificationService->resolveStudentAndParentUserIds($student);

        $this->notificationService->sendToUsers(
            $recipientIds,
            NotificationType::ATTENDANCE,
            "ជូនដំណឹងវត្តមាន៖ {$studentName} ({$statusLabel})",
            "សិស្ស {$studentName} មានស្ថានភាព «{$statusLabel}» នៅថ្ងៃទី {$date}"
                .($attendance->note ? " — កំណត់ចំណាំ៖ {$attendance->note}" : ''),
            $actor->id,
            'ATTENDANCE',
            $attendance->id,
        );
    }
}
