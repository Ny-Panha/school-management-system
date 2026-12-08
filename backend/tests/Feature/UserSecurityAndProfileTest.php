<?php

namespace Tests\Feature;

use App\Enums\EnrollmentStatus;
use App\Enums\UserRole;
use App\Enums\UserStatus;
use App\Models\AcademicYear;
use App\Models\Enrollment;
use App\Models\SchoolClass;
use App\Models\Student;
use App\Models\Teacher;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class UserSecurityAndProfileTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    private AcademicYear $year;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = User::query()->create([
            'username' => 'admin_test',
            'email' => 'admin@sms.local',
            'password_hash' => Hash::make('Admin@123456'),
            'full_name' => 'System Administrator',
            'role' => UserRole::ADMIN,
            'status' => UserStatus::ACTIVE,
        ]);

        $this->year = AcademicYear::query()->create([
            'name' => '2026-2027',
            'start_date' => '2026-10-01',
            'end_date' => '2027-07-31',
            'is_current' => true,
        ]);
    }

    public function test_change_password_api_updates_password_and_revokes_other_tokens(): void
    {
        $user = User::query()->create([
            'username' => 'stu_sec',
            'email' => 'stusec@sms.local',
            'password_hash' => Hash::make('OldPass@123'),
            'full_name' => 'Student Security',
            'role' => UserRole::STUDENT,
            'status' => UserStatus::ACTIVE,
        ]);

        $tokenA = $user->createToken('device-a')->plainTextToken;
        $tokenB = $user->createToken('device-b')->plainTextToken;

        // Wrong current password rejected
        $this->withToken($tokenA)
            ->postJson('/api/v1/auth/change-password', [
                'current_password' => 'WrongPass@123',
                'new_password' => 'NewPass@1234',
                'new_password_confirmation' => 'NewPass@1234',
            ])
            ->assertStatus(422)
            ->assertJsonPath('error.code', 'VALIDATION_ERROR');

        // Valid change password keeps tokenA and revokes tokenB
        $this->withToken($tokenA)
            ->postJson('/api/v1/auth/change-password', [
                'current_password' => 'OldPass@123',
                'new_password' => 'NewPass@1234',
                'new_password_confirmation' => 'NewPass@1234',
            ])
            ->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.revokedOtherTokens', 1);

        $this->assertTrue(Hash::check('NewPass@1234', $user->fresh()->password_hash));

        // Current token still works
        $this->app['auth']->forgetGuards();
        $this->withToken($tokenA)->getJson('/api/v1/auth/me')->assertOk();

        // Other token is revoked
        $this->app['auth']->forgetGuards();
        $this->withToken($tokenB)->getJson('/api/v1/auth/me')->assertStatus(401);
    }

    public function test_admin_can_list_users_reset_password_and_suspend_or_activate_accounts(): void
    {
        $admin = $this->admin;
        $adminToken = $admin->createToken('admin-web')->plainTextToken;

        $target = User::query()->create([
            'username' => 'teacher_sec',
            'email' => 'teachersec@sms.local',
            'password_hash' => Hash::make('Initial@123'),
            'full_name' => 'Teacher Security',
            'role' => UserRole::TEACHER,
            'status' => UserStatus::ACTIVE,
        ]);
        $targetToken = $target->createToken('teacher-phone')->plainTextToken;

        // Non-admin rejected
        $this->withToken($targetToken)
            ->getJson('/api/v1/users')
            ->assertStatus(403);

        // Admin lists users
        $this->app['auth']->forgetGuards();
        $this->withToken($adminToken)
            ->getJson('/api/v1/users?role=TEACHER')
            ->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonFragment(['username' => 'teacher_sec']);

        // Admin resets target password & revokes their tokens
        $this->app['auth']->forgetGuards();
        $this->withToken($adminToken)
            ->postJson("/api/v1/users/{$target->id}/reset-password", [
                'new_password' => 'ResetPass@999',
            ])
            ->assertOk()
            ->assertJsonPath('data.revokedTokens', 1);

        $this->assertTrue(Hash::check('ResetPass@999', $target->fresh()->password_hash));

        $this->app['auth']->forgetGuards();
        $this->withToken($targetToken)->getJson('/api/v1/auth/me')->assertStatus(401);

        // Admin cannot suspend self
        $this->app['auth']->forgetGuards();
        $this->withToken($adminToken)
            ->patchJson("/api/v1/users/{$admin->id}/status", ['status' => 'SUSPENDED'])
            ->assertStatus(400)
            ->assertJsonPath('error.code', 'BUSINESS_RULE_VIOLATION');

        // Admin suspends target, then activates again
        $newTargetToken = $target->createToken('teacher-phone-2')->plainTextToken;

        $this->app['auth']->forgetGuards();
        $this->withToken($adminToken)
            ->patchJson("/api/v1/users/{$target->id}/status", ['status' => 'SUSPENDED'])
            ->assertOk()
            ->assertJsonPath('data.status', 'SUSPENDED');

        $this->app['auth']->forgetGuards();
        $this->withToken($newTargetToken)->getJson('/api/v1/auth/me')->assertStatus(401);

        $this->app['auth']->forgetGuards();
        $this->withToken($adminToken)
            ->patchJson("/api/v1/users/{$target->id}/status", ['status' => 'ACTIVE'])
            ->assertOk()
            ->assertJsonPath('data.status', 'ACTIVE');
    }

    public function test_auth_me_includes_student_current_class_and_homeroom_teacher(): void
    {
        $year = $this->year;

        $teacherUser = User::query()->create([
            'username' => 'homeroom1',
            'email' => 'homeroom1@sms.local',
            'password_hash' => Hash::make('Password@123'),
            'full_name' => 'Sokha Chan',
            'phone' => '012345678',
            'role' => UserRole::TEACHER,
            'status' => UserStatus::ACTIVE,
        ]);
        $teacher = Teacher::query()->create([
            'user_id' => $teacherUser->id,
            'teacher_code' => 'TCH-HR-01',
            'first_name' => 'Sokha',
            'last_name' => 'Chan',
            'khmer_name' => 'ចាន់ សុខា',
            'gender' => 'FEMALE',
            'hire_date' => '2024-01-01',
        ]);

        $schoolClass = SchoolClass::query()->create([
            'academic_year_id' => $year->id,
            'homeroom_teacher_id' => $teacher->id,
            'code' => '10A',
            'name' => 'ថ្នាក់ទី ១០ A',
            'grade_level' => '10',
            'room' => 'B-201',
            'capacity' => 35,
        ]);

        $studentUser = User::query()->create([
            'username' => 'stu_profile',
            'email' => 'stuprofile@sms.local',
            'password_hash' => Hash::make('Password@123'),
            'full_name' => 'Dara Sok',
            'role' => UserRole::STUDENT,
            'status' => UserStatus::ACTIVE,
        ]);
        $student = Student::query()->create([
            'user_id' => $studentUser->id,
            'student_code' => 'STU-2026-099',
            'first_name' => 'Dara',
            'last_name' => 'Sok',
            'khmer_name' => 'សុខ ដារ៉ា',
            'gender' => 'MALE',
            'date_of_birth' => '2010-05-10',
            'admission_date' => '2026-10-01',
        ]);

        Enrollment::query()->create([
            'student_id' => $student->id,
            'class_id' => $schoolClass->id,
            'academic_year_id' => $year->id,
            'roll_number' => '07',
            'enrolled_at' => '2026-10-01',
            'status' => EnrollmentStatus::ACTIVE,
        ]);

        $token = $studentUser->createToken('mobile')->plainTextToken;

        $this->withToken($token)
            ->getJson('/api/v1/auth/me')
            ->assertOk()
            ->assertJsonPath('data.profile.studentCode', 'STU-2026-099')
            ->assertJsonPath('data.profile.currentClass.code', '10A')
            ->assertJsonPath('data.profile.currentClass.homeroomTeacherName', 'ចាន់ សុខា')
            ->assertJsonPath('data.profile.currentClass.homeroomTeacherPhone', '012345678')
            ->assertJsonPath('data.profile.currentClass.rollNumber', '07');
    }

    public function test_web_change_password_and_admin_users_pages_work(): void
    {
        $admin = $this->admin;
        $adminPassword = 'Admin@123456';

        $this->actingAs($admin, 'web')
            ->get('/account/password')
            ->assertOk()
            ->assertSee('ប្តូរពាក្យសម្ងាត់');

        $this->actingAs($admin, 'web')
            ->post('/account/password', [
                'current_password' => $adminPassword,
                'new_password' => 'AdminNew@1234',
                'new_password_confirmation' => 'AdminNew@1234',
            ])
            ->assertRedirect();

        $this->assertTrue(Hash::check('AdminNew@1234', $admin->fresh()->password_hash));

        $target = User::query()->create([
            'username' => 'web_target',
            'email' => 'webtarget@sms.local',
            'password_hash' => Hash::make('Password@123'),
            'full_name' => 'Web Target User',
            'role' => UserRole::TEACHER,
            'status' => UserStatus::ACTIVE,
        ]);

        $this->actingAs($admin->fresh(), 'web')
            ->get('/admin/users')
            ->assertOk()
            ->assertSee('Web Target User');

        $this->actingAs($admin->fresh(), 'web')
            ->patch("/admin/users/{$target->id}/status", ['status' => 'SUSPENDED'])
            ->assertRedirect();

        $this->assertSame(UserStatus::SUSPENDED, $target->fresh()->status);

        $this->actingAs($admin->fresh(), 'web')
            ->post("/admin/users/{$target->id}/reset-password", ['new_password' => 'ResetWeb@123'])
            ->assertRedirect();

        $this->assertTrue(Hash::check('ResetWeb@123', $target->fresh()->password_hash));
    }
}
