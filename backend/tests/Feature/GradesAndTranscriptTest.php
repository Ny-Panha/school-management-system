<?php

namespace Tests\Feature;

use App\Enums\AssessmentType;
use App\Enums\EnrollmentStatus;
use App\Enums\NotificationType;
use App\Enums\TermCode;
use App\Models\AcademicYear;
use App\Models\Enrollment;
use App\Models\Schedule;
use App\Models\SchoolClass;
use App\Models\Student;
use App\Models\Subject;
use App\Models\Teacher;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class GradesAndTranscriptTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
    }

    public function test_grade_entry_weighted_transcript_publish_lock_and_rbac(): void
    {
        $admin = User::query()->where('email', 'admin@sms.local')->firstOrFail();
        $teacherUser = User::query()->where('email', 'teacher@sms.local')->firstOrFail();
        $studentUser = User::query()->where('email', 'student@sms.local')->firstOrFail();
        $parentUser = User::query()->where('email', 'parent@sms.local')->firstOrFail();

        $year = AcademicYear::query()->where('name', '2026-2027')->firstOrFail();
        $classA = SchoolClass::query()->where('code', '12A')->firstOrFail();
        $teacher = Teacher::query()->where('user_id', $teacherUser->id)->firstOrFail();
        $student = Student::query()->where('user_id', $studentUser->id)->firstOrFail();
        $math = Subject::query()->where('code', 'MATH-12')->firstOrFail();
        $english = Subject::query()->where('code', 'ENG-12')->firstOrFail();

        // Assign teacher ONLY to MATH-12 in 12A
        Schedule::query()->create([
            'class_id' => $classA->id,
            'subject_id' => $math->id,
            'teacher_id' => $teacher->id,
            'day_of_week' => 2,
            'start_time' => '07:30:00',
            'end_time' => '09:00:00',
            'room' => 'B-201',
        ]);

        $enrollment = Enrollment::query()->create([
            'student_id' => $student->id,
            'class_id' => $classA->id,
            'academic_year_id' => $year->id,
            'roll_number' => '01',
            'enrolled_at' => '2026-10-01',
            'status' => EnrollmentStatus::ACTIVE,
        ]);

        // Teacher cannot grade unassigned subject ENG-12
        $this->actingAs($teacherUser, 'sanctum')
            ->postJson('/api/v1/grades/batch', [
                'classId' => $classA->id,
                'subjectId' => $english->id,
                'termCode' => TermCode::TERM_1->value,
                'assessmentType' => AssessmentType::MIDTERM->value,
                'maxScore' => 100,
                'weight' => 40,
                'records' => [
                    ['enrollmentId' => $enrollment->id, 'score' => 80],
                ],
            ])
            ->assertStatus(403);

        // Teacher enters MIDTERM (90/100, weight 40) & FINAL (80/100, weight 60) unpublished
        $midtermRes = $this->actingAs($teacherUser, 'sanctum')
            ->postJson('/api/v1/grades/batch', [
                'classId' => $classA->id,
                'subjectId' => $math->id,
                'termCode' => TermCode::TERM_1->value,
                'assessmentType' => AssessmentType::MIDTERM->value,
                'maxScore' => 100,
                'weight' => 40,
                'isPublished' => false,
                'records' => [
                    ['enrollmentId' => $enrollment->id, 'score' => 90],
                ],
            ])
            ->assertStatus(201);

        $midtermGradeId = $midtermRes->json('data.0.id');

        $this->actingAs($teacherUser, 'sanctum')
            ->postJson('/api/v1/grades/bulk', [
                'classId' => $classA->id,
                'subjectId' => $math->id,
                'termCode' => TermCode::TERM_1->value,
                'assessmentType' => AssessmentType::FINAL->value,
                'maxScore' => 100,
                'weight' => 60,
                'isPublished' => false,
                'records' => [
                    ['enrollmentId' => $enrollment->id, 'score' => 80],
                ],
            ])
            ->assertStatus(201);

        // Score > maxScore rejected
        $this->actingAs($teacherUser, 'sanctum')
            ->patchJson("/api/v1/grades/{$midtermGradeId}", [
                'score' => 120,
                'maxScore' => 100,
            ])
            ->assertStatus(422)
            ->assertJsonPath('error.code', 'VALIDATION_ERROR');

        // Student/Parent cannot see unpublished grades
        $this->actingAs($studentUser, 'sanctum')
            ->getJson('/api/v1/grades')
            ->assertStatus(200)
            ->assertJsonCount(0, 'data');

        $this->actingAs($parentUser, 'sanctum')
            ->getJson("/api/v1/students/{$student->id}/transcript?academic_year_id={$year->id}")
            ->assertStatus(200)
            ->assertJsonCount(0, 'data.subjects');

        // Teacher publishes grades -> student & parent get notified and see weighted transcript (90*0.4 + 80*0.6 = 84)
        $this->actingAs($teacherUser, 'sanctum')
            ->postJson('/api/v1/grades/publish', [
                'classId' => $classA->id,
                'subjectId' => $math->id,
                'termCode' => TermCode::TERM_1->value,
                'isPublished' => true,
            ])
            ->assertStatus(200)
            ->assertJsonPath('data.updatedCount', 2);

        $this->assertDatabaseHas('notifications', [
            'recipient_user_id' => $studentUser->id,
            'type' => NotificationType::GRADE->value,
        ]);
        $this->assertDatabaseHas('notifications', [
            'recipient_user_id' => $parentUser->id,
            'type' => NotificationType::GRADE->value,
        ]);

        $transcriptRes = $this->actingAs($studentUser, 'sanctum')
            ->getJson("/api/v1/students/{$student->id}/transcript?academic_year_id={$year->id}&term_code=TERM_1")
            ->assertStatus(200)
            ->assertJsonCount(1, 'data.subjects')
            ->assertJsonPath('data.passed', true);

        $this->assertEquals(84.0, (float) $transcriptRes->json('data.overallWeightedAverage'));

        // Teacher cannot lock grades (Admin only)
        $this->actingAs($teacherUser, 'sanctum')
            ->postJson('/api/v1/grades/lock', [
                'classId' => $classA->id,
                'subjectId' => $math->id,
                'termCode' => TermCode::TERM_1->value,
                'isLocked' => true,
            ])
            ->assertStatus(403);

        // Admin locks grades -> subsequent update fails
        $this->actingAs($admin, 'sanctum')
            ->postJson('/api/v1/grades/lock', [
                'classId' => $classA->id,
                'subjectId' => $math->id,
                'termCode' => TermCode::TERM_1->value,
                'isLocked' => true,
            ])
            ->assertStatus(200)
            ->assertJsonPath('data.updatedCount', 2);

        $this->actingAs($teacherUser, 'sanctum')
            ->patchJson("/api/v1/grades/{$midtermGradeId}", ['score' => 95])
            ->assertStatus(400)
            ->assertJsonPath('error.code', 'BUSINESS_RULE_VIOLATION');

        // Web pages load cleanly (Admin/Teacher portal; Student gets 403 on Web)
        $this->actingAs($teacherUser)->get('/grades')->assertStatus(200);
        $this->actingAs($teacherUser)->get("/students/{$student->id}/transcript?academic_year_id={$year->id}")->assertStatus(200);
        $this->actingAs($studentUser)->get('/grades')->assertStatus(403);
    }
}
