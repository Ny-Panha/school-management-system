<?php

namespace App\Http\Resources;

use App\Models\SchoolClass;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin SchoolClass */
class SchoolClassResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'academicYearId' => $this->academic_year_id,
            'homeroomTeacherId' => $this->homeroom_teacher_id,
            'code' => $this->code,
            'name' => $this->name,
            'gradeLevel' => $this->grade_level,
            'section' => $this->section,
            'room' => $this->room,
            'capacity' => $this->capacity,
            'activeEnrollmentsCount' => $this->whenCounted('activeEnrollments', fn () => $this->active_enrollments_count)
                ?? $this->active_enrollments_count
                ?? null,
            'academicYear' => $this->whenLoaded('academicYear', fn () => [
                'id' => $this->academicYear->id,
                'name' => $this->academicYear->name,
                'isCurrent' => (bool) $this->academicYear->is_current,
            ]),
            'homeroomTeacher' => $this->whenLoaded('homeroomTeacher', fn () => $this->homeroomTeacher ? [
                'id' => $this->homeroomTeacher->id,
                'teacherCode' => $this->homeroomTeacher->teacher_code,
                'firstName' => $this->homeroomTeacher->first_name,
                'lastName' => $this->homeroomTeacher->last_name,
                'khmerName' => $this->homeroomTeacher->khmer_name,
                'fullName' => $this->homeroomTeacher->user?->full_name,
            ] : null),
            'createdAt' => $this->created_at?->toIso8601String(),
            'updatedAt' => $this->updated_at?->toIso8601String(),
        ];
    }
}
