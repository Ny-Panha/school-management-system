<?php

namespace Tests\Feature;

use App\Enums\CurrencyCode;
use App\Enums\EnrollmentStatus;
use App\Enums\GenderType;
use App\Enums\InvoiceStatus;
use App\Enums\NotificationType;
use App\Enums\PaymentMethod;
use App\Enums\PaymentStatus;
use App\Enums\UserRole;
use App\Enums\UserStatus;
use App\Models\AcademicYear;
use App\Models\Enrollment;
use App\Models\Invoice;
use App\Models\SchoolClass;
use App\Models\SmsNotification;
use App\Models\Student;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class TuitionAndNotificationTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
    }

    public function test_tuition_invoices_payments_overpayment_void_and_isolation(): void
    {
        $admin = User::query()->where('email', 'admin@sms.local')->firstOrFail();
        $teacherUser = User::query()->where('email', 'teacher@sms.local')->firstOrFail();
        $studentUser = User::query()->where('email', 'student@sms.local')->firstOrFail();
        $parentUser = User::query()->where('email', 'parent@sms.local')->firstOrFail();

        $year = AcademicYear::query()->where('name', '2026-2027')->firstOrFail();
        $classA = SchoolClass::query()->where('code', '12A')->firstOrFail();
        $student1 = Student::query()->where('user_id', $studentUser->id)->firstOrFail();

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

        Enrollment::query()->create([
            'student_id' => $student1->id,
            'class_id' => $classA->id,
            'academic_year_id' => $year->id,
            'roll_number' => '01',
            'enrolled_at' => '2026-10-01',
            'status' => EnrollmentStatus::ACTIVE,
        ]);
        Enrollment::query()->create([
            'student_id' => $student2->id,
            'class_id' => $classA->id,
            'academic_year_id' => $year->id,
            'roll_number' => '02',
            'enrolled_at' => '2026-10-01',
            'status' => EnrollmentStatus::ACTIVE,
        ]);

        // 1. Bulk create invoices for class 12A (subtotal 500 - discount 50 = total 450)
        $bulkRes = $this->actingAs($admin, 'sanctum')
            ->postJson('/api/v1/invoices/bulk', [
                'classId' => $classA->id,
                'academicYearId' => $year->id,
                'title' => 'ថ្លៃសិក្សាឆមាសទី ១',
                'subtotal' => 500,
                'discount' => 50,
                'currency' => CurrencyCode::USD->value,
                'status' => InvoiceStatus::UNPAID->value,
                'issueDate' => '2026-10-01',
                'dueDate' => '2026-10-31',
            ])
            ->assertStatus(201)
            ->assertJsonCount(2, 'data');

        $invoice1Id = collect($bulkRes->json('data'))->firstWhere('studentId', $student1->id)['id'];
        $invoice2Id = collect($bulkRes->json('data'))->firstWhere('studentId', $student2->id)['id'];

        $this->assertDatabaseHas('notifications', [
            'recipient_user_id' => $parentUser->id,
            'type' => NotificationType::INVOICE->value,
        ]);

        // 2. Partial payment ($200) -> status PARTIAL, remaining 250
        $this->actingAs($admin, 'sanctum')
            ->postJson('/api/v1/payments', [
                'invoiceId' => $invoice1Id,
                'amount' => 200,
                'method' => PaymentMethod::KHQR->value,
                'referenceNo' => 'ABA-001',
            ])
            ->assertStatus(201)
            ->assertJsonPath('data.status', PaymentStatus::COMPLETED->value);

        $this->assertDatabaseHas('invoices', [
            'id' => $invoice1Id,
            'status' => InvoiceStatus::PARTIAL->value,
            'paid_amount' => '200.00',
        ]);

        // 3. Overpayment ($300 > remaining $250) rejected
        $this->actingAs($admin, 'sanctum')
            ->postJson('/api/v1/payments', [
                'invoiceId' => $invoice1Id,
                'amount' => 300,
                'method' => PaymentMethod::CASH->value,
            ])
            ->assertStatus(400)
            ->assertJsonPath('error.code', 'BUSINESS_RULE_VIOLATION');

        // 4. Final payment ($250) -> status PAID
        $pay2Res = $this->actingAs($admin, 'sanctum')
            ->postJson('/api/v1/payments', [
                'invoiceId' => $invoice1Id,
                'amount' => 250,
                'method' => PaymentMethod::CASH->value,
            ])
            ->assertStatus(201);
        $payment2Id = $pay2Res->json('data.id');

        $this->assertDatabaseHas('invoices', [
            'id' => $invoice1Id,
            'status' => InvoiceStatus::PAID->value,
            'paid_amount' => '450.00',
        ]);

        // 5. Voiding second payment reverts invoice back to PARTIAL ($200 paid)
        $this->actingAs($admin, 'sanctum')
            ->postJson("/api/v1/payments/{$payment2Id}/void", [
                'status' => PaymentStatus::VOIDED->value,
                'voidReason' => 'បញ្ចូលទឹកប្រាក់ខុសវិធីបង់ប្រាក់',
            ])
            ->assertStatus(200)
            ->assertJsonPath('data.status', PaymentStatus::VOIDED->value);

        $this->assertDatabaseHas('invoices', [
            'id' => $invoice1Id,
            'status' => InvoiceStatus::PARTIAL->value,
            'paid_amount' => '200.00',
        ]);

        // 6. Cannot cancel invoice with completed payment; unpaid invoice2 can be cancelled
        $this->actingAs($admin, 'sanctum')
            ->postJson("/api/v1/invoices/{$invoice1Id}/cancel")
            ->assertStatus(400);

        $this->actingAs($admin, 'sanctum')
            ->postJson("/api/v1/invoices/{$invoice2Id}/cancel")
            ->assertStatus(200)
            ->assertJsonPath('data.status', InvoiceStatus::CANCELLED->value);

        // 7. RBAC isolation: Student1/Parent see invoice1, 403 on invoice2; Teacher gets empty list & 403
        $this->actingAs($parentUser, 'sanctum')
            ->getJson("/api/v1/invoices/{$invoice1Id}")
            ->assertStatus(200)
            ->assertJsonPath('data.remainingAmount', 250);

        $this->actingAs($studentUser, 'sanctum')
            ->getJson("/api/v1/invoices/{$invoice2Id}")
            ->assertStatus(403);

        $this->actingAs($teacherUser, 'sanctum')
            ->getJson('/api/v1/invoices')
            ->assertStatus(200)
            ->assertJsonCount(0, 'data');

        $this->actingAs($teacherUser, 'sanctum')
            ->postJson('/api/v1/invoices', [])
            ->assertStatus(403);

        // Web pages load cleanly
        $this->actingAs($admin)->get('/admin/tuition')->assertStatus(200);
        $this->actingAs($admin)->get("/admin/tuition/invoices/{$invoice1Id}")->assertStatus(200);
        $this->actingAs($teacherUser)->get('/admin/tuition')->assertStatus(403);
    }

    public function test_notifications_inbox_mark_read_and_broadcast_rbac(): void
    {
        $admin = User::query()->where('email', 'admin@sms.local')->firstOrFail();
        $teacherUser = User::query()->where('email', 'teacher@sms.local')->firstOrFail();
        $studentUser = User::query()->where('email', 'student@sms.local')->firstOrFail();
        $parentUser = User::query()->where('email', 'parent@sms.local')->firstOrFail();

        $year = AcademicYear::query()->where('name', '2026-2027')->firstOrFail();
        $classA = SchoolClass::query()->where('code', '12A')->firstOrFail();
        $student = Student::query()->where('user_id', $studentUser->id)->firstOrFail();

        Enrollment::query()->create([
            'student_id' => $student->id,
            'class_id' => $classA->id,
            'academic_year_id' => $year->id,
            'roll_number' => '01',
            'enrolled_at' => '2026-10-01',
            'status' => EnrollmentStatus::ACTIVE,
        ]);

        // Teacher can broadcast to assigned CLASS (including parents)
        $this->actingAs($teacherUser, 'sanctum')
            ->postJson('/api/v1/notifications', [
                'targetType' => 'CLASS',
                'targetIds' => [$classA->id],
                'includeParents' => true,
                'type' => NotificationType::ANNOUNCEMENT->value,
                'title' => 'សេចក្តីជូនដំណឹងថ្នាក់ 12A',
                'body' => 'សូមត្រៀមប្រឡងពាក់កណ្តាលឆមាស',
            ])
            ->assertStatus(201)
            ->assertJsonPath('data.sentCount', 2);

        // Teacher cannot broadcast by ROLE (Admin only)
        $this->actingAs($teacherUser, 'sanctum')
            ->postJson('/api/v1/notifications', [
                'targetType' => 'ROLE',
                'targetIds' => [UserRole::STUDENT->value],
                'title' => 'Test',
                'body' => 'Test body',
            ])
            ->assertStatus(403);

        // Student cannot broadcast
        $this->actingAs($studentUser, 'sanctum')
            ->postJson('/api/v1/notifications', [
                'targetType' => 'USER',
                'targetIds' => [$admin->id],
                'title' => 'Test',
                'body' => 'Test body',
            ])
            ->assertStatus(403);

        // Admin can broadcast by ROLE
        $this->actingAs($admin, 'sanctum')
            ->postJson('/api/v1/notifications', [
                'targetType' => 'ROLE',
                'targetIds' => [UserRole::STUDENT->value],
                'title' => 'សេចក្តីជូនដំណឹងទូទាំងសាលា',
                'body' => 'ថ្ងៃស្អែកឈប់សម្រាក',
            ])
            ->assertStatus(201);

        // Student lists notifications and sees unreadCount = 2
        $inboxRes = $this->actingAs($studentUser, 'sanctum')
            ->getJson('/api/v1/notifications')
            ->assertStatus(200)
            ->assertJsonPath('unreadCount', 2);

        $firstNotifId = $inboxRes->json('data.0.id');

        // Parent cannot mark student's notification read (403)
        $this->actingAs($parentUser, 'sanctum')
            ->patchJson("/api/v1/notifications/{$firstNotifId}/read")
            ->assertStatus(403);

        // Student marks 1 read -> unreadCount becomes 1, then mark all read -> 0
        $this->actingAs($studentUser, 'sanctum')
            ->patchJson("/api/v1/notifications/{$firstNotifId}/read")
            ->assertStatus(200)
            ->assertJsonPath('data.isRead', true);

        $this->actingAs($studentUser, 'sanctum')
            ->postJson('/api/v1/notifications/read-all')
            ->assertStatus(200)
            ->assertJsonPath('data.updatedCount', 1);

        $this->assertSame(0, SmsNotification::query()->where('recipient_user_id', $studentUser->id)->where('is_read', false)->count());

        // Web notifications page loads cleanly for Admin/Teacher; Student gets 403 on Web portal
        $this->actingAs($teacherUser)->get('/notifications')->assertStatus(200);
        $this->actingAs($studentUser)->get('/notifications')->assertStatus(403);
    }
}
