<?php

namespace App\Http\Resources;

use App\Models\Submission;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin Submission */
class SubmissionResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'assignmentId' => $this->assignment_id,
            'studentId' => $this->student_id,
            'noteText' => $this->note_text,
            'attachmentUrl' => $this->attachment_url,
            'submittedAt' => $this->submitted_at?->toIso8601String(),
            'score' => $this->score !== null ? (float) $this->score : null,
            'feedback' => $this->feedback,
            'status' => $this->status?->value ?? $this->status,
            'statusLabelKm' => $this->status?->labelKm(),
            'gradedBy' => $this->graded_by,
            'gradedAt' => $this->graded_at?->toIso8601String(),
            'student' => $this->whenLoaded('student', fn () => [
                'id' => $this->student->id,
                'studentCode' => $this->student->student_code,
                'firstName' => $this->student->first_name,
                'lastName' => $this->student->last_name,
                'khmerName' => $this->student->khmer_name,
            ]),
            'grader' => $this->whenLoaded('grader', fn () => $this->grader ? [
                'id' => $this->grader->id,
                'fullName' => $this->grader->full_name,
            ] : null),
            'createdAt' => $this->created_at?->toIso8601String(),
            'updatedAt' => $this->updated_at?->toIso8601String(),
        ];
    }
}
