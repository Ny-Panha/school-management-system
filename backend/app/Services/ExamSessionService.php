<?php

namespace App\Services;

use App\Enums\ExamSessionStatus;
use App\Enums\TermCode;
use App\Enums\UserRole;
use App\Exceptions\BusinessRuleException;
use App\Models\ExamSession;
use App\Models\SchoolClass;
use App\Models\User;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;

class ExamSessionService
{
    /**
     * @param  array{academic_year_id?: int|string|null, class_id?: int|string|null, subject_id?: int|string|null, term?: string|null, status?: string|null, student_id?: int|string|null}  $filters
     */
    public function paginate(array $filters, User $actor, int $limit = 20): LengthAwarePaginator
    {
        $yearId = $filters['academic_year_id'] ?? null;
        $classId = $filters['class_id'] ?? null;
        $subjectId = $filters['subject_id'] ?? null;
        $term = $filters['term'] ?? null;
        $status = $filters['status'] ?? null;
        $studentId = $filters['student_id'] ?? null;

        return $this->scopedQuery($actor)
            ->with(['academicYear', 'schoolClass', 'subject', 'creator:id,full_name'])
            ->when($yearId, fn (Builder $q) => $q->where('academic_year_id', $yearId))
            ->when($classId, fn (Builder $q) => $q->where('class_id', $classId))
            ->when($subjectId, fn (Builder $q) => $q->where('subject_id', $subjectId))
            ->when($term, fn (Builder $q) => $q->where('term', $term))
            ->when($status, fn (Builder $q) => $q->where('status', $status))
            ->when($studentId, fn (Builder $q) => $q->whereHas('schoolClass.enrollments', fn (Builder $eq) => $eq->where('student_id', $studentId)))
            ->orderBy('exam_date')
            ->orderBy('start_time')
            ->paginate($limit)
            ->withQueryString();
    }

