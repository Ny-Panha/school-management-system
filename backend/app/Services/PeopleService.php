<?php

namespace App\Services;

use App\Enums\EnrollmentStatus;
use App\Enums\UserRole;
use App\Enums\UserStatus;
use App\Exceptions\BusinessRuleException;
use App\Models\ParentProfile;
use App\Models\Student;
use App\Models\StudentParent;
use App\Models\Teacher;
use App\Models\User;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

class PeopleService
{
    // -------------------------------------------------------------------------
    // Students
    // -------------------------------------------------------------------------

    /**
     * @param  array{search?: string|null, class_id?: int|string|null, academic_year_id?: int|string|null, gender?: string|null}  $filters
     */
    public function paginateStudents(array $filters, User $actor, int $limit = 15): LengthAwarePaginator
    {
        $search = trim((string) ($filters['search'] ?? ''));
        $classId = $filters['class_id'] ?? null;
        $yearId = $filters['academic_year_id'] ?? null;
        $gender = $filters['gender'] ?? null;

        return $this->scopedStudentsQuery($actor)
            ->with([
                'user',
                'studentParents.parentProfile.user',
                'enrollments' => fn ($q) => $q->where('status', EnrollmentStatus::ACTIVE->value)->with(['schoolClass', 'academicYear']),
            ])
            ->when($gender, fn (Builder $q) => $q->where('gender', $gender))
            ->when($classId || $yearId, function (Builder $q) use ($classId, $yearId): void {
                $q->whereHas('enrollments', function (Builder $eq) use ($classId, $yearId): void {
                    if ($classId) {
                        $eq->where('class_id', $classId);
                    }
                    if ($yearId) {
                        $eq->where('academic_year_id', $yearId);
                    }
                });
            })
            ->when($search !== '', function (Builder $q) use ($search): void {
                $q->where(function (Builder $sub) use ($search): void {
                    $sub->where('student_code', 'like', "%{$search}%")
                        ->orWhere('first_name', 'like', "%{$search}%")
                        ->orWhere('last_name', 'like', "%{$search}%")
                        ->orWhere('khmer_name', 'like', "%{$search}%")
                        ->orWhereHas('user', fn (Builder $uq) => $uq->where('email', 'like', "%{$search}%")->orWhere('username', 'like', "%{$search}%"));
                });
            })
            ->orderByDesc('id')
            ->paginate($limit)
            ->withQueryString();
    }

    public function scopedStudentsQuery(User $actor): Builder
    {
        $query = Student::query();

        if ($actor->role === UserRole::ADMIN) {
            return $query;
        }

        if ($actor->role === UserRole::TEACHER) {
            $teacherId = $actor->teacher?->id;
            if (! $teacherId) {
                return $query->whereRaw('1 = 0');
            }

            return $query->whereHas('enrollments.schoolClass', function (Builder $cq) use ($teacherId): void {
                $cq->where('homeroom_teacher_id', $teacherId)
                    ->orWhereHas('schedules', fn (Builder $sq) => $sq->where('teacher_id', $teacherId));
            });
        }

        if ($actor->role === UserRole::STUDENT) {
            return $query->where('user_id', $actor->id);
        }

        if ($actor->role === UserRole::PARENT) {
            $parentId = $actor->parentProfile?->id;
            if (! $parentId) {
                return $query->whereRaw('1 = 0');
            }

            return $query->whereHas('studentParents', fn (Builder $pq) => $pq->where('parent_id', $parentId));
        }

        return $query->whereRaw('1 = 0');
    }

