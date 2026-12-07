<?php

namespace App\Http\Resources;

use App\Models\Enrollment;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin Enrollment */
class EnrollmentResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'studentId' => $this->student_id,
            'classId' => $this->class_id,
            'academicYearId' => $this->academic_year_id,
            'rollNumber' => $this->roll_number,
            'status' => $this->status?->value ?? $this->status,
            'statusLabelKm' => $this->status?->labelKm(),
            'enrolledAt' => $this->enrolled_at?->toDateString(),
            'student' => $this->whenLoaded('student', fn () => [
                'id' => $this->student->id,
                'studentCode' => $this->student->student_code,
                'firstName' => $this->student->first_name,
                'lastName' => $this->student->last_name,
                'khmerName' => $this->student->khmer_name,
                'fullName' => $this->student->user?->full_name,
            ]),
            'class' => $this->whenLoaded('schoolClass', fn () => [
                'id' => $this->schoolClass->id,
                'code' => $this->schoolClass->code,
                'name' => $this->schoolClass->name,
                'gradeLevel' => $this->schoolClass->grade_level,
                'capacity' => $this->schoolClass->capacity,
            ]),
            'academicYear' => $this->whenLoaded('academicYear', fn () => [
                'id' => $this->academicYear->id,
                'name' => $this->academicYear->name,
                'isCurrent' => (bool) $this->academicYear->is_current,
            ]),
            'createdAt' => $this->created_at?->toIso8601String(),
            'updatedAt' => $this->updated_at?->toIso8601String(),
        ];
    }
}