    public function scopedQuery(User $actor): Builder
    {
        $query = ExamSession::query();

        if ($actor->role === UserRole::ADMIN) {
            return $query;
        }

        if ($actor->role === UserRole::TEACHER) {
            $teacherId = $actor->teacher?->id;
            if (! $teacherId) {
                return $query->whereRaw('1 = 0');
            }

            return $query->whereHas('schoolClass', function (Builder $cq) use ($teacherId): void {
                $cq->where('homeroom_teacher_id', $teacherId)
                    ->orWhereHas('schedules', fn (Builder $sq) => $sq->where('teacher_id', $teacherId));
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
    public function create(User $actor, array $data): ExamSession
    {
        return DB::transaction(function () use ($actor, $data): ExamSession {
            $schoolClass = SchoolClass::query()->lockForUpdate()->findOrFail($data['class_id']);
            $subjectId = (int) $data['subject_id'];
            $this->assertCanManage($actor, $schoolClass, $subjectId);

            $startTime = $this->normalizeTime((string) $data['start_time']);
            $endTime = $this->normalizeTime((string) $data['end_time']);
            if ($endTime <= $startTime) {
                throw new BusinessRuleException(422, 'VALIDATION_ERROR', 'ម៉ោងបញ្ចប់ប្រឡងត្រូវតែក្រោយម៉ោងចាប់ផ្តើម');
            }

            $examDate = (string) $data['exam_date'];
            $room = $this->nullableTrim($data['room'] ?? null);
            $status = ExamSessionStatus::from((string) ($data['status'] ?? ExamSessionStatus::SCHEDULED->value));

            if ($status !== ExamSessionStatus::CANCELLED) {
                $this->assertNoConflicts($schoolClass, $examDate, $startTime, $endTime, $room);
            }

            $examSession = ExamSession::query()->create([
                'academic_year_id' => (int) ($data['academic_year_id'] ?? $schoolClass->academic_year_id),
                'class_id' => $schoolClass->id,
                'subject_id' => $subjectId,
                'term' => TermCode::from((string) $data['term']),
                'title' => trim((string) $data['title']),
                'exam_date' => $examDate,
                'start_time' => $startTime,
                'end_time' => $endTime,
                'room' => $room,
                'max_score' => number_format((float) ($data['max_score'] ?? 100), 2, '.', ''),
                'status' => $status,
                'created_by' => $actor->id,
            ]);

            return $examSession->load(['academicYear', 'schoolClass', 'subject', 'creator:id,full_name']);
        });
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function update(User $actor, ExamSession $examSession, array $data): ExamSession
    {
        return DB::transaction(function () use ($actor, $examSession, $data): ExamSession {
            $examSession->loadMissing('schoolClass');
            $this->assertCanManage($actor, $examSession->schoolClass, (int) $examSession->subject_id);

            $targetClassId = (int) ($data['class_id'] ?? $examSession->class_id);
            $schoolClass = SchoolClass::query()->lockForUpdate()->findOrFail($targetClassId);
            $subjectId = (int) ($data['subject_id'] ?? $examSession->subject_id);
            $this->assertCanManage($actor, $schoolClass, $subjectId);

            $startTime = $this->normalizeTime((string) ($data['start_time'] ?? $examSession->start_time));
            $endTime = $this->normalizeTime((string) ($data['end_time'] ?? $examSession->end_time));
            if ($endTime <= $startTime) {
                throw new BusinessRuleException(422, 'VALIDATION_ERROR', 'ម៉ោងបញ្ចប់ប្រឡងត្រូវតែក្រោយម៉ោងចាប់ផ្តើម');
            }

            $examDate = (string) ($data['exam_date'] ?? $examSession->exam_date->toDateString());
            $room = array_key_exists('room', $data)
                ? $this->nullableTrim($data['room'])
                : $examSession->room;
            $status = isset($data['status'])
                ? ExamSessionStatus::from((string) $data['status'])
                : $examSession->status;

            if ($status !== ExamSessionStatus::CANCELLED) {
                $this->assertNoConflicts(
                    $schoolClass,
                    $examDate,
                    $startTime,
                    $endTime,
                    $room,
                    excludeSessionId: $examSession->id,
                );
            }

            $examSession->update([
                'academic_year_id' => (int) ($data['academic_year_id'] ?? $schoolClass->academic_year_id),
                'class_id' => $schoolClass->id,
                'subject_id' => $subjectId,
                'term' => isset($data['term']) ? TermCode::from((string) $data['term']) : $examSession->term,
                'title' => isset($data['title']) ? trim((string) $data['title']) : $examSession->title,
                'exam_date' => $examDate,
                'start_time' => $startTime,
                'end_time' => $endTime,
                'room' => $room,
                'max_score' => isset($data['max_score'])
                    ? number_format((float) $data['max_score'], 2, '.', '')
                    : $examSession->max_score,
                'status' => $status,
            ]);

            return $examSession->fresh(['academicYear', 'schoolClass', 'subject', 'creator:id,full_name']);
        });
    }

    public function delete(User $actor, ExamSession $examSession): void
    {
        $examSession->loadMissing('schoolClass');
        $this->assertCanManage($actor, $examSession->schoolClass, (int) $examSession->subject_id);
        $examSession->delete();
    }

    private function assertCanManage(User $actor, SchoolClass $schoolClass, int $subjectId): void
    {
        if ($actor->role === UserRole::ADMIN) {
            return;
        }

        if ($actor->role !== UserRole::TEACHER || ! $actor->teacher) {
            throw new BusinessRuleException(403, 'FORBIDDEN', 'មានតែអ្នកគ្រប់គ្រង ឬគ្រូបង្រៀនប៉ុណ្ណោះដែលអាចគ្រប់គ្រងកាលវិភាគប្រឡងបាន');
        }

        $teachesSubject = $schoolClass->schedules()
            ->where('teacher_id', $actor->teacher->id)
            ->where('subject_id', $subjectId)
            ->exists();

        if (! $teachesSubject) {
            throw new BusinessRuleException(403, 'FORBIDDEN', 'អ្នកមិនមានសិទ្ធិគ្រប់គ្រងកាលវិភាគប្រឡងសម្រាប់ថ្នាក់ ឬមុខវិជ្ជានេះទេ');
        }
    }

    private function assertNoConflicts(
        SchoolClass $schoolClass,
        string $examDate,
        string $startTime,
        string $endTime,
        ?string $room,
        ?int $excludeSessionId = null,
    ): void {
        $baseQuery = fn () => ExamSession::query()
            ->when($excludeSessionId, fn (Builder $q) => $q->where('id', '!=', $excludeSessionId))
            ->where('status', '!=', ExamSessionStatus::CANCELLED->value)
            ->whereDate('exam_date', $examDate)
            ->where('start_time', '<', $endTime)
            ->where('end_time', '>', $startTime);

        $classConflict = $baseQuery()->where('class_id', $schoolClass->id)->first();
        if ($classConflict) {
            throw new BusinessRuleException(
                422,
                'EXAM_CONFLICT',
                "ថ្នាក់រៀន {$schoolClass->code} មានកាលវិភាគប្រឡងជាន់គ្នានៅថ្ងៃ {$examDate} ({$startTime}–{$endTime})"
            );
        }

        if ($room !== null) {
            $roomConflict = $baseQuery()->where('room', $room)->first();
            if ($roomConflict) {
                throw new BusinessRuleException(
                    422,
                    'EXAM_CONFLICT',
                    "បន្ទប់ {$room} មានកាលវិភាគប្រឡងជាន់គ្នានៅថ្ងៃ {$examDate} ({$startTime}–{$endTime})"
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
