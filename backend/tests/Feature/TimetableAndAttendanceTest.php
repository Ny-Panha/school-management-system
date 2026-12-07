<?php

namespace Tests\Feature;

use App\Enums\AttendanceStatus;
use App\Enums\EnrollmentStatus;
use App\Enums\GenderType;
use App\Enums\NotificationType;
use App\Enums\UserRole;
use App\Enums\UserStatus;
use App\Models\AcademicYear;
use App\Models\Enrollment;
use App\Models\Schedule;
use App\Models\SchoolClass;
use App\Models\SmsNotification;
use App\Models\Student;
use App\Models\Subject;
use App\Models\Teacher;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class TimetableAndAttendanceTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
    }

    public function test_schedule_crud_overlap_detection_and_rbac(): void
    {
        $admin = User::query()->where('email', 'admin@sms.local')->firstOrFail();
        $teacherUser = User::query()->where('email', 'teacher@sms.local')->firstOrFail();
        $studentUser = User::query()->where('email', 'student@sms.local')->firstOrFail();

        $year = AcademicYear::query()->where('name', '2026-2027')->firstOrFail();
        $classA = SchoolClass::query()->where('code', '12A')->firstOrFail();
        $teacher1 = Teacher::query()->where('user_id', $teacherUser->id)->firstOrFail();
        $math = Subject::query()->where('code', 'MATH-12')->firstOrFail();
        $khmer = Subject::query()->where('code', 'KHM-12')->firstOrFail();

        // Create second teacher & second class for overlap checks
        $t2User = User::query()->create([
            'username' => 'teacher2',
            'email' => 'teacher2@sms.local',
            'password_hash' => Hash::make('Password@123'),
            'full_name' => 'Second Teacher',
            'role' => UserRole::TEACHER,
            'status' => UserStatus::ACTIVE,
        ]);
        $teacher2 = Teacher::query()->create([
            'user_id' => $t2User->id,
            'teacher_code' => 'TCH-2026-002',
            'first_name' => 'Second',
            'last_name' => 'Teacher',
            'gender' => GenderType::MALE,
            'hire_date' => '2024-09-01',
        ]);

        $classB = SchoolClass::query()->create([
            'academic_year_id' => $year->id,
            'homeroom_teacher_id' => $teacher2->id,
            'code' => '12B',
            'name' => 'ថ្នាក់ទី ១២ B',
            'grade_level' => '12',
            'section' => 'B',
            'room' => 'B-202',
            'capacity' => 40,
        ]);

        // 1. Admin creates schedule successfully
        $createRes = $this->actingAs($admin, 'sanctum')
            ->postJson('/api/v1/schedules', [
                'classId' => $classA->id,
                'subjectId' => $math->id,
                'teacherId' => $teacher1->id,
                'dayOfWeek' => 1,
                'startTime' => '07:30',
                'endTime' => '09:00',
                'room' => 'B-201',
            ])
            ->assertStatus(201)
            ->assertJsonPath('data.dayOfWeek', 1);

        $scheduleId = $createRes->json('data.id');

        // 2. Same class overlapping slot must fail with 422 SCHEDULE_CONFLICT
        $this->actingAs($admin, 'sanctum')
            ->postJson('/api/v1/schedules', [
                'classId' => $classA->id,
                'subjectId' => $khmer->id,
                'teacherId' => $teacher2->id,
                'dayOfWeek' => 1,
                'startTime' => '08:00',
                'endTime' => '09:30',
                'room' => 'B-209',
            ])
            ->assertStatus(422)
            ->assertJsonPath('error.code', 'SCHEDULE_CONFLICT');

        // 3. Same teacher in another class at overlapping time must fail with 422 SCHEDULE_CONFLICT
        $this->actingAs($admin, 'sanctum')
            ->postJson('/api/v1/schedules', [
                'classId' => $classB->id,
                'subjectId' => $math->id,
                'teacherId' => $teacher1->id,
                'dayOfWeek' => 1,
                'startTime' => '08:30',
                'endTime' => '10:00',
                'room' => 'B-202',
            ])
            ->assertStatus(422)
            ->assertJsonPath('error.code', 'SCHEDULE_CONFLICT');

        // 4. Non-overlapping adjacent slot succeeds
        $this->actingAs($admin, 'sanctum')
            ->postJson('/api/v1/schedules', [
                'classId' => $classA->id,
                'subjectId' => $khmer->id,
                'teacherId' => $teacher2->id,
                'dayOfWeek' => 1,
                'startTime' => '09:00',
                'endTime' => '10:30',
                'room' => 'B-201',
            ])
            ->assertStatus(201);

        // 5. Teacher & Student cannot mutate schedules
        $this->actingAs($teacherUser, 'sanctum')
            ->postJson('/api/v1/schedules', [
                'classId' => $classB->id,
                'subjectId' => $math->id,
                'teacherId' => $teacher2->id,
                'dayOfWeek' => 2,
                'startTime' => '07:30',
                'endTime' => '09:00',
            ])
            ->assertStatus(403);

        $this->actingAs($studentUser, 'sanctum')
            ->deleteJson("/api/v1/schedules/{$scheduleId}")
            ->assertStatus(403);
    }

    public function test_batch_attendance_upsert_notifications_scoping_and_web_pages(): void
    {
        $admin = User::query()->where('email', 'admin@sms.local')->firstOrFail();
        $teacherUser = User::query()->where('email', 'teacher@sms.local')->firstOrFail();
        $studentUser = User::query()->where('email', 'student@sms.local')->firstOrFail();
        $parentUser = User::query()->where('email', 'parent@sms.local')->firstOrFail();

        $year = AcademicYear::query()->where('name', '2026-2027')->firstOrFail();
        $classA = SchoolClass::query()->where('code', '12A')->firstOrFail();
        $student1 = Student::query()->where('user_id', $studentUser->id)->firstOrFail();
        $teacher1 = Teacher::query()->where('user_id', $teacherUser->id)->firstOrFail();
        $math = Subject::query()->where('code', 'MATH-12')->firstOrFail();

        $schedule = Schedule::query()->create([
            'class_id' => $classA->id,
            'subject_id' => $math->id,
            'teacher_id' => $teacher1->id,
            'day_of_week' => 1,
            'start_time' => '07:30:00',
            'end_time' => '09:00:00',
            'room' => 'B-201',
        ]);

        // Second student in same class
        $s2User = User::query()->create([
            'username' => 'student2',
            'email' => 'student2@sms.local',
            'password_hash' => Hash::make('Password@123'),
            'full_name' => 'Student Two',
            'role' => UserRole::STUDENT,
            'status' => UserStatus::ACTIVE,
        ]);
        $student2 = Student::query()->create([
            'user_id' => $s2User->id,
            'student_code' => 'STU-2026-002',
            'first_name' => 'Two',
            'last_name' => 'Student',
            'gender' => GenderType::FEMALE,
            'date_of_birth' => '2009-09-09',
            'admission_date' => '2026-10-01',
        ]);

        // Unrelated teacher
        $otherTeacherUser = User::query()->create([
            'username' => 'teacher_other',
            'email' => 'otherteacher@sms.local',
            'password_hash' => Hash::make('Password@123'),
            'full_name' => 'Other Teacher',
            'role' => UserRole::TEACHER,
            'status' => UserStatus::ACTIVE,
        ]);
        Teacher::query()->create([
            'user_id' => $otherTeacherUser->id,
            'teacher_code' => 'TCH-2026-009',
            'first_name' => 'Other',
            'last_name' => 'Teacher',
            'gender' => GenderType::MALE,
            'hire_date' => '2024-09-01',
        ]);

        $enrollment1 = Enrollment::query()->create([
            'student_id' => $student1->id,
            'class_id' => $classA->id,
            'academic_year_id' => $year->id,
            'roll_number' => '01',
            'enrolled_at' => '2026-10-01',
            'status' => EnrollmentStatus::ACTIVE,
        ]);
        $enrollment2 = Enrollment::query()->create([
            'student_id' => $student2->id,
            'class_id' => $classA->id,
            'academic_year_id' => $year->id,
            'roll_number' => '02',
            'enrolled_at' => '2026-10-01',
            'status' => EnrollmentStatus::ACTIVE,
        ]);

        $today = now('Asia/Phnom_Penh')->toDateString();

        // Teacher fetches roster
        $this->actingAs($teacherUser, 'sanctum')
            ->getJson("/api/v1/attendances/roster?class_id={$classA->id}&date={$today}&schedule_id={$schedule->id}")
            ->assertStatus(200)
            ->assertJsonCount(2, 'data.records');

        // Unassigned teacher is blocked (403)
        $this->actingAs($otherTeacherUser, 'sanctum')
            ->postJson('/api/v1/attendances/batch', [
                'classId' => $classA->id,
                'scheduleId' => $schedule->id,
                'attendanceDate' => $today,
                'records' => [
                    ['enrollmentId' => $enrollment1->id, 'status' => AttendanceStatus::PRESENT->value],
                ],
            ])
            ->assertStatus(403);

        // Homeroom/subject teacher submits batch attendance (student1 ABSENT, student2 PRESENT)
        $this->actingAs($teacherUser, 'sanctum')
            ->postJson('/api/v1/attendances/batch', [
                'classId' => $classA->id,
                'scheduleId' => $schedule->id,
                'attendanceDate' => $today,
                'records' => [
                    ['enrollmentId' => $enrollment1->id, 'status' => AttendanceStatus::ABSENT->value, 'note' => 'ឈឺ'],
                    ['enrollmentId' => $enrollment2->id, 'status' => AttendanceStatus::PRESENT->value],
                ],
            ])
            ->assertStatus(201)
            ->assertJsonCount(2, 'data');

        // Auto notification sent to student1 and parent, NOT to student2
        $this->assertDatabaseHas('notifications', [
            'recipient_user_id' => $studentUser->id,
            'type' => NotificationType::ATTENDANCE->value,
        ]);
        $this->assertDatabaseHas('notifications', [
            'recipient_user_id' => $parentUser->id,
            'type' => NotificationType::ATTENDANCE->value,
        ]);
        $this->assertSame(0, SmsNotification::query()->where('recipient_user_id', $s2User->id)->count());

        // Re-submit same batch with updated status (idempotent upsert, still 2 rows total)
        $this->actingAs($teacherUser, 'sanctum')
            ->postJson('/api/v1/attendances/bulk', [
                'classId' => $classA->id,
                'scheduleId' => $schedule->id,
                'attendanceDate' => $today,
                'records' => [
                    ['enrollmentId' => $enrollment1->id, 'status' => AttendanceStatus::LATE->value],
                    ['enrollmentId' => $enrollment2->id, 'status' => AttendanceStatus::PRESENT->value],
                ],
            ])
            ->assertStatus(201);

        $this->assertDatabaseCount('attendances', 2);

        // Student & Parent can view summary; unrelated student gets 403
        $this->actingAs($parentUser, 'sanctum')
            ->getJson("/api/v1/students/{$student1->id}/attendance-summary")
            ->assertStatus(200)
            ->assertJsonPath('data.total', 1)
            ->assertJsonPath('data.late', 1);

        $this->actingAs($s2User, 'sanctum')
            ->getJson("/api/v1/students/{$student1->id}/attendance-summary")
            ->assertStatus(403);

        // Teacher cannot backdate older than edit window
        $oldDate = now('Asia/Phnom_Penh')->subDays(20)->toDateString();
        $this->actingAs($teacherUser, 'sanctum')
            ->postJson('/api/v1/attendances/batch', [
                'classId' => $classA->id,
                'scheduleId' => $schedule->id,
                'attendanceDate' => $oldDate,
                'records' => [
                    ['enrollmentId' => $enrollment1->id, 'status' => AttendanceStatus::PRESENT->value],
                ],
            ])
            ->assertStatus(400)
            ->assertJsonPath('error.code', 'BUSINESS_RULE_VIOLATION');

        // Web pages load cleanly
        $this->actingAs($admin)->get('/schedules')->assertStatus(200);
        $this->actingAs($teacherUser)->get('/attendance')->assertStatus(200);
        $this->actingAs($studentUser)->post('/attendance/batch', [])->assertStatus(403);
    }
}
