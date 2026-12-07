<?php

namespace App\Services;

use App\Enums\EnrollmentStatus;
use App\Enums\UserRole;
use App\Exceptions\BusinessRuleException;
use App\Models\Enrollment;
use App\Models\SchoolClass;
use App\Models\Student;
use App\Models\User;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class EnrollmentService
{
    /**
     * @param  array{search?: string|null, academic_year_id?: int|string|null, class_id?: int|string|null, student_id?: int|string|null, status?: string|null}  $filters
     */
    public function paginate(array $filters, User $actor, int $limit = 15): LengthAwarePaginator
    {
        $search = trim((string) ($filters['search'] ?? ''));
        $yearId = $filters['academic_year_id'] ?? null;
        $classId = $filters['class_id'] ?? null;
        $studentId = $filters['student_id'] ?? null;
        $status = $filters['status'] ?? null;

        return $this->scopedQuery($actor)
            ->with(['student.user', 'schoolClass.academicYear', 'academicYear'])
            ->when($yearId, fn (Builder $q) => $q->where('academic_year_id', $yearId))
            ->when($classId, fn (Builder $q) => $q->where('class_id', $classId))
            ->when($studentId, fn (Builder $q) => $q->where('student_id', $studentId))
            ->when($status, fn (Builder $q) => $q->where('status', $status))
            ->when($search !== '', function (Builder $q) use ($search): void {
                $q->where(function (Builder $sub) use ($search): void {
                    $sub->where('roll_number', 'like', "%{$search}%")
                        ->orWhereHas('student', function (Builder $sq) use ($search): void {
                            $sq->where('student_code', 'like', "%{$search}%")
                                ->orWhere('first_name', 'like', "%{$search}%")
                                ->orWhere('last_name', 'like', "%{$search}%")
                                ->orWhere('khmer_name', 'like', "%{$search}%");
                        })
                        ->orWhereHas('schoolClass', fn (Builder $cq) => $cq->where('code', 'like', "%{$search}%")->orWhere('name', 'like', "%{$search}%"));
                });
            })
            ->orderByDesc('id')
            ->paginate($limit)
            ->withQueryString();
    }

    public function scopedQuery(User $actor): Builder
    {
        $query = Enrollment::query();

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

            return $query->where('student_id', $studentId);
        }

        if ($actor->role === UserRole::PARENT) {
            $studentIds = $actor->parentProfile?->students()->pluck('students.id')->all() ?? [];
            if ($studentIds === []) {
                return $query->whereRaw('1 = 0');
            }

            return $query->whereIn('student_id', $studentIds);
        }

        return $query->whereRaw('1 = 0');
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function enrollSingle(array $data): Enrollment
    {
        return DB::transaction(function () use ($data): Enrollment {
            $schoolClass = SchoolClass::query()->lockForUpdate()->findOrFail($data['class_id']);
            $academicYearId = (int) ($data['academic_year_id'] ?? $schoolClass->academic_year_id);

            if ((int) $schoolClass->academic_year_id !== $academicYearId) {
                throw new BusinessRuleException(400, 'BUSINESS_RULE_VIOLATION', 'ថ្នាក់រៀននេះមិនស្ថិតក្នុងឆ្នាំសិក្សាដែលបានជ្រើសរើសទេ');
            }

            $studentId = (int) $data['student_id'];
            $status = (string) ($data['status'] ?? EnrollmentStatus::ACTIVE->value);

            $duplicate = Enrollment::query()
                ->where('student_id', $studentId)
                ->where('class_id', $schoolClass->id)
                ->where('academic_year_id', $academicYearId)
                ->exists();

            if ($duplicate) {
                throw new BusinessRuleException(409, 'CONFLICT', 'សិស្សនេះបានចុះឈ្មោះចូលថ្នាក់ និងឆ្នាំសិក្សានេះរួចហើយ');
            }

            if ($status === EnrollmentStatus::ACTIVE->value) {
                $activeCount = Enrollment::query()
                    ->where('class_id', $schoolClass->id)
                    ->where('status', EnrollmentStatus::ACTIVE->value)
                    ->count();

                if ($activeCount >= $schoolClass->capacity) {
                    throw new BusinessRuleException(
                        400,
                        'BUSINESS_RULE_VIOLATION',
                        "ថ្នាក់រៀន {$schoolClass->code} ពេញចំនួនកំណត់ ({$schoolClass->capacity} នាក់) ហើយ"
                    );
                }
            }

            $enrollment = Enrollment::query()->create([
                'student_id' => $studentId,
                'class_id' => $schoolClass->id,
                'academic_year_id' => $academicYearId,
                'roll_number' => isset($data['roll_number']) && trim((string) $data['roll_number']) !== ''
                    ? trim((string) $data['roll_number'])
                    : null,
                'status' => $status,
                'enrolled_at' => $data['enrolled_at'] ?? now()->toDateString(),
            ]);

            return $enrollment->load(['student.user', 'schoolClass', 'academicYear']);
        });
    }

    /**
     * @param  array{class_id: int|string, academic_year_id?: int|string|null, student_ids: array<int, int|string>, enrolled_at?: string|null}  $data
     * @return Collection<int, Enrollment>
     */
    public function enrollBulk(array $data): Collection
    {
        return DB::transaction(function () use ($data): Collection {
            $schoolClass = SchoolClass::query()->lockForUpdate()->findOrFail($data['class_id']);
            $academicYearId = (int) ($data['academic_year_id'] ?? $schoolClass->academic_year_id);

            if ((int) $schoolClass->academic_year_id !== $academicYearId) {
                throw new BusinessRuleException(400, 'BUSINESS_RULE_VIOLATION', 'ថ្នាក់រៀននេះមិនស្ថិតក្នុងឆ្នាំសិក្សាដែលបានជ្រើសរើសទេ');
            }

            $studentIds = array_values(array_unique(array_map('intval', $data['student_ids'])));
            if ($studentIds === []) {
                throw new BusinessRuleException(400, 'VALIDATION_ERROR', 'សូមជ្រើសរើសសិស្សយ៉ាងតិច ១ នាក់');
            }

            $validCount = Student::query()->whereIn('id', $studentIds)->count();
            if ($validCount !== count($studentIds)) {
                throw new BusinessRuleException(404, 'NOT_FOUND', 'មានសិស្សខ្លះមិនមានក្នុងប្រព័ន្ធ ឬត្រូវបានលុប');
            }

            $existingCount = Enrollment::query()
                ->where('class_id', $schoolClass->id)
                ->where('academic_year_id', $academicYearId)
                ->whereIn('student_id', $studentIds)
                ->count();

            if ($existingCount > 0) {
                throw new BusinessRuleException(409, 'CONFLICT', 'មានសិស្សខ្លះបានចុះឈ្មោះចូលថ្នាក់នេះរួចហើយ');
            }

            $activeCount = Enrollment::query()
                ->where('class_id', $schoolClass->id)
                ->where('status', EnrollmentStatus::ACTIVE->value)
                ->count();

            if (($activeCount + count($studentIds)) > $schoolClass->capacity) {
                $remaining = max(0, $schoolClass->capacity - $activeCount);
                throw new BusinessRuleException(
                    400,
                    'BUSINESS_RULE_VIOLATION',
                    "ថ្នាក់ {$schoolClass->code} នៅសល់កៅអីទំនេរតែ {$remaining} ប៉ុណ្ណោះ (មិនអាចបន្ថែម ".count($studentIds).' នាក់បានទេ)'
                );
            }

            $enrolledAt = $data['enrolled_at'] ?? now()->toDateString();
            $created = collect();

            foreach ($studentIds as $studentId) {
                $enrollment = Enrollment::query()->create([
                    'student_id' => $studentId,
                    'class_id' => $schoolClass->id,
                    'academic_year_id' => $academicYearId,
                    'status' => EnrollmentStatus::ACTIVE,
                    'enrolled_at' => $enrolledAt,
                ]);
                $created->push($enrollment->load(['student.user', 'schoolClass', 'academicYear']));
            }

            return $created;
        });
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function update(Enrollment $enrollment, array $data): Enrollment
    {
        return DB::transaction(function () use ($enrollment, $data): Enrollment {
            $targetClassId = (int) ($data['class_id'] ?? $enrollment->class_id);
            $currentStatus = $enrollment->status instanceof EnrollmentStatus ? $enrollment->status->value : (string) $enrollment->status;
            $targetStatus = (string) ($data['status'] ?? $currentStatus);

            $schoolClass = SchoolClass::query()->lockForUpdate()->findOrFail($targetClassId);

            if ((int) $schoolClass->academic_year_id !== (int) $enrollment->academic_year_id) {
                throw new BusinessRuleException(400, 'BUSINESS_RULE_VIOLATION', 'មិនអាចផ្ទេរទៅថ្នាក់រៀនក្នុងឆ្នាំសិក្សាផ្សេងបានទេ');
            }

            if ($targetClassId !== (int) $enrollment->class_id) {
                $duplicate = Enrollment::query()
                    ->where('id', '!=', $enrollment->id)
                    ->where('student_id', $enrollment->student_id)
                    ->where('class_id', $targetClassId)
                    ->where('academic_year_id', $enrollment->academic_year_id)
                    ->exists();

                if ($duplicate) {
                    throw new BusinessRuleException(409, 'CONFLICT', 'សិស្សនេះមានឈ្មោះក្នុងថ្នាក់គោលដៅរួចហើយ');
                }
            }

            $needsSeat = $targetStatus === EnrollmentStatus::ACTIVE->value
                && ($targetClassId !== (int) $enrollment->class_id || $currentStatus !== EnrollmentStatus::ACTIVE->value);

            if ($needsSeat) {
                $activeCount = Enrollment::query()
                    ->where('class_id', $schoolClass->id)
                    ->where('status', EnrollmentStatus::ACTIVE->value)
                    ->where('id', '!=', $enrollment->id)
                    ->count();

                if ($activeCount >= $schoolClass->capacity) {
                    throw new BusinessRuleException(
                        400,
                        'BUSINESS_RULE_VIOLATION',
                        "ថ្នាក់រៀន {$schoolClass->code} ពេញចំនួនកំណត់ ({$schoolClass->capacity} នាក់) ហើយ"
                    );
                }
            }

            $enrollment->update([
                'class_id' => $targetClassId,
                'roll_number' => array_key_exists('roll_number', $data)
                    ? (trim((string) ($data['roll_number'] ?? '')) ?: null)
                    : $enrollment->roll_number,
                'status' => $targetStatus,
            ]);

            return $enrollment->fresh(['student.user', 'schoolClass', 'academicYear']);
        });
    }

    public function delete(Enrollment $enrollment): void
    {
        if ($enrollment->attendances()->exists() || $enrollment->grades()->exists()) {
            throw new BusinessRuleException(
                400,
                'BUSINESS_RULE_VIOLATION',
                'មិនអាចលុបការចុះឈ្មោះដែលមានកំណត់ត្រាវត្តមាន ឬពិន្ទុបានទេ'
            );
        }

        $enrollment->delete();
    }
}
