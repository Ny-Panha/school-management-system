<?php

namespace App\Services;

use App\Enums\UserRole;
use App\Exceptions\BusinessRuleException;
use App\Models\Schedule;
use App\Models\SchoolClass;
use App\Models\User;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;

class ScheduleService
{
    /**
     * @param  array{class_id?: int|string|null, teacher_id?: int|string|null, academic_year_id?: int|string|null, day_of_week?: int|string|null, student_id?: int|string|null}  $filters
     */
    public function paginate(array $filters, User $actor, int $limit = 50): LengthAwarePaginator
    {
        $classId = $filters['class_id'] ?? null;
        $teacherId = $filters['teacher_id'] ?? null;
        $yearId = $filters['academic_year_id'] ?? null;
        $dayOfWeek = $filters['day_of_week'] ?? null;
        $studentId = $filters['student_id'] ?? null;

        return $this->scopedQuery($actor)
            ->with(['schoolClass.academicYear', 'subject', 'teacher.user'])
            ->when($classId, fn (Builder $q) => $q->where('class_id', $classId))
            ->when($teacherId, fn (Builder $q) => $q->where('teacher_id', $teacherId))
            ->when($dayOfWeek, fn (Builder $q) => $q->where('day_of_week', (int) $dayOfWeek))
            ->when($yearId, fn (Builder $q) => $q->whereHas('schoolClass', fn (Builder $cq) => $cq->where('academic_year_id', $yearId)))
            ->when($studentId, fn (Builder $q) => $q->whereHas('schoolClass.enrollments', fn (Builder $eq) => $eq->where('student_id', $studentId)))
            ->orderBy('day_of_week')
            ->orderBy('start_time')
            ->paginate($limit)
            ->withQueryString();
    }

