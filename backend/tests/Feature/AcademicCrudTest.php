<?php

namespace Tests\Feature;

use App\Models\AcademicYear;
use App\Models\SchoolClass;
use App\Models\Subject;
use App\Models\Teacher;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AcademicCrudTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
    }

    public function test_academic_year_crud_and_single_current_toggle_via_web_and_api(): void
    {
        $admin = User::query()->where('email', 'admin@sms.local')->firstOrFail();
        $teacher = User::query()->where('email', 'teacher@sms.local')->firstOrFail();

        // Admin creates a new Academic Year via API with isCurrent=true -> unsets 2026-2027
        $createRes = $this->actingAs($admin, 'sanctum')
            ->postJson('/api/v1/academic-years', [
                'name' => '2027-2028',
                'startDate' => '2027-10-01',
                'endDate' => '2028-07-31',
                'isCurrent' => true,
            ]);

        $createRes->assertStatus(201)
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.name', '2027-2028')
            ->assertJsonPath('data.isCurrent', true);

        $this->assertDatabaseHas('academic_years', ['name' => '2026-2027', 'is_current' => false]);
        $this->assertDatabaseHas('academic_years', ['name' => '2027-2028', 'is_current' => true]);

        // Web Admin toggles 2026-2027 back to current
        $year2026 = AcademicYear::query()->where('name', '2026-2027')->firstOrFail();
        $this->actingAs($admin, 'web')
            ->post(route('admin.academic-years.set-current', $year2026))
            ->assertRedirect(route('admin.academic-years.index'));

        $this->assertDatabaseHas('academic_years', ['name' => '2026-2027', 'is_current' => true]);
        $this->assertDatabaseHas('academic_years', ['name' => '2027-2028', 'is_current' => false]);

        // Cannot delete year that has classes
        $this->actingAs($admin, 'sanctum')
            ->deleteJson("/api/v1/academic-years/{$year2026->id}")
            ->assertStatus(400)
            ->assertJsonPath('error.code', 'BUSINESS_RULE_VIOLATION');

        // Can delete empty year 2027-2028
        $year2027Id = $createRes->json('data.id');
        $this->actingAs($admin, 'sanctum')
            ->deleteJson("/api/v1/academic-years/{$year2027Id}")
            ->assertOk();

        // Teacher cannot create academic year (403 on both API and Web)
        $this->actingAs($teacher, 'sanctum')
            ->postJson('/api/v1/academic-years', [
                'name' => '2028-2029',
                'startDate' => '2028-10-01',
                'endDate' => '2029-07-31',
            ])
            ->assertStatus(403);

        $this->actingAs($teacher, 'web')
            ->get(route('admin.academic-years.index'))
            ->assertStatus(403);
    }

    public function test_classes_crud_and_role_scoping(): void
    {
        $admin = User::query()->where('email', 'admin@sms.local')->firstOrFail();
        $teacherUser = User::query()->where('email', 'teacher@sms.local')->firstOrFail();
        $studentUser = User::query()->where('email', 'student@sms.local')->firstOrFail();
        $teacher = Teacher::query()->where('user_id', $teacherUser->id)->firstOrFail();
        $year = AcademicYear::query()->where('name', '2026-2027')->firstOrFail();

        // Admin creates 12B via Web
        $this->actingAs($admin, 'web')
            ->post(route('admin.classes.store'), [
                'academic_year_id' => $year->id,
                'homeroom_teacher_id' => $teacher->id,
                'code' => '12B',
                'name' => 'ថ្នាក់ទី ១២ B',
                'grade_level' => '12',
                'section' => 'B',
                'room' => 'B-202',
                'capacity' => 35,
            ])
            ->assertRedirect(route('admin.classes.index'));

        $class12B = SchoolClass::query()->where('code', '12B')->firstOrFail();

        // Teacher can view assigned homeroom classes via API, but cannot create/update/delete
        $this->actingAs($teacherUser, 'sanctum')
            ->getJson('/api/v1/classes')
            ->assertOk()
            ->assertJsonCount(2, 'data');

        $this->actingAs($teacherUser, 'sanctum')
            ->postJson('/api/v1/classes', [
                'academicYearId' => $year->id,
                'code' => '12C',
                'name' => 'ថ្នាក់ទី ១២ C',
                'gradeLevel' => '12',
                'capacity' => 30,
            ])
            ->assertStatus(403);

        // Student not enrolled in 12B gets 403 on show
        $this->actingAs($studentUser, 'sanctum')
            ->getJson("/api/v1/classes/{$class12B->id}")
            ->assertStatus(403);

        // Admin updates and deletes 12B
        $this->actingAs($admin, 'sanctum')
            ->patchJson("/api/v1/classes/{$class12B->id}", ['room' => 'C-301'])
            ->assertOk()
            ->assertJsonPath('data.room', 'C-301');

        $this->actingAs($admin, 'sanctum')
            ->deleteJson("/api/v1/classes/{$class12B->id}")
            ->assertOk();

        $this->assertSoftDeleted('classes', ['id' => $class12B->id]);
    }

    public function test_subjects_crud_and_soft_delete_code_reuse(): void
    {
        $admin = User::query()->where('email', 'admin@sms.local')->firstOrFail();

        $created = $this->actingAs($admin, 'sanctum')
            ->postJson('/api/v1/subjects', [
                'code' => 'PHYS-12',
                'name' => 'Physics',
                'khmerName' => 'រូបវិទ្យា',
                'credits' => 2.0,
                'maxScore' => 100,
                'passScore' => 50,
            ])
            ->assertStatus(201);

        $subjectId = $created->json('data.id');

        // Duplicate active code fails with 400 VALIDATION_ERROR
        $this->actingAs($admin, 'sanctum')
            ->postJson('/api/v1/subjects', [
                'code' => 'PHYS-12',
                'name' => 'Physics II',
                'credits' => 1.0,
                'maxScore' => 100,
                'passScore' => 50,
            ])
            ->assertStatus(400)
            ->assertJsonPath('error.code', 'VALIDATION_ERROR');

        // Soft delete subject
        $this->actingAs($admin, 'sanctum')
            ->deleteJson("/api/v1/subjects/{$subjectId}")
            ->assertOk();

        $this->assertSoftDeleted('subjects', ['id' => $subjectId]);

        // Reusing code PHYS-12 after soft-delete succeeds
        $this->actingAs($admin, 'sanctum')
            ->postJson('/api/v1/subjects', [
                'code' => 'PHYS-12',
                'name' => 'Physics Restored',
                'credits' => 1.5,
                'maxScore' => 100,
                'passScore' => 50,
            ])
            ->assertStatus(201);

        $this->assertSame(4, Subject::query()->count());
    }

    public function test_all_admin_blade_pages_render_for_admin_and_return_403_for_teacher(): void
    {
        $admin = User::query()->where('email', 'admin@sms.local')->firstOrFail();
        $teacher = User::query()->where('email', 'teacher@sms.local')->firstOrFail();

        $routes = [
            'admin.academic-years.index',
            'admin.classes.index',
            'admin.subjects.index',
            'admin.students.index',
            'admin.teachers.index',
            'admin.parents.index',
            'admin.enrollments.index',
        ];

        foreach ($routes as $routeName) {
            $this->actingAs($admin, 'web')->get(route($routeName))->assertOk();
            $this->actingAs($teacher, 'web')->get(route($routeName))->assertStatus(403);
        }
    }
}
