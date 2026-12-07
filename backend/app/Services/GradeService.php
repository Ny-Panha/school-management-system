<?php

namespace App\Services;

use App\Enums\AssessmentType;
use App\Enums\NotificationType;
use App\Enums\TermCode;
use App\Enums\UserRole;
use App\Exceptions\BusinessRuleException;
use App\Models\Enrollment;
use App\Models\Grade;
use App\Models\SchoolClass;
use App\Models\Student;
use App\Models\Subject;
use App\Models\Teacher;
use App\Models\User;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class GradeService
{
    public function __construct(
        private readonly NotificationService $notificationService,
        private readonly PeopleService $peopleService,
    ) {}

    /**
     * @param  array{class_id?: int|string|null, subject_id?: int|string|null, student_id?: int|string|null, enrollment_id?: int|string|null, term_code?: string|null, assessment_type?: string|null}  $filters
     */
    public function paginate(array $filters, User $actor, int $limit = 25): LengthAwarePaginator
    {
        $classId = $filters['class_id'] ?? null;
        $subjectId = $filters['subject_id'] ?? null;
        $studentId = $filters['student_id'] ?? null;
        $enrollmentId = $filters['enrollment_id'] ?? null;
        $termCode = $filters['term_code'] ?? null;
        $assessmentType = $filters['assessment_type'] ?? null;

        return $this->scopedQuery($actor)
            ->with(['enrollment.student.user', 'enrollment.schoolClass', 'subject', 'recorder.user'])
            ->when($classId, fn (Builder $q) => $q->whereHas('enrollment', fn (Builder $eq) => $eq->where('class_id', $classId)))
            ->when($subjectId, fn (Builder $q) => $q->where('subject_id', $subjectId))
            ->when($studentId, fn (Builder $q) => $q->whereHas('enrollment', fn (Builder $eq) => $eq->where('student_id', $studentId)))
            ->when($enrollmentId, fn (Builder $q) => $q->where('enrollment_id', $enrollmentId))
            ->when($termCode, fn (Builder $q) => $q->where('term_code', $termCode))
            ->when($assessmentType, fn (Builder $q) => $q->where('assessment_type', $assessmentType))
            ->orderByDesc('updated_at')
            ->orderByDesc('id')
            ->paginate($limit)
            ->withQueryString();
    }

    public function scopedQuery(User $actor): Builder
    {
        $query = Grade::query();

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

            return $query->where('is_published', true)
                ->whereHas('enrollment', fn (Builder $eq) => $eq->where('student_id', $studentId));
        }

        if ($actor->role === UserRole::PARENT) {
            $studentIds = $actor->parentProfile?->students()->pluck('students.id')->all() ?? [];
            if ($studentIds === []) {
                return $query->whereRaw('1 = 0');
            }

            return $query->where('is_published', true)
                ->whereHas('enrollment', fn (Builder $eq) => $eq->whereIn('student_id', $studentIds));
        }

        return $query->whereRaw('1 = 0');
    }

    /**
     * Single & batch grade upsert inside DB::transaction.
     *
     * @param  array{records: array<int, array<string, mixed>>}  $data
     * @return Collection<int, Grade>
     */
    public function batchUpsert(User $actor, array $data): Collection
    {
        return DB::transaction(function () use ($actor, $data): Collection {
            $saved = collect();

            foreach ($data['records'] as $entry) {
                $enrollment = Enrollment::query()
                    ->with(['schoolClass', 'student.user', 'student.studentParents.parentProfile.user'])
                    ->findOrFail($entry['enrollment_id']);

                $subject = Subject::query()->findOrFail($entry['subject_id']);
                $this->assertCanGrade($actor, $enrollment->schoolClass, $subject->id);

                $recordedByTeacherId = $this->resolveRecorderTeacherId(
                    $actor,
                    $enrollment->schoolClass,
                    $subject->id,
                    isset($entry['recorded_by']) ? (int) $entry['recorded_by'] : null,
                );

                $termCode = TermCode::from((string) $entry['term_code']);
                $assessmentType = AssessmentType::from((string) $entry['assessment_type']);
                $assessmentLabel = trim((string) ($entry['assessment_label'] ?? ''));

                $score = round((float) $entry['score'], 2);
                $maxScore = round((float) ($entry['max_score'] ?? $subject->max_score), 2);
                $weight = round((float) ($entry['weight'] ?? 100.00), 2);

                if ($maxScore <= 0 || $score < 0 || $score > $maxScore) {
                    throw new BusinessRuleException(422, 'VALIDATION_ERROR', "ពិន្ទុត្រូវស្ថិតនៅចន្លោះ 0 ដល់ {$maxScore}");
                }

                $computed = $this->computeLetterAndGpa($score, $maxScore);
                $isPublished = array_key_exists('is_published', $entry) ? (bool) $entry['is_published'] : true;

                $existing = Grade::query()
                    ->where('enrollment_id', $enrollment->id)
                    ->where('subject_id', $subject->id)
                    ->where('term_code', $termCode->value)
                    ->where('assessment_type', $assessmentType->value)
                    ->where('assessment_label', $assessmentLabel)
                    ->first();

                if ($existing && $existing->is_locked && $actor->role !== UserRole::ADMIN) {
                    throw new BusinessRuleException(400, 'BUSINESS_RULE_VIOLATION', 'ពិន្ទុនេះត្រូវបានចាក់សោហើយ មិនអាចកែប្រែបានទេ');
                }

                $payload = [
                    'recorded_by' => $recordedByTeacherId,
                    'score' => number_format($score, 2, '.', ''),
                    'max_score' => number_format($maxScore, 2, '.', ''),
                    'weight' => number_format($weight, 2, '.', ''),
                    'letter_grade' => $computed['letter'],
                    'gpa_point' => number_format($computed['gpa'], 2, '.', ''),
                    'is_published' => $isPublished,
                    'remark' => isset($entry['remark']) && trim((string) $entry['remark']) !== ''
                        ? trim((string) $entry['remark'])
                        : null,
                ];

                if ($existing) {
                    $existing->update($payload);
                    $grade = $existing->fresh();
                } else {
                    $grade = Grade::query()->create([
                        'enrollment_id' => $enrollment->id,
                        'subject_id' => $subject->id,
                        'term_code' => $termCode,
                        'assessment_type' => $assessmentType,
                        'assessment_label' => $assessmentLabel,
                        'is_locked' => false,
                        ...$payload,
                    ]);
                }

                $grade->load(['enrollment.student.user', 'enrollment.schoolClass', 'subject', 'recorder.user']);
                $saved->push($grade);

                if ($grade->is_published && $enrollment->student) {
                    $this->notifyGradeRecorded($actor, $enrollment->student, $subject, $grade);
                }
            }

            return $saved;
        });
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function updateSingle(User $actor, Grade $grade, array $data): Grade
    {
        $grade->loadMissing(['enrollment.schoolClass', 'enrollment.student.user', 'enrollment.student.studentParents.parentProfile.user', 'subject']);
        $this->assertCanGrade($actor, $grade->enrollment->schoolClass, $grade->subject_id);

        if ($grade->is_locked && $actor->role !== UserRole::ADMIN) {
            throw new BusinessRuleException(400, 'BUSINESS_RULE_VIOLATION', 'ពិន្ទុនេះត្រូវបានចាក់សោហើយ មិនអាចកែប្រែបានទេ');
        }

        return DB::transaction(function () use ($actor, $grade, $data): Grade {
            $score = isset($data['score']) ? round((float) $data['score'], 2) : (float) $grade->score;
            $maxScore = isset($data['max_score']) ? round((float) $data['max_score'], 2) : (float) $grade->max_score;
            $weight = isset($data['weight']) ? round((float) $data['weight'], 2) : (float) $grade->weight;

            if ($maxScore <= 0 || $score < 0 || $score > $maxScore) {
                throw new BusinessRuleException(422, 'VALIDATION_ERROR', "ពិន្ទុត្រូវស្ថិតនៅចន្លោះ 0 ដល់ {$maxScore}");
            }

            $computed = $this->computeLetterAndGpa($score, $maxScore);
            $isPublished = array_key_exists('is_published', $data) ? (bool) $data['is_published'] : $grade->is_published;

            $grade->update([
                'score' => number_format($score, 2, '.', ''),
                'max_score' => number_format($maxScore, 2, '.', ''),
                'weight' => number_format($weight, 2, '.', ''),
                'letter_grade' => $computed['letter'],
                'gpa_point' => number_format($computed['gpa'], 2, '.', ''),
                'is_published' => $isPublished,
                'remark' => array_key_exists('remark', $data)
                    ? (trim((string) ($data['remark'] ?? '')) ?: null)
                    : $grade->remark,
            ]);

            if ($grade->is_published && $grade->enrollment->student) {
                $this->notifyGradeRecorded($actor, $grade->enrollment->student, $grade->subject, $grade);
            }

            return $grade->fresh(['enrollment.student.user', 'enrollment.schoolClass', 'subject', 'recorder.user']);
        });
    }

    /**
     * @param  array{class_id: int|string, subject_id: int|string, term_code: string, assessment_type?: string|null, is_published?: bool}  $data
     */
    public function publish(User $actor, array $data): int
    {
        $schoolClass = SchoolClass::query()->findOrFail($data['class_id']);
        $subject = Subject::query()->findOrFail($data['subject_id']);
        $this->assertCanGrade($actor, $schoolClass, $subject->id);

        $publish = (bool) ($data['is_published'] ?? true);

        return DB::transaction(function () use ($actor, $schoolClass, $subject, $data, $publish): int {
            $grades = Grade::query()
                ->with(['enrollment.student.user', 'enrollment.student.studentParents.parentProfile.user'])
                ->whereHas('enrollment', fn (Builder $eq) => $eq->where('class_id', $schoolClass->id))
                ->where('subject_id', $subject->id)
                ->where('term_code', $data['term_code'])
                ->when(! empty($data['assessment_type']), fn (Builder $q) => $q->where('assessment_type', $data['assessment_type']))
                ->get();

            foreach ($grades as $grade) {
                $grade->update(['is_published' => $publish]);
                if ($publish && $grade->enrollment->student) {
                    $this->notifyGradeRecorded($actor, $grade->enrollment->student, $subject, $grade);
                }
            }

            return $grades->count();
        });
    }

    /**
     * @param  array{class_id: int|string, subject_id?: int|string|null, term_code: string, is_locked?: bool}  $data
     */
    public function lock(array $data): int
    {
        $lock = (bool) ($data['is_locked'] ?? true);

        return Grade::query()
            ->whereHas('enrollment', fn (Builder $eq) => $eq->where('class_id', $data['class_id']))
            ->where('term_code', $data['term_code'])
            ->when(! empty($data['subject_id']), fn (Builder $q) => $q->where('subject_id', $data['subject_id']))
            ->update(['is_locked' => $lock]);
    }

    /**
     * Weighted transcript calculation using config/sms.php grading scale.
     *
     * @return array<string, mixed>
     */
    public function studentTranscript(User $actor, Student $student, int $academicYearId, ?string $term = null): array
    {
        if (! $this->peopleService->canViewStudent($actor, $student)) {
            throw new BusinessRuleException(403, 'FORBIDDEN', 'អ្នកមិនមានសិទ្ធិមើលព្រឹត្តិបត្រពិន្ទុសិស្សនេះទេ');
        }

        $enrollment = Enrollment::query()
            ->with(['schoolClass', 'academicYear'])
            ->where('student_id', $student->id)
            ->where('academic_year_id', $academicYearId)
            ->orderByDesc('id')
            ->first();

        if (! $enrollment) {
            return [
                'studentId' => $student->id,
                'academicYearId' => $academicYearId,
                'termCode' => $term,
                'class' => null,
                'subjects' => [],
                'overallWeightedAverage' => 0.0,
                'gpa' => 0.0,
                'letterGrade' => 'F',
                'labelKm' => 'ខ្សោយ / ធ្លាក់',
                'passed' => false,
            ];
        }

        $onlyPublished = in_array($actor->role, [UserRole::STUDENT, UserRole::PARENT], true);

        $grades = Grade::query()
            ->with('subject')
            ->where('enrollment_id', $enrollment->id)
            ->when($term, fn (Builder $q) => $q->where('term_code', $term))
            ->when($onlyPublished, fn (Builder $q) => $q->where('is_published', true))
            ->orderBy('subject_id')
            ->orderBy('assessment_type')
            ->get();

        $subjectSummaries = [];
        $totalCreditWeightedScore = 0.0;
        $totalCreditWeightedGpa = 0.0;
        $totalCredits = 0.0;

        foreach ($grades->groupBy('subject_id') as $subjectGrades) {
            /** @var Subject $subject */
            $subject = $subjectGrades->first()->subject;

            $weightedPercentSum = 0.0;
            $weightSum = 0.0;

            foreach ($subjectGrades as $g) {
                $max = (float) $g->max_score;
                $pct = $max > 0 ? (((float) $g->score / $max) * 100.0) : 0.0;
                $w = (float) $g->weight;
                $weightedPercentSum += $pct * $w;
                $weightSum += $w;
            }

            $subjectPercent = $weightSum > 0 ? round($weightedPercentSum / $weightSum, 2) : 0.0;
            $computed = $this->computeLetterAndGpa($subjectPercent, 100.0);

            $credit = max(0.5, (float) $subject->credits);
            $totalCreditWeightedScore += $subjectPercent * $credit;
            $totalCreditWeightedGpa += $computed['gpa'] * $credit;
            $totalCredits += $credit;

            $subjectSummaries[] = [
                'subjectId' => $subject->id,
                'code' => $subject->code,
                'name' => $subject->name,
                'khmerName' => $subject->khmer_name,
                'credits' => (float) $subject->credits,
                'weightedAverage' => $subjectPercent,
                'letterGrade' => $computed['letter'],
                'gpaPoint' => $computed['gpa'],
                'labelKm' => $computed['label_km'],
                'passed' => $computed['passed'],
                'assessments' => $subjectGrades->map(fn (Grade $g) => [
                    'id' => $g->id,
                    'termCode' => $g->term_code->value,
                    'assessmentType' => $g->assessment_type->value,
                    'assessmentTypeLabelKm' => $g->assessment_type->labelKm(),
                    'assessmentLabel' => $g->assessment_label,
                    'score' => (float) $g->score,
                    'maxScore' => (float) $g->max_score,
                    'weight' => (float) $g->weight,
                    'letterGrade' => $g->letter_grade,
                    'isPublished' => (bool) $g->is_published,
                    'isLocked' => (bool) $g->is_locked,
                ])->values()->all(),
            ];
        }

        $overallAverage = $totalCredits > 0 ? round($totalCreditWeightedScore / $totalCredits, 2) : 0.0;
        $overallGpa = $totalCredits > 0 ? round($totalCreditWeightedGpa / $totalCredits, 2) : 0.0;
        $overallScale = $this->computeLetterAndGpa($overallAverage, 100.0);

        return [
            'studentId' => $student->id,
            'academicYearId' => $academicYearId,
            'academicYearName' => $enrollment->academicYear?->name,
            'termCode' => $term,
            'class' => $enrollment->schoolClass ? [
                'id' => $enrollment->schoolClass->id,
                'code' => $enrollment->schoolClass->code,
                'name' => $enrollment->schoolClass->name,
            ] : null,
            'subjects' => $subjectSummaries,
            'overallWeightedAverage' => $overallAverage,
            'gpa' => $overallGpa,
            'letterGrade' => $overallScale['letter'],
            'labelKm' => $overallScale['label_km'],
            'passed' => count($subjectSummaries) > 0 && $overallScale['passed'],
        ];
    }

    /**
     * @return array{letter: string, gpa: float, label_km: string, passed: bool}
     */
    public function computeLetterAndGpa(float $score, float $maxScore): array
    {
        $percent = $maxScore > 0 ? round(($score / $maxScore) * 100.0, 2) : 0.0;
        $scale = config('sms.grading_scale', []);

        foreach ($scale as $tier) {
            if ($percent >= (float) $tier['min']) {
                return [
                    'letter' => (string) $tier['letter'],
                    'gpa' => (float) $tier['gpa'],
                    'label_km' => (string) $tier['label_km'],
                    'passed' => (bool) $tier['passed'],
                ];
            }
        }

        return [
            'letter' => 'F',
            'gpa' => 0.00,
            'label_km' => 'ខ្សោយ / ធ្លាក់',
            'passed' => false,
        ];
    }

    private function assertCanGrade(User $actor, SchoolClass $schoolClass, int $subjectId): void
    {
        if ($actor->role === UserRole::ADMIN) {
            return;
        }

        if ($actor->role !== UserRole::TEACHER || ! $actor->teacher) {
            throw new BusinessRuleException(403, 'FORBIDDEN', 'មានតែអ្នកគ្រប់គ្រង ឬគ្រូបង្រៀនប៉ុណ្ណោះដែលអាចបញ្ចូលពិន្ទុបាន');
        }

        $teacherId = $actor->teacher->id;
        $teachesSubjectInClass = $schoolClass->schedules()
            ->where('teacher_id', $teacherId)
            ->where('subject_id', $subjectId)
            ->exists();

        if (! $teachesSubjectInClass) {
            throw new BusinessRuleException(403, 'FORBIDDEN', 'អ្នកមិនមានសិទ្ធិបញ្ចូលពិន្ទុសម្រាប់មុខវិជ្ជា ឬថ្នាក់រៀននេះទេ');
        }
    }

    private function resolveRecorderTeacherId(User $actor, SchoolClass $schoolClass, int $subjectId, ?int $requestedTeacherId): int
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
            throw new BusinessRuleException(400, 'BUSINESS_RULE_VIOLATION', 'ត្រូវមានគ្រូបង្រៀនយ៉ាងតិច ១ នាក់ក្នុងប្រព័ន្ធដើម្បីកត់ត្រាពិន្ទុ');
        }

        return (int) $fallbackTeacherId;
    }

    private function notifyGradeRecorded(User $actor, Student $student, Subject $subject, Grade $grade): void
    {
        $studentName = $student->khmer_name ?: trim("{$student->first_name} {$student->last_name}");
        $subjectName = $subject->khmer_name ?: $subject->name;
        $recipientIds = $this->notificationService->resolveStudentAndParentUserIds($student);

        $this->notificationService->sendToUsers(
            $recipientIds,
            NotificationType::GRADE,
            "ពិន្ទុថ្មី៖ {$subjectName} ({$studentName})",
            "មុខវិជ្ជា {$subjectName} ({$grade->assessment_type->labelKm()}): {$grade->score}/{$grade->max_score} — និទ្ទេស {$grade->letter_grade}",
            $actor->id,
            'GRADE',
            $grade->id,
        );
    }
}