    public function canViewStudent(User $actor, Student $student): bool
    {
        return $this->scopedStudentsQuery($actor)->whereKey($student->id)->exists();
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function createStudent(array $data): Student
    {
        return DB::transaction(function () use ($data): Student {
            $fullName = $this->resolveFullName($data);

            $user = User::query()->create([
                'username' => trim((string) $data['username']),
                'email' => strtolower(trim((string) $data['email'])),
                'password_hash' => Hash::make((string) $data['password']),
                'full_name' => $fullName,
                'phone' => $this->nullableTrim($data['phone'] ?? null),
                'role' => UserRole::STUDENT,
                'status' => $data['status'] ?? UserStatus::ACTIVE->value,
            ]);

            $student = Student::query()->create([
                'user_id' => $user->id,
                'student_code' => trim((string) $data['student_code']),
                'first_name' => trim((string) $data['first_name']),
                'last_name' => trim((string) $data['last_name']),
                'khmer_name' => $this->nullableTrim($data['khmer_name'] ?? null),
                'gender' => $data['gender'],
                'date_of_birth' => $data['date_of_birth'],
                'admission_date' => $data['admission_date'] ?? now()->toDateString(),
                'address' => $this->nullableTrim($data['address'] ?? null),
                'emergency_phone' => $this->nullableTrim($data['emergency_phone'] ?? null),
            ]);

            return $student->load(['user', 'studentParents.parentProfile.user']);
        });
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function updateStudent(Student $student, array $data): Student
    {
        return DB::transaction(function () use ($student, $data): Student {
            $user = $student->user;
            $firstName = isset($data['first_name']) ? trim((string) $data['first_name']) : $student->first_name;
            $lastName = isset($data['last_name']) ? trim((string) $data['last_name']) : $student->last_name;

            $userUpdates = [
                'username' => isset($data['username']) ? trim((string) $data['username']) : $user->username,
                'email' => isset($data['email']) ? strtolower(trim((string) $data['email'])) : $user->email,
                'full_name' => isset($data['full_name']) && trim((string) $data['full_name']) !== ''
                    ? trim((string) $data['full_name'])
                    : trim("{$firstName} {$lastName}"),
                'phone' => array_key_exists('phone', $data) ? $this->nullableTrim($data['phone']) : $user->phone,
                'status' => $data['status'] ?? $user->status,
            ];

            if (! empty($data['password'])) {
                $userUpdates['password_hash'] = Hash::make((string) $data['password']);
            }

            $user->update($userUpdates);

            $student->update([
                'student_code' => isset($data['student_code']) ? trim((string) $data['student_code']) : $student->student_code,
                'first_name' => $firstName,
                'last_name' => $lastName,
                'khmer_name' => array_key_exists('khmer_name', $data) ? $this->nullableTrim($data['khmer_name']) : $student->khmer_name,
                'gender' => $data['gender'] ?? $student->gender,
                'date_of_birth' => $data['date_of_birth'] ?? $student->date_of_birth,
                'admission_date' => $data['admission_date'] ?? $student->admission_date,
                'address' => array_key_exists('address', $data) ? $this->nullableTrim($data['address']) : $student->address,
                'emergency_phone' => array_key_exists('emergency_phone', $data) ? $this->nullableTrim($data['emergency_phone']) : $student->emergency_phone,
            ]);

            return $student->fresh(['user', 'studentParents.parentProfile.user']);
        });
    }

    public function deleteStudent(Student $student): void
    {
        if ($student->enrollments()->where('status', EnrollmentStatus::ACTIVE->value)->exists()) {
            throw new BusinessRuleException(400, 'BUSINESS_RULE_VIOLATION', 'មិនអាចលុបសិស្សដែលកំពុងសិក្សាសកម្មបានទេ');
        }

        DB::transaction(function () use ($student): void {
            $user = $student->user;
            $student->delete();
            if ($user) {
                $user->tokens()->delete();
                $user->update(['status' => UserStatus::INACTIVE]);
                $user->delete();
            }
        });
    }

    // -------------------------------------------------------------------------
    // Teachers
    // -------------------------------------------------------------------------

    /**
     * @param  array{search?: string|null, specialization?: string|null}  $filters
     */
    public function paginateTeachers(array $filters, int $limit = 15): LengthAwarePaginator
    {
        $search = trim((string) ($filters['search'] ?? ''));
        $specialization = trim((string) ($filters['specialization'] ?? ''));

        return Teacher::query()
            ->with('user')
            ->withCount('homeroomClasses')
            ->when($specialization !== '', fn (Builder $q) => $q->where('specialization', 'like', "%{$specialization}%"))
            ->when($search !== '', function (Builder $q) use ($search): void {
                $q->where(function (Builder $sub) use ($search): void {
                    $sub->where('teacher_code', 'like', "%{$search}%")
                        ->orWhere('first_name', 'like', "%{$search}%")
                        ->orWhere('last_name', 'like', "%{$search}%")
                        ->orWhere('khmer_name', 'like', "%{$search}%")
                        ->orWhere('specialization', 'like', "%{$search}%")
                        ->orWhereHas('user', fn (Builder $uq) => $uq->where('email', 'like', "%{$search}%")->orWhere('username', 'like', "%{$search}%"));
                });
            })
            ->orderByDesc('id')
            ->paginate($limit)
            ->withQueryString();
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function createTeacher(array $data): Teacher
    {
        return DB::transaction(function () use ($data): Teacher {
            $fullName = $this->resolveFullName($data);

            $user = User::query()->create([
                'username' => trim((string) $data['username']),
                'email' => strtolower(trim((string) $data['email'])),
                'password_hash' => Hash::make((string) $data['password']),
                'full_name' => $fullName,
                'phone' => $this->nullableTrim($data['phone'] ?? null),
                'role' => UserRole::TEACHER,
                'status' => $data['status'] ?? UserStatus::ACTIVE->value,
            ]);

            $teacher = Teacher::query()->create([
                'user_id' => $user->id,
                'teacher_code' => trim((string) $data['teacher_code']),
                'first_name' => trim((string) $data['first_name']),
                'last_name' => trim((string) $data['last_name']),
                'khmer_name' => $this->nullableTrim($data['khmer_name'] ?? null),
                'gender' => $data['gender'],
                'specialization' => $this->nullableTrim($data['specialization'] ?? null),
                'hire_date' => $data['hire_date'] ?? now()->toDateString(),
                'address' => $this->nullableTrim($data['address'] ?? null),
            ]);

            return $teacher->load('user');
        });
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function updateTeacher(Teacher $teacher, array $data): Teacher
    {
        return DB::transaction(function () use ($teacher, $data): Teacher {
            $user = $teacher->user;
            $firstName = isset($data['first_name']) ? trim((string) $data['first_name']) : $teacher->first_name;
            $lastName = isset($data['last_name']) ? trim((string) $data['last_name']) : $teacher->last_name;

            $userUpdates = [
                'username' => isset($data['username']) ? trim((string) $data['username']) : $user->username,
                'email' => isset($data['email']) ? strtolower(trim((string) $data['email'])) : $user->email,
                'full_name' => isset($data['full_name']) && trim((string) $data['full_name']) !== ''
                    ? trim((string) $data['full_name'])
                    : trim("{$firstName} {$lastName}"),
                'phone' => array_key_exists('phone', $data) ? $this->nullableTrim($data['phone']) : $user->phone,
                'status' => $data['status'] ?? $user->status,
            ];

            if (! empty($data['password'])) {
                $userUpdates['password_hash'] = Hash::make((string) $data['password']);
            }

            $user->update($userUpdates);

            $teacher->update([
                'teacher_code' => isset($data['teacher_code']) ? trim((string) $data['teacher_code']) : $teacher->teacher_code,
                'first_name' => $firstName,
                'last_name' => $lastName,
                'khmer_name' => array_key_exists('khmer_name', $data) ? $this->nullableTrim($data['khmer_name']) : $teacher->khmer_name,
                'gender' => $data['gender'] ?? $teacher->gender,
                'specialization' => array_key_exists('specialization', $data) ? $this->nullableTrim($data['specialization']) : $teacher->specialization,
                'hire_date' => $data['hire_date'] ?? $teacher->hire_date,
                'address' => array_key_exists('address', $data) ? $this->nullableTrim($data['address']) : $teacher->address,
            ]);

            return $teacher->fresh('user');
        });
    }

    public function deleteTeacher(Teacher $teacher): void
    {
        if ($teacher->schedules()->exists() || $teacher->recordedGrades()->exists()) {
            throw new BusinessRuleException(400, 'BUSINESS_RULE_VIOLATION', 'មិនអាចលុបគ្រូបង្រៀនដែលមានកាលវិភាគ ឬកំណត់ត្រាពិន្ទុបានទេ');
        }

        DB::transaction(function () use ($teacher): void {
            $user = $teacher->user;
            $teacher->delete();
            if ($user) {
                $user->tokens()->delete();
                $user->update(['status' => UserStatus::INACTIVE]);
                $user->delete();
            }
        });
    }

    // -------------------------------------------------------------------------
    // Parents & Student-Parent Links
    // -------------------------------------------------------------------------

    /**
     * @param  array{search?: string|null}  $filters
     */
    public function paginateParents(array $filters, int $limit = 15): LengthAwarePaginator
    {
        $search = trim((string) ($filters['search'] ?? ''));

        return ParentProfile::query()
            ->with(['user', 'studentParents.student'])
            ->when($search !== '', function (Builder $q) use ($search): void {
                $q->where(function (Builder $sub) use ($search): void {
                    $sub->where('first_name', 'like', "%{$search}%")
                        ->orWhere('last_name', 'like', "%{$search}%")
                        ->orWhere('khmer_name', 'like', "%{$search}%")
                        ->orWhere('phone', 'like', "%{$search}%")
                        ->orWhereHas('user', fn (Builder $uq) => $uq->where('email', 'like', "%{$search}%")->orWhere('username', 'like', "%{$search}%"));
                });
            })
            ->orderByDesc('id')
            ->paginate($limit)
            ->withQueryString();
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function createParent(array $data): ParentProfile
    {
        return DB::transaction(function () use ($data): ParentProfile {
            $fullName = $this->resolveFullName($data);

            $user = User::query()->create([
                'username' => trim((string) $data['username']),
                'email' => strtolower(trim((string) $data['email'])),
                'password_hash' => Hash::make((string) $data['password']),
                'full_name' => $fullName,
                'phone' => trim((string) $data['phone']),
                'role' => UserRole::PARENT,
                'status' => $data['status'] ?? UserStatus::ACTIVE->value,
            ]);

            $parent = ParentProfile::query()->create([
                'user_id' => $user->id,
                'first_name' => trim((string) $data['first_name']),
                'last_name' => trim((string) $data['last_name']),
                'khmer_name' => $this->nullableTrim($data['khmer_name'] ?? null),
                'occupation' => $this->nullableTrim($data['occupation'] ?? null),
                'phone' => trim((string) $data['phone']),
                'address' => $this->nullableTrim($data['address'] ?? null),
            ]);

            return $parent->load(['user', 'studentParents.student']);
        });
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function updateParent(ParentProfile $parent, array $data, bool $contactOnly = false): ParentProfile
    {
        return DB::transaction(function () use ($parent, $data, $contactOnly): ParentProfile {
            $user = $parent->user;

            if ($contactOnly) {
                $user->update([
                    'phone' => isset($data['phone']) ? trim((string) $data['phone']) : $user->phone,
                ]);

                $parent->update([
                    'phone' => isset($data['phone']) ? trim((string) $data['phone']) : $parent->phone,
                    'occupation' => array_key_exists('occupation', $data) ? $this->nullableTrim($data['occupation']) : $parent->occupation,
                    'address' => array_key_exists('address', $data) ? $this->nullableTrim($data['address']) : $parent->address,
                ]);

                return $parent->fresh(['user', 'studentParents.student']);
            }

            $firstName = isset($data['first_name']) ? trim((string) $data['first_name']) : $parent->first_name;
            $lastName = isset($data['last_name']) ? trim((string) $data['last_name']) : $parent->last_name;
            $phone = isset($data['phone']) ? trim((string) $data['phone']) : $parent->phone;

            $userUpdates = [
                'username' => isset($data['username']) ? trim((string) $data['username']) : $user->username,
                'email' => isset($data['email']) ? strtolower(trim((string) $data['email'])) : $user->email,
                'full_name' => isset($data['full_name']) && trim((string) $data['full_name']) !== ''
                    ? trim((string) $data['full_name'])
                    : trim("{$firstName} {$lastName}"),
                'phone' => $phone,
                'status' => $data['status'] ?? $user->status,
            ];

            if (! empty($data['password'])) {
                $userUpdates['password_hash'] = Hash::make((string) $data['password']);
            }

            $user->update($userUpdates);

            $parent->update([
                'first_name' => $firstName,
                'last_name' => $lastName,
                'khmer_name' => array_key_exists('khmer_name', $data) ? $this->nullableTrim($data['khmer_name']) : $parent->khmer_name,
                'occupation' => array_key_exists('occupation', $data) ? $this->nullableTrim($data['occupation']) : $parent->occupation,
                'phone' => $phone,
                'address' => array_key_exists('address', $data) ? $this->nullableTrim($data['address']) : $parent->address,
            ]);

            return $parent->fresh(['user', 'studentParents.student']);
        });
    }

    public function deleteParent(ParentProfile $parent): void
    {
        DB::transaction(function () use ($parent): void {
            $user = $parent->user;
            $parent->studentParents()->delete();
            $parent->delete();
            if ($user) {
                $user->tokens()->delete();
                $user->update(['status' => UserStatus::INACTIVE]);
                $user->delete();
            }
        });
    }

    /**
     * @param  array{parent_id: int|string, relationship: string, is_primary?: bool, receive_alerts?: bool}  $data
     */
    public function linkParent(Student $student, array $data): StudentParent
    {
        return DB::transaction(function () use ($student, $data): StudentParent {
            $parentId = (int) $data['parent_id'];

            $exists = StudentParent::query()
                ->where('student_id', $student->id)
                ->where('parent_id', $parentId)
                ->exists();

            if ($exists) {
                throw new BusinessRuleException(409, 'CONFLICT', 'អាណាព្យាបាលនេះត្រូវបានភ្ជាប់ជាមួយសិស្សរួចហើយ');
            }

            $isPrimary = (bool) ($data['is_primary'] ?? false);
            if ($isPrimary) {
                StudentParent::query()
                    ->where('student_id', $student->id)
                    ->where('is_primary', true)
                    ->update(['is_primary' => false]);
            }

            return StudentParent::query()->create([
                'student_id' => $student->id,
                'parent_id' => $parentId,
                'relationship' => $data['relationship'],
                'is_primary' => $isPrimary,
                'receive_alerts' => (bool) ($data['receive_alerts'] ?? true),
            ])->load('parentProfile.user');
        });
    }

    public function unlinkParent(Student $student, ParentProfile $parent): void
    {
        $deleted = StudentParent::query()
            ->where('student_id', $student->id)
            ->where('parent_id', $parent->id)
            ->delete();

        if ($deleted === 0) {
            throw new BusinessRuleException(404, 'NOT_FOUND', 'រកមិនឃើញទំនាក់ទំនងអាណាព្យាបាល និងសិស្សនេះទេ');
        }
    }

    /**
     * @param  array<string, mixed>  $data
     */
    private function resolveFullName(array $data): string
    {
        if (! empty($data['full_name']) && trim((string) $data['full_name']) !== '') {
            return trim((string) $data['full_name']);
        }

        return trim(((string) ($data['first_name'] ?? '')).' '.((string) ($data['last_name'] ?? '')));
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
