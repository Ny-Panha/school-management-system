<?php

namespace App\Http\Resources;

use App\Models\ExamSession;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin ExamSession */
class ExamSessionResource extends JsonResource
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
            'term' => $this->term?->value ?? $this->term,
            'termLabelKm' => $this->term?->labelKm(),
            'title' => $this->title,
            'examDate' => $this->exam_date?->toDateString(),
            'startTime' => substr((string) $this->start_time, 0, 5),
            'endTime' => substr((string) $this->end_time, 0, 5),
            'room' => $this->room,
            'maxScore' => (float) $this->max_score,
            'status' => $this->status?->value ?? $this->status,
            'statusLabelKm' => $this->status?->labelKm(),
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
            'creator' => $this->whenLoaded('creator', fn () => $this->creator ? [
                'id' => $this->creator->id,
                'fullName' => $this->creator->full_name,
            ] : null),
            'createdAt' => $this->created_at?->toIso8601String(),
            'updatedAt' => $this->updated_at?->toIso8601String(),
        ];
    }
}
