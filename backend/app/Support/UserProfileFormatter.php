<?php

namespace App\Support;

use App\Enums\EnrollmentStatus;
use App\Enums\UserRole;
use App\Models\User;

final class UserProfileFormatter
{
    /**
     * @return array<string, mixed>
     */
    public static function summary(User $user): array
    {
        return [
            'id' => $user->id,
            'username' => $user->username,
            'email' => $user->email,
            'fullName' => $user->full_name,
            'phone' => $user->phone,
            'role' => $user->role instanceof UserRole ? $user->role->value : $user->role,
            'roleLabelKm' => $user->role instanceof UserRole ? $user->role->labelKm() : null,
            'status' => $user->status?->value ?? $user->status,
            'lastLoginAt' => $user->last_login_at?->toIso8601String(),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public static function detailed(User $user): array
    {
        $user->loadMissing([
            'student.enrollments' => fn ($q) => $q
                ->where('status', EnrollmentStatus::ACTIVE->value)
                ->with(['schoolClass.homeroomTeacher.user', 'academicYear'])
                ->latest('id'),
            'teacher',
            'parentProfile.studentParents.student',
        ]);

        $profile = null;

        if ($user->role === UserRole::STUDENT && $user->student) {
            $student = $user->student;
            $activeEnrollment = $student->enrollments->first();
            $schoolClass = $activeEnrollment?->schoolClass;
            $homeroomTeacher = $schoolClass?->homeroomTeacher;
            $homeroomTeacherName = $homeroomTeacher
                ? ($homeroomTeacher->khmer_name ?: trim("{$homeroomTeacher->first_name} {$homeroomTeacher->last_name}"))
                : null;

            $profile = [
                'id' => $student->id,
                'studentCode' => $student->student_code,
                'firstName' => $student->first_name,
                'lastName' => $student->last_name,
                'khmerName' => $student->khmer_name,
                'gender' => $student->gender?->value ?? $student->gender,
                'dateOfBirth' => $student->date_of_birth?->toDateString(),
                'admissionDate' => $student->admission_date?->toDateString(),
                'address' => $student->address,
                'emergencyPhone' => $student->emergency_phone,
                'avatarUrl' => $student->avatar_url,
                'currentClass' => $schoolClass ? [
                    'id' => $schoolClass->id,
                    'code' => $schoolClass->code,
                    'name' => $schoolClass->name,
                    'gradeLevel' => $schoolClass->grade_level,
                    'room' => $schoolClass->room,
                    'rollNumber' => $activeEnrollment->roll_number,
                    'academicYearName' => $activeEnrollment->academicYear?->name,
                    'homeroomTeacherName' => $homeroomTeacherName,
                    'homeroomTeacherPhone' => $homeroomTeacher?->user?->phone,
                ] : null,
            ];
        } elseif ($user->role === UserRole::TEACHER && $user->teacher) {
            $teacher = $user->teacher;
            $profile = [
                'id' => $teacher->id,
                'teacherCode' => $teacher->teacher_code,
                'firstName' => $teacher->first_name,
                'lastName' => $teacher->last_name,
                'khmerName' => $teacher->khmer_name,
                'gender' => $teacher->gender?->value ?? $teacher->gender,
                'specialization' => $teacher->specialization,
                'hireDate' => $teacher->hire_date?->toDateString(),
                'address' => $teacher->address,
                'avatarUrl' => $teacher->avatar_url,
            ];
        } elseif ($user->role === UserRole::PARENT && $user->parentProfile) {
            $parent = $user->parentProfile;
            $children = $parent->studentParents
                ->filter(fn ($link) => $link->student !== null)
                ->map(function ($link) {
                    $child = $link->student;

                    return [
                        'id' => $child->id,
                        'studentCode' => $child->student_code,
                        'firstName' => $child->first_name,
                        'lastName' => $child->last_name,
                        'khmerName' => $child->khmer_name,
                        'gender' => $child->gender?->value ?? $child->gender,
                        'avatarUrl' => $child->avatar_url,
                        'relationship' => $link->relationship?->value ?? $link->relationship,
                        'isPrimary' => (bool) $link->is_primary,
                        'receiveAlerts' => (bool) $link->receive_alerts,
                    ];
                })
                ->values()
                ->all();

            $profile = [
                'id' => $parent->id,
                'firstName' => $parent->first_name,
                'lastName' => $parent->last_name,
                'khmerName' => $parent->khmer_name,
                'occupation' => $parent->occupation,
                'phone' => $parent->phone,
                'address' => $parent->address,
                'children' => $children,
            ];
        }

        return [
            ...self::summary($user),
            'createdAt' => $user->created_at?->toIso8601String(),
            'updatedAt' => $user->updated_at?->toIso8601String(),
            'profile' => $profile,
        ];
    }
}
