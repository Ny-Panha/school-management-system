<?php

namespace Tests\Feature;

use App\Enums\EnrollmentStatus;
use App\Models\AcademicYear;
use App\Models\ParentProfile;
use App\Models\SchoolClass;
use App\Models\Student;
use App\Models\Teacher;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PeopleAndEnrollmentTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
    }

    public function test_atomic_student_teacher_parent_creation_and_parent_linking(): void
    {
        $admin = User::query()->where('email', 'admin@sms.local')->firstOrFail();

        $studentRes = $this->actingAs($admin, 'sanctum')
            ->postJson('/api/v1/students', [
                'username' => 'student2',
                'email' => 'student2@sms.local',
                'password' => 'Password@123',
                'studentCode' => 'STU-2026-002',
                'firstName' => 'Bopha',
                'lastName' => 'Keo',
                'khmerName' => 'កែវ បុប្ផា',
                'gender' => 'FEMALE',
                'dateOfBirth' => '2009-08-20',
                'phone' => '012333444',
            ])
            ->assertStatus(201)
            ->assertJsonPath('data.studentCode', 'STU-2026-002');

        $teacherRes = $this->actingAs($admin, 'sanctum')
            ->postJson('/api/v1/teachers', [
                'username' => 'teacher2',
                'email' => 'teacher2@sms.local',
                'password' => 'Password@123',
                'teacherCode' => 'TCH-2026-002',
                'firstName' => 'Rith',
                'lastName' => 'Meas',
                'khmerName' => 'មាស រិទ្ធ',
                'gender' => 'MALE',
                'specialization' => 'Physics',
            ])
            ->assertStatus(201)
            ->assertJsonPath('data.teacherCode', 'TCH-2026-002');

        $parentRes = $this->actingAs($admin, 'sanctum')
            ->postJson('/api/v1/parents', [
                'username' => 'parent2',
                'email' => 'parent2@sms.local',
                'password' => 'Password@123',
                'firstName' => 'Srey',
                'lastName' => 'Keo',
                'khmerName' => 'កែវ ស្រី',
                'phone' => '012555666',
                'occupation' => 'Teacher',
            ])
            ->assertStatus(201);

        $studentId = $studentRes->json('data.id');
        $teacherId = $teacherRes->json('data.id');
        $parentId = $parentRes->json('data.id');

        // Link parent to student
        $this->actingAs($admin, 'sanctum')
            ->postJson("/api/v1/students/{$studentId}/parents", [
                'parentId' => $parentId,
                'relationship' => 'MOTHER',
                'isPrimary' => true,
            ])
            ->assertStatus(201)
            ->assertJsonPath('data.relationship', 'MOTHER');

        // Duplicate link rejected with 409 CONFLICT
        $this->actingAs($admin, 'sanctum')
            ->postJson("/api/v1/students/{$studentId}/parents", [
                'parentId' => $parentId,
                'relationship' => 'MOTHER',
            ])
            ->assertStatus(409)
            ->assertJsonPath('error.code', 'CONFLICT');

        // Unlink parent
        $this->actingAs($admin, 'sanctum')
            ->deleteJson("/api/v1/students/{$studentId}/parents/{$parentId}")
            ->assertOk();

        // Soft-delete student also soft-deletes user
        $this->actingAs($admin, 'sanctum')
            ->deleteJson("/api/v1/students/{$studentId}")
            ->assertOk();

        $this->assertSoftDeleted('students', ['id' => $studentId]);
        $this->assertSoftDeleted('users', ['email' => 'student2@sms.local']);

        // Soft-delete teacher
        $this->actingAs($admin, 'sanctum')
            ->deleteJson("/api/v1/teachers/{$teacherId}")
            ->assertOk();
        $this->assertSoftDeleted('teachers', ['id' => $teacherId]);
    }

    public function test_row_level_isolation_for_student_parent_and_teacher(): void
    {
        $admin = User::query()->where('email', 'admin@sms.local')->firstOrFail();
        $student1User = User::query()->where('email', 'student@sms.local')->firstOrFail();
        $parent1User = User::query()->where('email', 'parent@sms.local')->firstOrFail();
        $teacher1User = User::query()->where('email', 'teacher@sms.local')->firstOrFail();

        $student1 = Student::query()->where('user_id', $student1User->id)->firstOrFail();
        $parent1 = ParentProfile::query()->where('user_id', $parent1User->id)->firstOrFail();

        // Create second unlinked student
        $student2Res = $this->actingAs($admin, 'sanctum')->postJson('/api/v1/students', [
            'username' => 'student_other',
            'email' => 'other@sms.local',
            'password' => 'Password@123',
            'studentCode' => 'STU-2026-999',
            'firstName' => 'Other',
            'lastName' => 'Kid',
            'gender' => 'MALE',
            'dateOfBirth' => '2010-01-01',
        ]);
        $student2Id = $student2Res->json('data.id');

        // Student1 can view own profile, 403 on Student2
        $this->actingAs($student1User, 'sanctum')->getJson("/api/v1/students/{$student1->id}")->assertOk();
        $this->actingAs($student1User, 'sanctum')->getJson("/api/v1/students/{$student2Id}")->assertStatus(403);

        // Parent1 can view linked Student1, 403 on unlinked Student2
        $this->actingAs($parent1User, 'sanctum')->getJson("/api/v1/students/{$student1->id}")->assertOk();
        $this->actingAs($parent1User, 'sanctum')->getJson("/api/v1/students/{$student2Id}")->assertStatus(403);

        // Parent1 can update own phone/address
        $this->actingAs($parent1User, 'sanctum')
            ->patchJson("/api/v1/parents/{$parent1->id}", ['phone' => '099888777'])
            ->assertOk()
            ->assertJsonPath('data.phone', '099888777');

        // Teacher viewing another teacher omits sensitive email/phone/address
        $teacher2Res = $this->actingAs($admin, 'sanctum')->postJson('/api/v1/teachers', [
            'username' => 'teacher_other',
            'email' => 'tother@sms.local',
            'password' => 'Password@123',
            'teacherCode' => 'TCH-2026-999',
            'firstName' => 'Nita',
            'lastName' => 'Chhim',
            'gender' => 'FEMALE',
            'address' => 'Secret Street 123',
        ]);
        $teacher2Id = $teacher2Res->json('data.id');

        $viewRes = $this->actingAs($teacher1User, 'sanctum')->getJson("/api/v1/teachers/{$teacher2Id}");
        $viewRes->assertOk()
            ->assertJsonMissingPath('data.address')
            ->assertJsonMissingPath('data.user.email')
            ->assertJsonMissingPath('data.user.phone');
    }

    public function test_enrollment_enforces_capacity_prevents_duplicates_and_supports_bulk(): void
    {
        $admin = User::query()->where('email', 'admin@sms.local')->firstOrFail();
        $year = AcademicYear::query()->where('name', '2026-2027')->firstOrFail();
        $teacher = Teacher::query()->firstOrFail();

        $smallClass = SchoolClass::query()->create([
            'academic_year_id' => $year->id,
            'homeroom_teacher_id' => $teacher->id,
            'code' => '12S',
            'name' => 'ថ្នាក់ពិសេស ១២ S',
            'grade_level' => '12',
            'capacity' => 2,
        ]);

        $s1 = Student::query()->firstOrFail();
        $s2Id = $this->actingAs($admin, 'sanctum')->postJson('/api/v1/students', [
            'username' => 's_cap_2',
            'email' => 'scap2@sms.local',
            'password' => 'Password@123',
            'studentCode' => 'STU-CAP-2',
            'firstName' => 'Two',
            'lastName' => 'Student',
            'gender' => 'FEMALE',
            'dateOfBirth' => '2009-02-02',
        ])->json('data.id');

        $s3Id = $this->actingAs($admin, 'sanctum')->postJson('/api/v1/students', [
            'username' => 's_cap_3',
            'email' => 'scap3@sms.local',
            'password' => 'Password@123',
            'studentCode' => 'STU-CAP-3',
            'firstName' => 'Three',
            'lastName' => 'Student',
            'gender' => 'MALE',
            'dateOfBirth' => '2009-03-03',
        ])->json('data.id');

        // Enroll s1
        $e1 = $this->actingAs($admin, 'sanctum')->postJson('/api/v1/enrollments', [
            'studentId' => $s1->id,
            'classId' => $smallClass->id,
            'academicYearId' => $year->id,
            'rollNumber' => '01',
        ])->assertStatus(201);

        // Duplicate enrollment fails with 409 CONFLICT
        $this->actingAs($admin, 'sanctum')->postJson('/api/v1/enrollments', [
            'studentId' => $s1->id,
            'classId' => $smallClass->id,
            'academicYearId' => $year->id,
        ])->assertStatus(409)->assertJsonPath('error.code', 'CONFLICT');

        // Bulk enroll [s2, s3] exceeds capacity (1 + 2 > 2) -> fails with 400
        $this->actingAs($admin, 'sanctum')->postJson('/api/v1/enrollments/bulk', [
            'classId' => $smallClass->id,
            'academicYearId' => $year->id,
            'studentIds' => [$s2Id, $s3Id],
        ])->assertStatus(400)->assertJsonPath('error.code', 'BUSINESS_RULE_VIOLATION');

        // Enroll s2 -> now class is full (2/2)
        $this->actingAs($admin, 'sanctum')->postJson('/api/v1/enrollments', [
            'studentId' => $s2Id,
            'classId' => $smallClass->id,
            'academicYearId' => $year->id,
            'rollNumber' => '02',
        ])->assertStatus(201);

        // Enroll s3 -> rejected 400 because class is full
        $this->actingAs($admin, 'sanctum')->postJson('/api/v1/enrollments', [
            'studentId' => $s3Id,
            'classId' => $smallClass->id,
            'academicYearId' => $year->id,
        ])->assertStatus(400)->assertJsonPath('error.code', 'BUSINESS_RULE_VIOLATION');

        // Mark s1 DROPPED -> frees 1 seat, so s3 can enroll
        $e1Id = $e1->json('data.id');
        $this->actingAs($admin, 'sanctum')->patchJson("/api/v1/enrollments/{$e1Id}", [
            'status' => EnrollmentStatus::DROPPED->value,
        ])->assertOk()->assertJsonPath('data.status', 'DROPPED');

        $this->actingAs($admin, 'sanctum')->postJson('/api/v1/enrollments', [
            'studentId' => $s3Id,
            'classId' => $smallClass->id,
            'academicYearId' => $year->id,
        ])->assertStatus(201);

        // Bulk enroll into larger 12A class works
        $class12A = SchoolClass::query()->where('code', '12A')->firstOrFail();
        $this->actingAs($admin, 'sanctum')->postJson('/api/v1/enrollments/bulk', [
            'classId' => $class12A->id,
            'academicYearId' => $year->id,
            'studentIds' => [$s1->id, $s2Id],
        ])->assertStatus(201)->assertJsonCount(2, 'data');

        // Soft-delete unused enrollment works
        $this->actingAs($admin, 'sanctum')->deleteJson("/api/v1/enrollments/{$e1Id}")->assertOk();
        $this->assertSoftDeleted('enrollments', ['id' => $e1Id]);
    }
}
