<?php

namespace App\Services;

use App\Enums\AssignmentStatus;
use App\Enums\EnrollmentStatus;
use App\Enums\NotificationType;
use App\Enums\SubmissionStatus;
use App\Enums\UserRole;
use App\Exceptions\BusinessRuleException;
use App\Models\Assignment;
use App\Models\Enrollment;
use App\Models\SchoolClass;
use App\Models\Submission;
use App\Models\Teacher;
use App\Models\User;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class AssignmentService
{
    public function __construct(private readonly NotificationService $notificationService) {}

    /**
     * @param  array{academic_year_id?: int|string|null, class_id?: int|string|null, subject_id?: int|string|null, status?: string|null, student_id?: int|string|null}  $filters
     */
    public function paginate(array $filters, User $actor, int $limit = 20): LengthAwarePaginator
    {
        $yearId = $filters['academic_year_id'] ?? null;
        $classId = $filters['class_id'] ?? null;
        $subjectId = $filters['subject_id'] ?? null;
        $status = $filters['status'] ?? null;
        $studentId = $filters['student_id'] ?? null;

        $relations = ['academicYear', 'schoolClass', 'subject', 'teacher.user'];

        if ($actor->role === UserRole::STUDENT && $actor->student) {
            $sid = $actor->student->id;
            $relations['submissions'] = fn ($q) => $q->where('student_id', $sid);
        } elseif ($actor->role === UserRole::PARENT && $actor->parentProfile) {
            $childIds = $actor->parentProfile->students()->pluck('students.id')->all();
            if ($studentId && in_array((int) $studentId, $childIds, true)) {
                $childIds = [(int) $studentId];
            }
            $relations['submissions'] = fn ($q) => $q->whereIn('student_id', $childIds !== [] ? $childIds : [0]);
        }

        return $this->scopedQuery($actor)
            ->with($relations)
            ->withCount('submissions')
            ->when($yearId, fn (Builder $q) => $q->where('academic_year_id', $yearId))
            ->when($classId, fn (Builder $q) => $q->where('class_id', $classId))
            ->when($subjectId, fn (Builder $q) => $q->where('subject_id', $subjectId))
            ->when($status, fn (Builder $q) => $q->where('status', $status))
            ->when($studentId, fn (Builder $q) => $q->whereHas('schoolClass.enrollments', fn (Builder $eq) => $eq->where('student_id', $studentId)))
            ->orderByDesc('due_at')
            ->orderByDesc('id')
            ->paginate($limit)
            ->withQueryString();
    }

    public function scopedQuery(User $actor): Builder
    {
        $query = Assignment::query();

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
                    ->orWhereHas('schoolClass', function (Builder $cq) use ($teacherId): void {
                        $cq->where('homeroom_teacher_id', $teacherId)
                            ->orWhereHas('schedules', fn (Builder $sq) => $sq->where('teacher_id', $teacherId));
                    });
            });
        }

        if ($actor->role === UserRole::STUDENT) {
            $studentId = $actor->student?->id;
            if (! $studentId) {
                return $query->whereRaw('1 = 0');
            }

            return $query->whereIn('status', [AssignmentStatus::PUBLISHED->value, AssignmentStatus::CLOSED->value])
                ->whereHas('schoolClass.enrollments', fn (Builder $eq) => $eq->where('student_id', $studentId));
        }

        if ($actor->role === UserRole::PARENT) {
            $studentIds = $actor->parentProfile?->students()->pluck('students.id')->all() ?? [];
            if ($studentIds === []) {
                return $query->whereRaw('1 = 0');
            }

            return $query->whereIn('status', [AssignmentStatus::PUBLISHED->value, AssignmentStatus::CLOSED->value])
                ->whereHas('schoolClass.enrollments', fn (Builder $eq) => $eq->whereIn('student_id', $studentIds));
        }

        return $query->whereRaw('1 = 0');
    }

    public function canViewAssignment(User $actor, Assignment $assignment): bool
    {
        return $this->scopedQuery($actor)->whereKey($assignment->id)->exists();
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function create(User $actor, array $data): Assignment
    {
        return DB::transaction(function () use ($actor, $data): Assignment {
            $schoolClass = SchoolClass::query()->findOrFail($data['class_id']);
            $subjectId = (int) $data['subject_id'];
            $this->assertCanManage($actor, $schoolClass, $subjectId);

            $teacherId = $this->resolveTeacherId(
                $actor,
                $schoolClass,
                $subjectId,
                isset($data['teacher_id']) ? (int) $data['teacher_id'] : null,
            );

            $status = AssignmentStatus::from((string) ($data['status'] ?? AssignmentStatus::DRAFT->value));

            $assignment = Assignment::query()->create([
                'academic_year_id' => (int) ($data['academic_year_id'] ?? $schoolClass->academic_year_id),
                'class_id' => $schoolClass->id,
                'subject_id' => $subjectId,
                'teacher_id' => $teacherId,
                'title' => trim((string) $data['title']),
                'description' => isset($data['description']) && trim((string) $data['description']) !== ''
                    ? trim((string) $data['description'])
                    : null,
                'due_at' => $data['due_at'],
                'max_score' => number_format((float) ($data['max_score'] ?? 100), 2, '.', ''),
                'status' => $status,
            ]);

            $assignment->load(['academicYear', 'schoolClass', 'subject', 'teacher.user']);

            if ($status === AssignmentStatus::PUBLISHED) {
                $this->notifyPublished($actor, $assignment);
            }

            return $assignment;
        });
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function update(User $actor, Assignment $assignment, array $data): Assignment
    {
        return DB::transaction(function () use ($actor, $assignment, $data): Assignment {
            $assignment->loadMissing('schoolClass');
            $this->assertCanManage($actor, $assignment->schoolClass, (int) $assignment->subject_id);

            $targetClassId = (int) ($data['class_id'] ?? $assignment->class_id);
            $schoolClass = SchoolClass::query()->findOrFail($targetClassId);
            $subjectId = (int) ($data['subject_id'] ?? $assignment->subject_id);
            $this->assertCanManage($actor, $schoolClass, $subjectId);

            $wasPublished = $assignment->status === AssignmentStatus::PUBLISHED;
            $newStatus = isset($data['status'])
                ? AssignmentStatus::from((string) $data['status'])
                : $assignment->status;

            $assignment->update([
                'academic_year_id' => (int) ($data['academic_year_id'] ?? $schoolClass->academic_year_id),
                'class_id' => $schoolClass->id,
                'subject_id' => $subjectId,
                'title' => isset($data['title']) ? trim((string) $data['title']) : $assignment->title,
                'description' => array_key_exists('description', $data)
                    ? (trim((string) ($data['description'] ?? '')) ?: null)
                    : $assignment->description,
                'due_at' => $data['due_at'] ?? $assignment->due_at,
                'max_score' => isset($data['max_score'])
                    ? number_format((float) $data['max_score'], 2, '.', '')
                    : $assignment->max_score,
                'status' => $newStatus,
            ]);

            $fresh = $assignment->fresh(['academicYear', 'schoolClass', 'subject', 'teacher.user']);

            if (! $wasPublished && $newStatus === AssignmentStatus::PUBLISHED) {
                $this->notifyPublished($actor, $fresh);
            }

            return $fresh;
        });
    }

    public function publish(User $actor, Assignment $assignment): Assignment
    {
        return DB::transaction(function () use ($actor, $assignment): Assignment {
            $assignment->loadMissing('schoolClass');
            $this->assertCanManage($actor, $assignment->schoolClass, (int) $assignment->subject_id);

            $alreadyPublished = $assignment->status === AssignmentStatus::PUBLISHED;
            $assignment->update(['status' => AssignmentStatus::PUBLISHED]);

            $fresh = $assignment->fresh(['academicYear', 'schoolClass', 'subject', 'teacher.user']);

            if (! $alreadyPublished) {
                $this->notifyPublished($actor, $fresh);
            }

            return $fresh;
        });
    }

    public function close(User $actor, Assignment $assignment): Assignment
    {
        $assignment->loadMissing('schoolClass');
        $this->assertCanManage($actor, $assignment->schoolClass, (int) $assignment->subject_id);
        $assignment->update(['status' => AssignmentStatus::CLOSED]);

        return $assignment->fresh(['academicYear', 'schoolClass', 'subject', 'teacher.user']);
    }

    public function delete(User $actor, Assignment $assignment): void
    {
        $assignment->loadMissing('schoolClass');
        $this->assertCanManage($actor, $assignment->schoolClass, (int) $assignment->subject_id);
        $assignment->delete();
    }

    /**
     * @return Collection<int, Submission>
     */
    public function listSubmissions(User $actor, Assignment $assignment): Collection
    {
        $assignment->loadMissing('schoolClass');
        $this->assertCanManage($actor, $assignment->schoolClass, (int) $assignment->subject_id);

        return Submission::query()
            ->with(['student.user', 'grader:id,full_name', 'assignment'])
            ->where('assignment_id', $assignment->id)
            ->orderByDesc('submitted_at')
            ->orderByDesc('id')
            ->get();
    }

    /**
     * @param  array{note_text?: string|null, attachment_url?: string|null}  $data
     */
    public function submit(User $actor, Assignment $assignment, array $data): Submission
    {
        if ($actor->role !== UserRole::STUDENT || ! $actor->student) {
            throw new BusinessRuleException(403, 'FORBIDDEN', 'មានតែគណនីសិស្សប៉ុណ្ណោះដែលអាចប្រគល់កិច្ចការផ្ទះបាន');
        }

        $student = $actor->student;
        $enrolled = Enrollment::query()
            ->where('student_id', $student->id)
            ->where('class_id', $assignment->class_id)
            ->where('status', EnrollmentStatus::ACTIVE->value)
            ->exists();

        if (! $enrolled) {
            throw new BusinessRuleException(403, 'FORBIDDEN', 'អ្នកមិនមែនជាសិស្សក្នុងថ្នាក់រៀននៃកិច្ចការផ្ទះនេះទេ');
        }

        return DB::transaction(function () use ($assignment, $student, $data): Submission {
            $lockedAssignment = Assignment::query()->lockForUpdate()->findOrFail($assignment->id);

            if ($lockedAssignment->status !== AssignmentStatus::PUBLISHED) {
                throw new BusinessRuleException(400, 'BUSINESS_RULE_VIOLATION', 'មិនអាចប្រគល់កិច្ចការដែលមិនទាន់ផ្សព្វផ្សាយ ឬត្រូវបានបិទទេ');
            }

            $existing = Submission::query()
                ->where('assignment_id', $lockedAssignment->id)
                ->where('student_id', $student->id)
                ->lockForUpdate()
                ->first();

            if ($existing && $existing->status === SubmissionStatus::GRADED) {
                throw new BusinessRuleException(400, 'BUSINESS_RULE_VIOLATION', 'កិច្ចការនេះត្រូវបានដាក់ពិន្ទុរួចហើយ មិនអាចកែប្រែការប្រគល់បានទេ');
            }

            $now = now();
            $status = $now->gt($lockedAssignment->due_at)
                ? SubmissionStatus::LATE
                : SubmissionStatus::SUBMITTED;

            $noteText = isset($data['note_text']) && trim((string) $data['note_text']) !== ''
                ? trim((string) $data['note_text'])
                : null;
            $attachmentUrl = isset($data['attachment_url']) && trim((string) $data['attachment_url']) !== ''
                ? trim((string) $data['attachment_url'])
                : null;

            if ($noteText === null && $attachmentUrl === null) {
                throw new BusinessRuleException(422, 'VALIDATION_ERROR', 'សូមបញ្ចូលចម្លើយ ឬតំណភ្ជាប់ឯកសារមុនពេលប្រគល់');
            }

            if ($existing) {
                $existing->update([
                    'note_text' => $noteText,
                    'attachment_url' => $attachmentUrl,
                    'submitted_at' => $now,
                    'status' => $status,
                ]);
                $submission = $existing->fresh();
            } else {
                $submission = Submission::query()->create([
                    'assignment_id' => $lockedAssignment->id,
                    'student_id' => $student->id,
                    'note_text' => $noteText,
                    'attachment_url' => $attachmentUrl,
                    'submitted_at' => $now,
                    'status' => $status,
                ]);
            }

            return $submission->load(['student.user', 'grader:id,full_name', 'assignment']);
        });
    }

    /**
     * @param  array{score: float|int|string, feedback?: string|null}  $data
     */
    public function gradeSubmission(User $actor, Submission $submission, array $data): Submission
    {
        $submission->loadMissing([
            'assignment.schoolClass',
            'assignment.subject',
            'student.user',
            'student.studentParents.parentProfile.user',
        ]);

        $assignment = $submission->assignment;
        $this->assertCanManage($actor, $assignment->schoolClass, (int) $assignment->subject_id);

        $score = round((float) $data['score'], 2);
        $maxScore = (float) $assignment->max_score;
        if ($score < 0 || $score > $maxScore) {
            throw new BusinessRuleException(422, 'VALIDATION_ERROR', "ពិន្ទុត្រូវស្ថិតនៅចន្លោះ 0 ដល់ {$maxScore}");
        }

        return DB::transaction(function () use ($actor, $submission, $assignment, $score, $data): Submission {
            $submission->update([
                'score' => number_format($score, 2, '.', ''),
                'feedback' => isset($data['feedback']) && trim((string) $data['feedback']) !== ''
                    ? trim((string) $data['feedback'])
                    : null,
                'status' => SubmissionStatus::GRADED,
                'graded_by' => $actor->id,
                'graded_at' => now(),
            ]);

            if ($submission->student) {
                $studentName = $submission->student->khmer_name
                    ?: trim("{$submission->student->first_name} {$submission->student->last_name}");
                $recipientIds = $this->notificationService->resolveStudentAndParentUserIds($submission->student);

                $this->notificationService->sendToUsers(
                    $recipientIds,
                    NotificationType::GRADE,
                    "ពិន្ទុកិច្ចការផ្ទះ៖ {$assignment->title}",
                    "សិស្ស {$studentName} ទទួលបានពិន្ទុ {$submission->score}/{$assignment->max_score} សម្រាប់ «{$assignment->title}»",
                    $actor->id,
                    'SUBMISSION',
                    $submission->id,
                );
            }

            return $submission->fresh(['student.user', 'grader:id,full_name', 'assignment']);
        });
    }

    private function assertCanManage(User $actor, SchoolClass $schoolClass, int $subjectId): void
    {
        if ($actor->role === UserRole::ADMIN) {
            return;
        }

        if ($actor->role !== UserRole::TEACHER || ! $actor->teacher) {
            throw new BusinessRuleException(403, 'FORBIDDEN', 'មានតែអ្នកគ្រប់គ្រង ឬគ្រូបង្រៀនប៉ុណ្ណោះដែលអាចគ្រប់គ្រងកិច្ចការផ្ទះបាន');
        }

        $teachesSubject = $schoolClass->schedules()
            ->where('teacher_id', $actor->teacher->id)
            ->where('subject_id', $subjectId)
            ->exists();

        if (! $teachesSubject) {
            throw new BusinessRuleException(403, 'FORBIDDEN', 'អ្នកមិនមានសិទ្ធិគ្រប់គ្រងកិច្ចការផ្ទះសម្រាប់ថ្នាក់ ឬមុខវិជ្ជានេះទេ');
        }
    }

    private function resolveTeacherId(User $actor, SchoolClass $schoolClass, int $subjectId, ?int $requestedTeacherId): int
    {
        if ($actor->role === UserRole::TEACHER && $actor->teacher) {
            return (int) $actor->teacher->id;
        }

        if ($requestedTeacherId !== null && Teacher::query()->whereKey($requestedTeacherId)->exists()) {
            return $requestedTeacherId;
        }

        $scheduleTeacherId = $schoolClass->schedules()
            ->where('subject_id', $subjectId)
            ->value('teacher_id');
        if ($scheduleTeacherId) {
            return (int) $scheduleTeacherId;
        }

        if ($schoolClass->homeroom_teacher_id) {
            return (int) $schoolClass->homeroom_teacher_id;
        }

        $fallbackTeacherId = Teacher::query()->value('id');
        if (! $fallbackTeacherId) {
            throw new BusinessRuleException(400, 'BUSINESS_RULE_VIOLATION', 'ត្រូវមានគ្រូបង្រៀនយ៉ាងតិច ១ នាក់ក្នុងប្រព័ន្ធ');
        }

        return (int) $fallbackTeacherId;
    }

    private function notifyPublished(User $actor, Assignment $assignment): void
    {
        $enrollments = Enrollment::query()
            ->with(['student.user', 'student.studentParents.parentProfile.user'])
            ->where('class_id', $assignment->class_id)
            ->where('status', EnrollmentStatus::ACTIVE->value)
            ->get();

        $recipientIds = [];
        foreach ($enrollments as $enr) {
            if ($enr->student) {
                foreach ($this->notificationService->resolveStudentAndParentUserIds($enr->student) as $uid) {
                    $recipientIds[] = $uid;
                }
            }
        }

        $subjectName = $assignment->subject?->khmer_name ?: ($assignment->subject?->name ?? '');

        $this->notificationService->sendToUsers(
            $recipientIds,
            NotificationType::ANNOUNCEMENT,
            "កិច្ចការផ្ទះថ្មី៖ {$assignment->title}",
            "មុខវិជ្ជា {$subjectName} — ផុតកំណត់ប្រគល់ថ្ងៃ {$assignment->due_at->format('Y-m-d H:i')}",
            $actor->id,
            'ASSIGNMENT',
            $assignment->id,
        );
    }
}
