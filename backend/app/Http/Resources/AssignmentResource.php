<?php

namespace App\Http\Resources;

use App\Models\Assignment;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin Assignment */
class AssignmentResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'academicYearId' => $this->academic_year_id,
            'classId' => $this->class_id,
            'subjectId' => $this->subject_id,
            'teacherId' => $this->teacher_id,
            'title' => $this->title,
            'description' => $this->description,
            'dueAt' => $this->due_at?->toIso8601String(),
            'maxScore' => (float) $this->max_score,
            'status' => $this->status?->value ?? $this->status,
            'statusLabelKm' => $this->status?->labelKm(),
            'submissionsCount' => $this->whenCounted('submissions', fn () => $this->submissions_count),
            'academicYear' => $this->whenLoaded('academicYear', fn () => [
                'id' => $this->academicYear->id,
                'name' => $this->academicYear->name,
            ]),
            'class' => $this->whenLoaded('schoolClass', fn () => [
                'id' => $this->schoolClass->id,
                'code' => $this->schoolClass->code,
                'name' => $this->schoolClass->name,
            ]),
            'subject' => $this->whenLoaded('subject', fn () => [
                'id' => $this->subject->id,
                'code' => $this->subject->code,
                'name' => $this->subject->name,
                'khmerName' => $this->subject->khmer_name,
            ]),
            'teacher' => $this->whenLoaded('teacher', fn () => [
                'id' => $this->teacher->id,
                'teacherCode' => $this->teacher->teacher_code,
                'firstName' => $this->teacher->first_name,
                'lastName' => $this->teacher->last_name,
                'khmerName' => $this->teacher->khmer_name,
                'fullName' => $this->teacher->user?->full_name,
            ]),
            'mySubmission' => $this->whenLoaded('submissions', function () use ($request) {
                $first = $this->submissions->first();

                return $first ? (new SubmissionResource($first))->resolve($request) : null;
            }),
            'createdAt' => $this->created_at?->toIso8601String(),
            'updatedAt' => $this->updated_at?->toIso8601String(),
        ];
    }
}