    public function scopedQuery(User $actor): Builder
    {
        $query = Schedule::query();

        if ($actor->role === UserRole::ADMIN) {
            return $query;
        }

        if ($actor->role === UserRole::TEACHER) {
            $teacherId = $actor->teacher?->id;
            if (! $teacherId) {
                return $query->whereRaw('1 = 0');
            }

            return $query->where(function (Builder $q) use ($teacherId): void {
                $q->where('teacher_id', $teacherId)
                    ->orWhereHas('schoolClass', fn (Builder $cq) => $cq->where('homeroom_teacher_id', $teacherId));
            });
        }

        if ($actor->role === UserRole::STUDENT) {
            $studentId = $actor->student?->id;
            if (! $studentId) {
                return $query->whereRaw('1 = 0');
            }

            return $query->whereHas('schoolClass.enrollments', fn (Builder $eq) => $eq->where('student_id', $studentId));
        }

        if ($actor->role === UserRole::PARENT) {
            $studentIds = $actor->parentProfile?->students()->pluck('students.id')->all() ?? [];
            if ($studentIds === []) {
                return $query->whereRaw('1 = 0');
            }

            return $query->whereHas('schoolClass.enrollments', fn (Builder $eq) => $eq->whereIn('student_id', $studentIds));
        }

        return $query->whereRaw('1 = 0');
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function create(array $data): Schedule
    {
        return DB::transaction(function () use ($data): Schedule {
            $schoolClass = SchoolClass::query()->lockForUpdate()->findOrFail($data['class_id']);
            $startTime = $this->normalizeTime((string) $data['start_time']);
            $endTime = $this->normalizeTime((string) $data['end_time']);
            $dayOfWeek = (int) $data['day_of_week'];
            $teacherId = (int) $data['teacher_id'];
            $room = $this->nullableTrim($data['room'] ?? null);

            $this->assertNoConflicts(
                $schoolClass,
                $teacherId,
                $dayOfWeek,
                $startTime,
                $endTime,
                $room,
            );

            $schedule = Schedule::query()->create([
                'class_id' => $schoolClass->id,
                'subject_id' => (int) $data['subject_id'],
                'teacher_id' => $teacherId,
                'day_of_week' => $dayOfWeek,
                'start_time' => $startTime,
                'end_time' => $endTime,
                'room' => $room,
            ]);

            return $schedule->load(['schoolClass.academicYear', 'subject', 'teacher.user']);
        });
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function update(Schedule $schedule, array $data): Schedule
    {
        return DB::transaction(function () use ($schedule, $data): Schedule {
            $targetClassId = (int) ($data['class_id'] ?? $schedule->class_id);
            $schoolClass = SchoolClass::query()->lockForUpdate()->findOrFail($targetClassId);

            $teacherId = (int) ($data['teacher_id'] ?? $schedule->teacher_id);
            $dayOfWeek = (int) ($data['day_of_week'] ?? $schedule->day_of_week);
            $startTime = $this->normalizeTime((string) ($data['start_time'] ?? $schedule->start_time));
            $endTime = $this->normalizeTime((string) ($data['end_time'] ?? $schedule->end_time));
            $room = array_key_exists('room', $data)
                ? $this->nullableTrim($data['room'])
                : $schedule->room;

            if ($endTime <= $startTime) {
                throw new BusinessRuleException(422, 'VALIDATION_ERROR', 'ម៉ោងបញ្ចប់ត្រូវតែក្រោយម៉ោងចាប់ផ្តើម');
            }

            $this->assertNoConflicts(
                $schoolClass,
                $teacherId,
                $dayOfWeek,
                $startTime,
                $endTime,
                $room,
                excludeScheduleId: $schedule->id,
            );

            $schedule->update([
                'class_id' => $schoolClass->id,
                'subject_id' => (int) ($data['subject_id'] ?? $schedule->subject_id),
                'teacher_id' => $teacherId,
                'day_of_week' => $dayOfWeek,
                'start_time' => $startTime,
                'end_time' => $endTime,
                'room' => $room,
            ]);

            return $schedule->fresh(['schoolClass.academicYear', 'subject', 'teacher.user']);
        });
    }

    public function delete(Schedule $schedule): void
    {
        $schedule->delete();
    }

    private function assertNoConflicts(
        SchoolClass $schoolClass,
        int $teacherId,
        int $dayOfWeek,
        string $startTime,
        string $endTime,
        ?string $room,
        ?int $excludeScheduleId = null,
    ): void {
        $yearId = (int) $schoolClass->academic_year_id;

        $baseQuery = fn () => Schedule::query()
            ->when($excludeScheduleId, fn (Builder $q) => $q->where('id', '!=', $excludeScheduleId))
            ->where('day_of_week', $dayOfWeek)
            ->where('start_time', '<', $endTime)
            ->where('end_time', '>', $startTime)
            ->whereHas('schoolClass', fn (Builder $cq) => $cq->where('academic_year_id', $yearId));

        $classConflict = $baseQuery()->where('class_id', $schoolClass->id)->first();
        if ($classConflict) {
            throw new BusinessRuleException(
                422,
                'SCHEDULE_CONFLICT',
                "ថ្នាក់រៀន {$schoolClass->code} មានម៉ោងសិក្សាជាន់គ្នានៅចន្លោះ {$startTime}–{$endTime}"
            );
        }

        $teacherConflict = $baseQuery()->where('teacher_id', $teacherId)->first();
        if ($teacherConflict) {
            throw new BusinessRuleException(
                422,
                'SCHEDULE_CONFLICT',
                "គ្រូបង្រៀនមានម៉ោងបង្រៀនជាន់គ្នានៅចន្លោះ {$startTime}–{$endTime}"
            );
        }

        if ($room !== null) {
            $roomConflict = $baseQuery()->where('room', $room)->first();
            if ($roomConflict) {
                throw new BusinessRuleException(
                    422,
                    'SCHEDULE_CONFLICT',
                    "បន្ទប់ {$room} មានកាលវិភាគប្រើប្រាស់ជាន់គ្នានៅចន្លោះ {$startTime}–{$endTime}"
                );
            }
        }
    }

    private function normalizeTime(string $time): string
    {
        $trimmed = trim($time);
        if (preg_match('/^\d{2}:\d{2}$/', $trimmed) === 1) {
            return $trimmed.':00';
        }

        return $trimmed;
    }

    private function nullableTrim(mixed $value): ?string
    {
        if ($value === null) {
            return null;
        }
        $trimmed = trim((string) $value);

        return $trimmed === '' ? null : $trimmed;
    }
}
