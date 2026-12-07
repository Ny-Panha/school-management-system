<?php

namespace Tests\Feature;

use App\Enums\CurrencyCode;
use App\Enums\EnrollmentStatus;
use App\Enums\GenderType;
use App\Enums\InvoiceStatus;
use App\Enums\UserRole;
use App\Enums\UserStatus;
use App\Models\AcademicYear;
use App\Models\Enrollment;
use App\Models\Invoice;
use App\Models\SchoolClass;
use App\Models\Student;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class AdminDashboardTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_dashboard_api_and_web_return_live_db_aggregates_and_reject_non_admins(): void
    {
        $admin = User::query()->create([
            'username' => 'admin_dash',
            'email' => 'admin_dash@test.local',
            'password_hash' => Hash::make('Admin@123456'),
            'full_name' => 'Test Admin',
            'role' => UserRole::ADMIN,
            'status' => UserStatus::ACTIVE,
        ]);

        $studentUser = User::query()->create([
            'username' => 'student_dash',
            'email' => 'student_dash@test.local',
            'password_hash' => Hash::make('Password@123'),
            'full_name' => 'Test Student',
            'role' => UserRole::STUDENT,
            'status' => UserStatus::ACTIVE,
        ]);

        $teacherUser = User::query()->create([
            'username' => 'teacher_dash',
            'email' => 'teacher_dash@test.local',
            'password_hash' => Hash::make('Password@123'),
            'full_name' => 'Test Teacher',
            'role' => UserRole::TEACHER,
            'status' => UserStatus::ACTIVE,
        ]);

        $parentUser = User::query()->create([
            'username' => 'parent_dash',
            'email' => 'parent_dash@test.local',
            'password_hash' => Hash::make('Password@123'),
            'full_name' => 'Test Parent',
            'role' => UserRole::PARENT,
            'status' => UserStatus::ACTIVE,
        ]);

        $year = AcademicYear::query()->create([
            'name' => '2026-2027',
            'start_date' => '2026-10-01',
            'end_date' => '2027-07-31',
            'is_current' => true,
        ]);

        $class = SchoolClass::query()->create([
            'academic_year_id' => $year->id,
            'code' => '12A',
            'name' => 'ថ្នាក់ទី ១២ A',
            'grade_level' => '12',
            'section' => 'A',
            'capacity' => 40,
        ]);

        $student = Student::query()->create([
            'user_id' => $studentUser->id,
            'student_code' => 'STU-DASH-001',
            'first_name' => 'Dara',
            'last_name' => 'Sok',
            'khmer_name' => 'សុខ ដារ៉ា',
            'gender' => GenderType::MALE,
            'date_of_birth' => '2009-05-15',
            'admission_date' => '2026-10-01',
        ]);

        Enrollment::query()->create([
            'student_id' => $student->id,
            'class_id' => $class->id,
            'academic_year_id' => $year->id,
            'status' => EnrollmentStatus::ACTIVE,
            'enrolled_at' => '2026-10-01',
        ]);

        Invoice::query()->create([
            'invoice_number' => 'INV-DASH-001',
            'student_id' => $student->id,
            'academic_year_id' => $year->id,
            'title' => 'ថ្លៃសិក្សាឆមាសទី ១',
            'subtotal' => 400.00,
            'discount' => 0.00,
            'total_amount' => 400.00,
            'paid_amount' => 150.00,
            'currency' => CurrencyCode::USD,
            'status' => InvoiceStatus::PARTIAL,
            'issue_date' => '2026-10-01',
            'due_date' => '2026-11-30',
            'created_by' => $admin->id,
        ]);

        // ADMIN succeeds on API
        $this->actingAs($admin, 'sanctum')
            ->getJson('/api/v1/admin/dashboard')
            ->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.academicYear.name', '2026-2027')
            ->assertJsonPath('data.counts.students', 1)
            ->assertJsonPath('data.counts.classes', 1)
            ->assertJsonPath('data.counts.enrollments', 1)
            ->assertJsonPath('data.tuition.partialCount', 1)
            ->assertJsonPath('data.tuition.totalInvoiced', 400)
            ->assertJsonPath('data.tuition.totalCollected', 150)
            ->assertJsonPath('data.tuition.outstandingBalance', 250)
            ->assertJsonCount(1, 'data.recentEnrollments');

        // ADMIN succeeds on Web Dashboard
        $this->actingAs($admin, 'web')
            ->get('/dashboard')
            ->assertOk()
            ->assertSee('Test Admin')
            ->assertSee('2026-2027')
            ->assertSee('សុខ ដារ៉ា');

        // Non-ADMIN roles rejected with 403
        foreach ([$studentUser, $teacherUser, $parentUser] as $nonAdmin) {
            $this->actingAs($nonAdmin, 'sanctum')
                ->getJson('/api/v1/admin/dashboard')
                ->assertStatus(403)
                ->assertJsonPath('error.code', 'FORBIDDEN');
        }
    }
}
