<?php

namespace Tests\Feature;

use App\Enums\AssignmentStatus;
use App\Enums\EnrollmentStatus;
use App\Enums\ExamSessionStatus;
use App\Enums\GenderType;
use App\Enums\NotificationType;
use App\Enums\SubmissionStatus;
use App\Enums\TermCode;
use App\Enums\UserRole;
use App\Enums\UserStatus;
use App\Models\AcademicYear;
use App\Models\Assignment;
use App\Models\Enrollment;
use App\Models\Schedule;
use App\Models\SchoolClass;
use App\Models\Student;
use App\Models\Subject;
use App\Models\Teacher;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class Phase2ExamAndAssignmentTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
    }

    public function test_exam_session_conflicts_rbac_and_web_views(): void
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

        Enrollment::query()->create([
            'student_id' => $student->id,
            'class_id' => $classA->id,
            'academic_year_id' => $year->id,
            'roll_number' => '01',
            'enrolled_at' => '2026-10-01',
            'status' => EnrollmentStatus::ACTIVE,
        ]);

        // Assign teacher ONLY to MATH-12 in 12A
        Schedule::query()->create([
            'class_id' => $classA->id,
            'subject_id' => $math->id,
            'teacher_id' => $teacher->id,
            'day_of_week' => 1,
            'start_time' => '07:30:00',
            'end_time' => '09:00:00',
            'room' => 'B-201',
        ]);

        // Teacher cannot create exam for unassigned subject ENG-12
        $this->actingAs($teacherUser, 'sanctum')
            ->postJson('/api/v1/exam-sessions', [
                'classId' => $classA->id,
                'subjectId' => $english->id,
                'term' => TermCode::TERM_1->value,
                'title' => 'English Exam',
                'examDate' => '2026-12-22',
                'startTime' => '08:00',
                'endTime' => '10:00',
                'room' => 'B-201',
            ])
            ->assertStatus(403);

        // Teacher creates exam for assigned subject MATH-12
        $this->actingAs($teacherUser, 'sanctum')
            ->postJson('/api/v1/exam-sessions', [
                'classId' => $classA->id,
                'subjectId' => $math->id,
                'term' => TermCode::TERM_1->value,
                'title' => 'ប្រឡងគណិតវិទ្យា',
                'examDate' => '2026-12-22',
                'startTime' => '08:00',
                'endTime' => '10:00',
                'room' => 'B-201',
                'maxScore' => 100,
            ])
            ->assertStatus(201)
            ->assertJsonPath('data.status', ExamSessionStatus::SCHEDULED->value);

        // Overlapping class time on same exam_date rejected with 422 EXAM_CONFLICT
        $this->actingAs($admin, 'sanctum')
            ->postJson('/api/v1/exam-sessions', [
                'classId' => $classA->id,
                'subjectId' => $english->id,
                'term' => TermCode::TERM_1->value,
                'title' => 'Overlap Class Exam',
                'examDate' => '2026-12-22',
                'startTime' => '09:00',
                'endTime' => '11:00',
                'room' => 'B-209',
            ])
            ->assertStatus(422)
            ->assertJsonPath('error.code', 'EXAM_CONFLICT');

        // Overlapping room in another class on same exam_date rejected with 422 EXAM_CONFLICT
        $classB = SchoolClass::query()->create([
            'academic_year_id' => $year->id,
            'homeroom_teacher_id' => $teacher->id,
            'code' => '12B',
            'name' => 'ថ្នាក់ទី ១២ B',
            'grade_level' => '12',
            'section' => 'B',
            'room' => 'B-202',
            'capacity' => 40,
        ]);

        $this->actingAs($admin, 'sanctum')
            ->postJson('/api/v1/exam-sessions', [
                'classId' => $classB->id,
                'subjectId' => $english->id,
                'term' => TermCode::TERM_1->value,
                'title' => 'Overlap Room Exam',
                'examDate' => '2026-12-22',
                'startTime' => '08:30',
                'endTime' => '09:30',
                'room' => 'B-201',
            ])
            ->assertStatus(422)
            ->assertJsonPath('error.code', 'EXAM_CONFLICT');

        // Non-overlapping slot succeeds
        $this->actingAs($admin, 'sanctum')
            ->postJson('/api/v1/exam-sessions', [
                'classId' => $classA->id,
                'subjectId' => $english->id,
                'term' => TermCode::TERM_1->value,
                'title' => 'Afternoon English Exam',
                'examDate' => '2026-12-22',
                'startTime' => '10:00',
                'endTime' => '11:30',
                'room' => 'B-201',
            ])
            ->assertStatus(201);

        // Student & Parent read-only
        $this->actingAs($studentUser, 'sanctum')
            ->postJson('/api/v1/exam-sessions', [])
            ->assertStatus(403);

        $this->actingAs($parentUser, 'sanctum')
            ->getJson('/api/v1/exam-sessions')
            ->assertStatus(200)
            ->assertJsonCount(3, 'data');

        // Web Blade access
        $this->actingAs($teacherUser)->get('/exam-sessions')->assertStatus(200);
        $this->actingAs($studentUser)->get('/exam-sessions')->assertStatus(403);
    }

    public function test_assignment_publish_student_submit_late_grading_and_parent_isolation(): void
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

        // Remove seeded sample assignment so counts are exact
        Assignment::query()->delete();

        Schedule::query()->create([
            'class_id' => $classA->id,
            'subject_id' => $math->id,
            'teacher_id' => $teacher->id,
            'day_of_week' => 1,
            'start_time' => '07:30:00',
            'end_time' => '09:00:00',
            'room' => 'B-201',
        ]);

        Enrollment::query()->create([
            'student_id' => $student->id,
            'class_id' => $classA->id,
            'academic_year_id' => $year->id,
            'roll_number' => '01',
            'enrolled_at' => '2026-10-01',
            'status' => EnrollmentStatus::ACTIVE,
        ]);

        // Unrelated student
        $otherStudentUser = User::query()->create([
            'username' => 'student_other',
            'email' => 'otherstudent@sms.local',
            'password_hash' => Hash::make('Password@123'),
            'full_name' => 'Other Student',
            'role' => UserRole::STUDENT,
            'status' => UserStatus::ACTIVE,
        ]);
        Student::query()->create([
            'user_id' => $otherStudentUser->id,
            'student_code' => 'STU-2026-099',
            'first_name' => 'Other',
            'last_name' => 'Student',
            'gender' => GenderType::FEMALE,
            'date_of_birth' => '2009-01-01',
            'admission_date' => '2026-10-01',
        ]);

        // Teacher cannot create assignment for unassigned subject ENG-12
        $this->actingAs($teacherUser, 'sanctum')
            ->postJson('/api/v1/assignments', [
                'classId' => $classA->id,
                'subjectId' => $english->id,
                'title' => 'Unauthorized English HW',
                'dueAt' => now()->addDays(3)->toIso8601String(),
            ])
            ->assertStatus(403);

        // Teacher creates DRAFT assignment for MATH-12
        $createRes = $this->actingAs($teacherUser, 'sanctum')
            ->postJson('/api/v1/assignments', [
                'classId' => $classA->id,
                'subjectId' => $math->id,
                'title' => 'កិច្ចការផ្ទះអាំងតេក្រាល',
                'description' => 'ធ្វើលំហាត់ ១ ដល់ ៥',
                'dueAt' => now()->addDays(2)->toIso8601String(),
                'maxScore' => 50,
                'status' => AssignmentStatus::DRAFT->value,
            ])
            ->assertStatus(201)
            ->assertJsonPath('data.status', AssignmentStatus::DRAFT->value);

        $assignmentId = $createRes->json('data.id');

        // Student cannot see DRAFT assignment and cannot submit to DRAFT
        $this->actingAs($studentUser, 'sanctum')
            ->getJson('/api/v1/assignments')
            ->assertStatus(200)
            ->assertJsonCount(0, 'data');

        $this->actingAs($studentUser, 'sanctum')
            ->getJson("/api/v1/assignments/{$assignmentId}")
            ->assertStatus(403);

        $this->actingAs($studentUser, 'sanctum')
            ->postJson("/api/v1/assignments/{$assignmentId}/submit", ['noteText' => 'Answer'])
            ->assertStatus(400);

        // Teacher publishes assignment -> Student & Parent notified
        $this->actingAs($teacherUser, 'sanctum')
            ->postJson("/api/v1/assignments/{$assignmentId}/publish")
            ->assertStatus(200)
            ->assertJsonPath('data.status', AssignmentStatus::PUBLISHED->value);

        $this->assertDatabaseHas('notifications', [
            'recipient_user_id' => $studentUser->id,
            'type' => NotificationType::ANNOUNCEMENT->value,
            'reference_type' => 'ASSIGNMENT',
            'reference_id' => $assignmentId,
        ]);
        $this->assertDatabaseHas('notifications', [
            'recipient_user_id' => $parentUser->id,
            'type' => NotificationType::ANNOUNCEMENT->value,
            'reference_type' => 'ASSIGNMENT',
            'reference_id' => $assignmentId,
        ]);

        // Unenrolled student cannot submit (403)
        $this->actingAs($otherStudentUser, 'sanctum')
            ->postJson("/api/v1/assignments/{$assignmentId}/submit", ['noteText' => 'Cheat'])
            ->assertStatus(403);

        // Parent cannot submit (403)
        $this->actingAs($parentUser, 'sanctum')
            ->postJson("/api/v1/assignments/{$assignmentId}/submit", ['noteText' => 'Parent'])
            ->assertStatus(403);

        // Student submits on time -> SUBMITTED
        $submitRes = $this->actingAs($studentUser, 'sanctum')
            ->postJson("/api/v1/assignments/{$assignmentId}/submit", [
                'noteText' => 'ចម្លើយលំហាត់ ១ ដល់ ៥',
                'attachmentUrl' => 'https://example.com/hw.pdf',
            ])
            ->assertStatus(201)
            ->assertJsonPath('data.status', SubmissionStatus::SUBMITTED->value);

        $submissionId = $submitRes->json('data.id');

        // Overdue assignment marks submission as LATE
        $lateAssignment = Assignment::query()->create([
            'academic_year_id' => $year->id,
            'class_id' => $classA->id,
            'subject_id' => $math->id,
            'teacher_id' => $teacher->id,
            'title' => 'កិច្ចការហួសកំណត់',
            'due_at' => now()->subDay(),
            'max_score' => 20,
            'status' => AssignmentStatus::PUBLISHED,
        ]);

        $this->actingAs($studentUser, 'sanctum')
            ->postJson("/api/v1/assignments/{$lateAssignment->id}/submit", [
                'noteText' => 'ប្រគល់យឺតបន្តិច',
            ])
            ->assertStatus(201)
            ->assertJsonPath('data.status', SubmissionStatus::LATE->value);

        // Score > max_score (50) rejected
        $this->actingAs($teacherUser, 'sanctum')
            ->postJson("/api/v1/submissions/{$submissionId}/grade", ['score' => 80])
            ->assertStatus(422)
            ->assertJsonPath('error.code', 'VALIDATION_ERROR');

        // Teacher grades submission -> GRADED + NotificationType::GRADE
        $this->actingAs($teacherUser, 'sanctum')
            ->postJson("/api/v1/submissions/{$submissionId}/grade", [
                'score' => 45,
                'feedback' => 'ធ្វើបានល្អណាស់',
            ])
            ->assertStatus(200)
            ->assertJsonPath('data.status', SubmissionStatus::GRADED->value);

        $this->assertDatabaseHas('notifications', [
            'recipient_user_id' => $parentUser->id,
            'type' => NotificationType::GRADE->value,
            'reference_type' => 'SUBMISSION',
            'reference_id' => $submissionId,
        ]);

        // Student cannot resubmit after GRADED
        $this->actingAs($studentUser, 'sanctum')
            ->postJson("/api/v1/assignments/{$assignmentId}/submit", ['noteText' => 'Edit after grade'])
            ->assertStatus(400);

        // Parent sees read-only assignment with child's graded submission, cannot view all submissions or grade
        $this->actingAs($parentUser, 'sanctum')
            ->getJson('/api/v1/assignments')
            ->assertStatus(200)
            ->assertJsonCount(2, 'data');

        $this->actingAs($parentUser, 'sanctum')
            ->getJson("/api/v1/assignments/{$assignmentId}/submissions")
            ->assertStatus(403);

        // Teacher views submissions list & Web Blade UI
        $this->actingAs($admin, 'sanctum')
            ->getJson("/api/v1/assignments/{$assignmentId}/submissions")
            ->assertStatus(200)
            ->assertJsonCount(1, 'data');

        $this->actingAs($teacherUser)->get('/assignments')->assertStatus(200);
        $this->actingAs($teacherUser)->get("/assignments/{$assignmentId}")->assertStatus(200);
        $this->actingAs($studentUser)->get('/assignments')->assertStatus(403);
    }
}
