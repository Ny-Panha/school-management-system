<?php

namespace App\Http\Resources;

use App\Models\Grade;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin Grade */
class GradeResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'enrollmentId' => $this->enrollment_id,
            'subjectId' => $this->subject_id,
            'recordedBy' => $this->recorded_by,
            'termCode' => $this->term_code?->value ?? $this->term_code,
            'termLabelKm' => $this->term_code?->labelKm(),
            'assessmentType' => $this->assessment_type?->value ?? $this->assessment_type,
            'assessmentTypeLabelKm' => $this->assessment_type?->labelKm(),
            'assessmentLabel' => $this->assessment_label,
            'score' => (float) $this->score,
            'maxScore' => (float) $this->max_score,
            'weight' => (float) $this->weight,
            'letterGrade' => $this->letter_grade,
            'gpaPoint' => $this->gpa_point !== null ? (float) $this->gpa_point : null,
            'isPublished' => (bool) $this->is_published,
            'isLocked' => (bool) $this->is_locked,
            'remark' => $this->remark,
            'subject' => $this->whenLoaded('subject', fn () => [
                'id' => $this->subject->id,
                'code' => $this->subject->code,
                'name' => $this->subject->name,
                'khmerName' => $this->subject->khmer_name,
            ]),
            'enrollment' => $this->whenLoaded('enrollment', fn () => [
                'id' => $this->enrollment->id,
                'student' => $this->enrollment->relationLoaded('student') && $this->enrollment->student ? [
                    'id' => $this->enrollment->student->id,
                    'studentCode' => $this->enrollment->student->student_code,
                    'firstName' => $this->enrollment->student->first_name,
                    'lastName' => $this->enrollment->student->last_name,
                    'khmerName' => $this->enrollment->student->khmer_name,
                ] : null,
                'class' => $this->enrollment->relationLoaded('schoolClass') && $this->enrollment->schoolClass ? [
                    'id' => $this->enrollment->schoolClass->id,
                    'code' => $this->enrollment->schoolClass->code,
                    'name' => $this->enrollment->schoolClass->name,
                ] : null,
            ]),
            'createdAt' => $this->created_at?->toIso8601String(),
            'updatedAt' => $this->updated_at?->toIso8601String(),
        ];
    }
}
