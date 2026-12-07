<?php

namespace App\Http\Resources;

use App\Models\Schedule;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin Schedule */
class ScheduleResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $dayLabels = [
            1 => 'ច័ន្ទ',
            2 => 'អង្គារ',
            3 => 'ពុធ',
            4 => 'ព្រហស្បតិ៍',
            5 => 'សុក្រ',
            6 => 'សៅរ៍',
            7 => 'អាទិត្យ',
        ];

        return [
            'id' => $this->id,
            'classId' => $this->class_id,
            'subjectId' => $this->subject_id,
            'teacherId' => $this->teacher_id,
            'dayOfWeek' => $this->day_of_week,
            'dayLabelKm' => $dayLabels[$this->day_of_week] ?? '',
            'startTime' => substr((string) $this->start_time, 0, 5),
            'endTime' => substr((string) $this->end_time, 0, 5),
            'room' => $this->room,
            'class' => $this->whenLoaded('schoolClass', fn () => [
                'id' => $this->schoolClass->id,
                'code' => $this->schoolClass->code,
                'name' => $this->schoolClass->name,
                'academicYearId' => $this->schoolClass->academic_year_id,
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
            'createdAt' => $this->created_at?->toIso8601String(),
            'updatedAt' => $this->updated_at?->toIso8601String(),
        ];
    }
}
