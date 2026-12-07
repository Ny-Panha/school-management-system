<?php

namespace Database\Seeders;

use App\Enums\GenderType;
use App\Enums\RelationshipType;
use App\Enums\UserRole;
use App\Enums\UserStatus;
use App\Models\AcademicYear;
use App\Models\ParentProfile;
use App\Models\SchoolClass;
use App\Models\Student;
use App\Models\StudentParent;
use App\Models\Subject;
use App\Models\Teacher;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $adminPassword = (string) env('SEED_ADMIN_PASSWORD', 'Admin@123456');
        $demoPassword = (string) env('SEED_DEMO_PASSWORD', 'Password@123');

        DB::transaction(function () use ($adminPassword, $demoPassword): void {
            // 1. Default Admin Account
            User::withTrashed()->updateOrCreate(
                ['email' => 'admin@sms.local'],
                [
                    'username' => 'admin',
                    'password_hash' => Hash::make($adminPassword),
                    'full_name' => 'System Administrator',
                    'phone' => '012000001',
                    'role' => UserRole::ADMIN,
                    'status' => UserStatus::ACTIVE,
                    'deleted_at' => null,
                ],
            );

            // 2. Sample Teacher Account + Profile
            $teacherUser = User::withTrashed()->updateOrCreate(
                ['email' => 'teacher@sms.local'],
                [
                    'username' => 'teacher1',
                    'password_hash' => Hash::make($demoPassword),
                    'full_name' => 'Sokha Chan',
                    'phone' => '012000002',
                    'role' => UserRole::TEACHER,
                    'status' => UserStatus::ACTIVE,
                    'deleted_at' => null,
                ],
            );

            $teacher = Teacher::withTrashed()->updateOrCreate(
                ['user_id' => $teacherUser->id],
                [
                    'teacher_code' => 'TCH-2026-001',
                    'first_name' => 'Sokha',
                    'last_name' => 'Chan',
                    'khmer_name' => 'ចាន់ សុខា',
                    'gender' => GenderType::FEMALE,
                    'specialization' => 'Mathematics',
                    'hire_date' => '2024-09-01',
                    'address' => 'Battambang, Cambodia',
                    'deleted_at' => null,
                ],
            );

            // 3. Sample Student Account + Profile
            $studentUser = User::withTrashed()->updateOrCreate(
                ['email' => 'student@sms.local'],
                [
                    'username' => 'student1',
                    'password_hash' => Hash::make($demoPassword),
                    'full_name' => 'Dara Sok',
                    'phone' => '012000003',
                    'role' => UserRole::STUDENT,
                    'status' => UserStatus::ACTIVE,
                    'deleted_at' => null,
                ],
            );

            $student = Student::withTrashed()->updateOrCreate(
                ['user_id' => $studentUser->id],
                [
                    'student_code' => 'STU-2026-001',
                    'first_name' => 'Dara',
                    'last_name' => 'Sok',
                    'khmer_name' => 'សុខ ដារ៉ា',
                    'gender' => GenderType::MALE,
                    'date_of_birth' => '2009-05-15',
                    'admission_date' => '2026-10-01',
                    'address' => 'Battambang, Cambodia',
                    'emergency_phone' => '012000004',
                    'deleted_at' => null,
                ],
            );

            // 4. Sample Parent Account + Profile + Link
            $parentUser = User::withTrashed()->updateOrCreate(
                ['email' => 'parent@sms.local'],
                [
                    'username' => 'parent1',
                    'password_hash' => Hash::make($demoPassword),
                    'full_name' => 'Vannak Sok',
                    'phone' => '012000004',
                    'role' => UserRole::PARENT,
                    'status' => UserStatus::ACTIVE,
                    'deleted_at' => null,
                ],
            );

            $parent = ParentProfile::withTrashed()->updateOrCreate(
                ['user_id' => $parentUser->id],
                [
                    'first_name' => 'Vannak',
                    'last_name' => 'Sok',
                    'khmer_name' => 'សុខ វណ្ណៈ',
                    'occupation' => 'Business Owner',
                    'phone' => '012000004',
                    'address' => 'Battambang, Cambodia',
                    'deleted_at' => null,
                ],
            );

            StudentParent::query()->updateOrCreate(
                [
                    'student_id' => $student->id,
                    'parent_id' => $parent->id,
                ],
                [
                    'relationship' => RelationshipType::FATHER,
                    'is_primary' => true,
                    'receive_alerts' => true,
                ],
            );

            // 5. Active Academic Year (2026-2027)
            AcademicYear::query()
                ->where('is_current', true)
                ->where('name', '!=', '2026-2027')
                ->update(['is_current' => false]);

            $academicYear = AcademicYear::query()->updateOrCreate(
                ['name' => '2026-2027'],
                [
                    'start_date' => '2026-10-01',
                    'end_date' => '2027-07-31',
                    'is_current' => true,
                    'deleted_at' => null,
                ],
            );

            // 6. Sample Class (12A)
            SchoolClass::query()->updateOrCreate(
                [
                    'academic_year_id' => $academicYear->id,
                    'code' => '12A',
                ],
                [
                    'homeroom_teacher_id' => $teacher->id,
                    'name' => 'ថ្នាក់ទី ១២ A',
                    'grade_level' => '12',
                    'section' => 'A',
                    'room' => 'B-201',
                    'capacity' => 40,
                    'deleted_at' => null,
                ],
            );

            // 7. 3 Sample Subjects
            $subjects = [
                [
                    'code' => 'MATH-12',
                    'name' => 'Mathematics',
                    'khmer_name' => 'គណិតវិទ្យា',
                    'credits' => 2.0,
                    'max_score' => 125.00,
                    'pass_score' => 62.50,
                    'description' => 'Grade 12 Core Mathematics',
                ],
                [
                    'code' => 'KHM-12',
                    'name' => 'Khmer Literature',
                    'khmer_name' => 'អក្សរសាស្ត្រខ្មែរ',
                    'credits' => 2.0,
                    'max_score' => 100.00,
                    'pass_score' => 50.00,
                    'description' => 'Grade 12 Khmer Literature',
                ],
                [
                    'code' => 'ENG-12',
                    'name' => 'English',
                    'khmer_name' => 'ភាសាអង់គ្លេស',
                    'credits' => 1.0,
                    'max_score' => 100.00,
                    'pass_score' => 50.00,
                    'description' => 'Grade 12 English Language',
                ],
            ];

            foreach ($subjects as $subj) {
                Subject::query()->updateOrCreate(
                    ['code' => $subj['code']],
                    [...$subj, 'deleted_at' => null],
                );
            }
        });
    }
}
