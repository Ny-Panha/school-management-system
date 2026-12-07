<?php

namespace App\Http\Resources;

use App\Models\Attendance;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin Attendance */
class AttendanceResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'enrollmentId' => $this->enrollment_id,
            'scheduleId' => $this->schedule_id,
            'markedBy' => $this->marked_by,
            'attendanceDate' => $this->attendance_date?->toDateString(),
            'status' => $this->status?->value ?? $this->status,
            'statusLabelKm' => $this->status?->labelKm(),
            'note' => $this->note,
            'enrollment' => $this->whenLoaded('enrollment', fn () => [
                'id' => $this->enrollment->id,
                'rollNumber' => $this->enrollment->roll_number,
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
            'schedule' => $this->whenLoaded('schedule', fn () => $this->schedule ? [
                'id' => $this->schedule->id,
                'dayOfWeek' => $this->schedule->day_of_week,
                'startTime' => substr((string) $this->schedule->start_time, 0, 5),
                'endTime' => substr((string) $this->schedule->end_time, 0, 5),
                'subjectName' => $this->schedule->subject?->khmer_name ?: $this->schedule->subject?->name,
            ] : null),
            'marker' => $this->whenLoaded('marker', fn () => [
                'id' => $this->marker->id,
                'fullName' => $this->marker->full_name,
            ]),
            'createdAt' => $this->created_at?->toIso8601String(),
            'updatedAt' => $this->updated_at?->toIso8601String(),
        ];
    }
}
