<?php

namespace App\Services;

use App\Enums\EnrollmentStatus;
use App\Enums\UserRole;
use App\Exceptions\BusinessRuleException;
use App\Models\SchoolClass;
use App\Models\User;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;

class SchoolClassService
{
    /**
     * @param  array{search?: string|null, academic_year_id?: int|string|null, grade_level?: string|null, homeroom_teacher_id?: int|string|null}  $filters
     */
    public function paginate(array $filters, User $actor, int $limit = 15): LengthAwarePaginator
    {
        $search = trim((string) ($filters['search'] ?? ''));
        $yearId = $filters['academic_year_id'] ?? null;
        $gradeLevel = trim((string) ($filters['grade_level'] ?? ''));
        $homeroomTeacherId = $filters['homeroom_teacher_id'] ?? null;

        return $this->scopedQuery($actor)
            ->with(['academicYear', 'homeroomTeacher.user'])
            ->withCount([
                'enrollments as active_enrollments_count' => fn (Builder $q) => $q->where('status', EnrollmentStatus::ACTIVE->value),
            ])
            ->when($yearId, fn (Builder $q) => $q->where('academic_year_id', $yearId))
            ->when($gradeLevel !== '', fn (Builder $q) => $q->where('grade_level', $gradeLevel))
            ->when($homeroomTeacherId, fn (Builder $q) => $q->where('homeroom_teacher_id', $homeroomTeacherId))
            ->when($search !== '', function (Builder $q) use ($search): void {
                $q->where(function (Builder $sub) use ($search): void {
                    $sub->where('code', 'like', "%{$search}%")
                        ->orWhere('name', 'like', "%{$search}%")
                        ->orWhere('room', 'like', "%{$search}%");
                });
            })
            ->orderByDesc('academic_year_id')
            ->orderBy('grade_level')
            ->orderBy('code')
            ->paginate($limit)
            ->withQueryString();
    }

    public function scopedQuery(User $actor): Builder
    {
        $query = SchoolClass::query();

        if ($actor->role === UserRole::ADMIN) {
            return $query;
        }

        if ($actor->role === UserRole::TEACHER) {
            $teacherId = $actor->teacher?->id;
            if (! $teacherId) {
                return $query->whereRaw('1 = 0');
            }

            return $query->where(function (Builder $q) use ($teacherId): void {
                $q->where('homeroom_teacher_id', $teacherId)
                    ->orWhereHas('schedules', fn (Builder $sq) => $sq->where('teacher_id', $teacherId));
            });
        }

        if ($actor->role === UserRole::STUDENT) {
            $studentId = $actor->student?->id;
            if (! $studentId) {
                return $query->whereRaw('1 = 0');
            }

            return $query->whereHas('enrollments', fn (Builder $eq) => $eq->where('student_id', $studentId));
        }

        if ($actor->role === UserRole::PARENT) {
            $studentIds = $actor->parentProfile?->students()->pluck('students.id')->all() ?? [];
            if ($studentIds === []) {
                return $query->whereRaw('1 = 0');
            }

            return $query->whereHas('enrollments', fn (Builder $eq) => $eq->whereIn('student_id', $studentIds));
        }

        return $query->whereRaw('1 = 0');
    }

    public function canView(User $actor, SchoolClass $schoolClass): bool
    {
        return $this->scopedQuery($actor)->whereKey($schoolClass->id)->exists();
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function create(array $data): SchoolClass
    {
        $class = SchoolClass::query()->create([
            'academic_year_id' => $data['academic_year_id'],
            'homeroom_teacher_id' => $data['homeroom_teacher_id'] ?? null,
            'code' => trim((string) $data['code']),
            'name' => trim((string) $data['name']),
            'grade_level' => trim((string) $data['grade_level']),
            'section' => isset($data['section']) && trim((string) $data['section']) !== '' ? trim((string) $data['section']) : null,
            'room' => isset($data['room']) && trim((string) $data['room']) !== '' ? trim((string) $data['room']) : null,
            'capacity' => (int) $data['capacity'],
        ]);

        return $class->load(['academicYear', 'homeroomTeacher.user'])
            ->loadCount([
                'enrollments as active_enrollments_count' => fn (Builder $q) => $q->where('status', EnrollmentStatus::ACTIVE->value),
            ]);
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function update(SchoolClass $schoolClass, array $data): SchoolClass
    {
        if (array_key_exists('capacity', $data)) {
            $activeCount = $schoolClass->enrollments()
                ->where('status', EnrollmentStatus::ACTIVE->value)
                ->count();

            if ((int) $data['capacity'] < $activeCount) {
                throw new BusinessRuleException(
                    400,
                    'BUSINESS_RULE_VIOLATION',
                    "មិនអាចបន្ថយចំនួនកំណត់ថ្នាក់តិចជាងចំនួនសិស្សកំពុងសិក្សា ({$activeCount} នាក់) បានទេ"
                );
            }
        }

        $schoolClass->update([
            'academic_year_id' => $data['academic_year_id'] ?? $schoolClass->academic_year_id,
            'homeroom_teacher_id' => array_key_exists('homeroom_teacher_id', $data)
                ? ($data['homeroom_teacher_id'] ?: null)
                : $schoolClass->homeroom_teacher_id,
            'code' => isset($data['code']) ? trim((string) $data['code']) : $schoolClass->code,
            'name' => isset($data['name']) ? trim((string) $data['name']) : $schoolClass->name,
            'grade_level' => isset($data['grade_level']) ? trim((string) $data['grade_level']) : $schoolClass->grade_level,
            'section' => array_key_exists('section', $data)
                ? (trim((string) ($data['section'] ?? '')) ?: null)
                : $schoolClass->section,
            'room' => array_key_exists('room', $data)
                ? (trim((string) ($data['room'] ?? '')) ?: null)
                : $schoolClass->room,
            'capacity' => isset($data['capacity']) ? (int) $data['capacity'] : $schoolClass->capacity,
        ]);

        return $schoolClass->fresh(['academicYear', 'homeroomTeacher.user'])
            ->loadCount([
                'enrollments as active_enrollments_count' => fn (Builder $q) => $q->where('status', EnrollmentStatus::ACTIVE->value),
            ]);
    }

    public function delete(SchoolClass $schoolClass): void
    {
        $hasActiveEnrollments = $schoolClass->enrollments()
            ->where('status', EnrollmentStatus::ACTIVE->value)
            ->exists();

        if ($hasActiveEnrollments) {
            throw new BusinessRuleException(
                400,
                'BUSINESS_RULE_VIOLATION',
                'មិនអាចលុបថ្នាក់រៀនដែលកំពុងមានសិស្សសិក្សាសកម្មបានទេ'
            );
        }

        if ($schoolClass->enrollments()->exists() || $schoolClass->schedules()->exists()) {
            throw new BusinessRuleException(
                400,
                'BUSINESS_RULE_VIOLATION',
                'មិនអាចលុបថ្នាក់រៀនដែលមានកំណត់ត្រាចុះឈ្មោះ ឬកាលវិភាគបានទេ'
            );
        }

        $schoolClass->delete();
    }
}
