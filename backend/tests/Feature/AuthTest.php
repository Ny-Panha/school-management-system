<?php

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Enums\UserStatus;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class AuthTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
    }

    public function test_health_endpoint_returns_connected_database_status(): void
    {
        $response = $this->getJson('/api/v1/health');

        $response->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.status', 'ok')
            ->assertJsonPath('data.database', 'connected');
    }

    public function test_seeder_is_idempotent_across_repeated_runs(): void
    {
        $this->seed(DatabaseSeeder::class);

        $this->assertDatabaseCount('users', 4);
        $this->assertDatabaseCount('students', 1);
        $this->assertDatabaseCount('teachers', 1);
        $this->assertDatabaseCount('parents', 1);
        $this->assertDatabaseCount('student_parents', 1);
        $this->assertDatabaseCount('academic_years', 1);
        $this->assertDatabaseCount('classes', 1);
        $this->assertDatabaseCount('subjects', 3);
    }

    public function test_seeder_restores_soft_deleted_users_and_profiles_without_unique_collision(): void
    {
        $studentUser = User::query()->where('email', 'student@sms.local')->firstOrFail();
        $studentUser->student()->firstOrFail()->delete();
        $studentUser->delete();

        $teacherUser = User::query()->where('email', 'teacher@sms.local')->firstOrFail();
        $teacherUser->teacher()->firstOrFail()->delete();
        $teacherUser->delete();

        $parentUser = User::query()->where('email', 'parent@sms.local')->firstOrFail();
        $parentUser->parentProfile()->firstOrFail()->delete();
        $parentUser->delete();

        $this->seed(DatabaseSeeder::class);

        $this->assertDatabaseCount('users', 4);
        $this->assertDatabaseCount('students', 1);
        $this->assertDatabaseCount('teachers', 1);
        $this->assertDatabaseCount('parents', 1);
        $this->assertNull(User::query()->where('email', 'student@sms.local')->firstOrFail()->deleted_at);
        $this->assertNull(User::query()->where('email', 'student@sms.local')->firstOrFail()->student->deleted_at);
    }

    public function test_api_login_works_with_email_or_username_and_returns_sanctum_token(): void
    {
        $adminPassword = (string) env('SEED_ADMIN_PASSWORD', 'Admin@123456');

        $byEmail = $this->postJson('/api/v1/auth/login', [
            'identifier' => 'ADMIN@SMS.LOCAL',
            'password' => $adminPassword,
            'deviceName' => 'pixel-8',
        ]);

        $byEmail->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.tokenType', 'Bearer')
            ->assertJsonPath('data.user.username', 'admin')
            ->assertJsonPath('data.user.role', 'ADMIN')
            ->assertJsonMissingPath('data.user.password_hash');

        $this->assertIsString($byEmail->json('data.token'));

        $demoPassword = (string) env('SEED_DEMO_PASSWORD', 'Password@123');
        $byUsername = $this->postJson('/api/v1/auth/login', [
            'identifier' => 'student1',
            'password' => $demoPassword,
        ]);

        $byUsername->assertOk()
            ->assertJsonPath('data.user.role', 'STUDENT')
            ->assertJsonPath('data.user.profile.studentCode', 'STU-2026-001');
    }

    public function test_api_login_rejects_invalid_credentials_validation_errors_and_suspended_users(): void
    {
        $missing = $this->postJson('/api/v1/auth/login', []);
        $missing->assertStatus(400)
            ->assertJsonPath('success', false)
            ->assertJsonPath('error.code', 'VALIDATION_ERROR');

        $wrong = $this->postJson('/api/v1/auth/login', [
            'identifier' => 'admin@sms.local',
            'password' => 'WrongPassword!',
        ]);
        $wrong->assertStatus(401)
            ->assertJsonPath('success', false)
            ->assertJsonPath('error.code', 'UNAUTHORIZED');

        User::query()->create([
            'username' => 'suspended1',
            'email' => 'suspended@sms.local',
            'password_hash' => Hash::make('Password@123'),
            'full_name' => 'Suspended User',
            'role' => UserRole::STUDENT,
            'status' => UserStatus::SUSPENDED,
        ]);

        $suspended = $this->postJson('/api/v1/auth/login', [
            'identifier' => 'suspended@sms.local',
            'password' => 'Password@123',
        ]);

        $suspended->assertStatus(403)
            ->assertJsonPath('success', false)
            ->assertJsonPath('error.code', 'FORBIDDEN');
    }

    public function test_api_me_requires_token_and_returns_parent_children(): void
    {
        $this->getJson('/api/v1/auth/me')
            ->assertStatus(401)
            ->assertJsonPath('error.code', 'UNAUTHORIZED');

        $demoPassword = (string) env('SEED_DEMO_PASSWORD', 'Password@123');
        $login = $this->postJson('/api/v1/auth/login', [
            'identifier' => 'parent@sms.local',
            'password' => $demoPassword,
        ]);

        $token = $login->json('data.token');

        $me = $this->withToken($token)->getJson('/api/v1/auth/me');

        $me->assertOk()
            ->assertJsonPath('data.role', 'PARENT')
            ->assertJsonCount(1, 'data.profile.children')
            ->assertJsonPath('data.profile.children.0.studentCode', 'STU-2026-001')
            ->assertJsonPath('data.profile.children.0.relationship', 'FATHER');
    }

    public function test_api_logout_revokes_current_sanctum_token(): void
    {
        $demoPassword = (string) env('SEED_DEMO_PASSWORD', 'Password@123');
        $login = $this->postJson('/api/v1/auth/login', [
            'identifier' => 'teacher@sms.local',
            'password' => $demoPassword,
        ]);

        $token = $login->json('data.token');
        $this->assertDatabaseCount('personal_access_tokens', 1);

        $this->withToken($token)
            ->postJson('/api/v1/auth/logout')
            ->assertOk()
            ->assertJsonPath('success', true);

        $this->assertDatabaseCount('personal_access_tokens', 0);

        $this->app['auth']->forgetGuards();

        $this->withToken($token)
            ->getJson('/api/v1/auth/me')
            ->assertStatus(401);
    }

    public function test_api_blocks_user_suspended_after_token_issuance(): void
    {
        $demoPassword = (string) env('SEED_DEMO_PASSWORD', 'Password@123');
        $login = $this->postJson('/api/v1/auth/login', [
            'identifier' => 'student@sms.local',
            'password' => $demoPassword,
        ]);

        $token = $login->json('data.token');

        User::query()
            ->where('email', 'student@sms.local')
            ->update(['status' => UserStatus::INACTIVE->value]);

        $this->app['auth']->forgetGuards();

        $this->withToken($token)
            ->getJson('/api/v1/auth/me')
            ->assertStatus(401)
            ->assertJsonPath('error.code', 'UNAUTHORIZED');

        $this->assertDatabaseCount('personal_access_tokens', 0);
    }

    public function test_api_rbac_role_middleware_allows_admin_and_rejects_non_admin_with_403(): void
    {
        $adminPassword = (string) env('SEED_ADMIN_PASSWORD', 'Admin@123456');
        $demoPassword = (string) env('SEED_DEMO_PASSWORD', 'Password@123');

        $adminToken = $this->postJson('/api/v1/auth/login', [
            'identifier' => 'admin@sms.local',
            'password' => $adminPassword,
        ])->json('data.token');

        $teacherToken = $this->postJson('/api/v1/auth/login', [
            'identifier' => 'teacher@sms.local',
            'password' => $demoPassword,
        ])->json('data.token');

        $this->withToken($adminToken)
            ->getJson('/api/v1/parents')
            ->assertOk()
            ->assertJsonPath('success', true);

        $this->app['auth']->forgetGuards();

        $this->withToken($teacherToken)
            ->getJson('/api/v1/parents')
            ->assertStatus(403)
            ->assertJsonPath('success', false)
            ->assertJsonPath('error.code', 'FORBIDDEN');
    }

    public function test_web_login_and_dashboard_allow_admin_and_teacher_and_reject_student_and_parent_with_403(): void
    {
        $adminPassword = (string) env('SEED_ADMIN_PASSWORD', 'Admin@123456');
        $demoPassword = (string) env('SEED_DEMO_PASSWORD', 'Password@123');

        $this->get('/login')->assertOk()->assertSee('ប្រព័ន្ធគ្រប់គ្រងសាលារៀន');

        $this->post('/login', [
            'identifier' => 'admin@sms.local',
            'password' => $adminPassword,
        ])->assertRedirect(route('dashboard'));

        $this->get('/dashboard')
            ->assertOk()
            ->assertSee('System Administrator')
            ->assertSee('2026-2027');

        $this->post('/logout')->assertRedirect(route('login'));
        $this->assertGuest('web');

        // Teacher can access web portal
        $this->post('/login', [
            'identifier' => 'teacher@sms.local',
            'password' => $demoPassword,
        ])->assertRedirect(route('dashboard'));

        $this->get('/dashboard')->assertOk()->assertSee('Sokha Chan');
        $this->post('/logout')->assertRedirect(route('login'));

        // Student rejected on web login & dashboard with 403
        $this->post('/login', [
            'identifier' => 'student@sms.local',
            'password' => $demoPassword,
        ])->assertStatus(403);
        $this->assertGuest('web');

        $student = User::query()->where('email', 'student@sms.local')->firstOrFail();
        $this->actingAs($student, 'web')
            ->get('/dashboard')
            ->assertStatus(403);

        $parent = User::query()->where('email', 'parent@sms.local')->firstOrFail();
        $this->actingAs($parent, 'web')
            ->get('/dashboard')
            ->assertStatus(403);
    }
}
