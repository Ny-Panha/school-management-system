<?php

namespace App\Http\Requests;

use App\Enums\AttendanceStatus;
use Illuminate\Validation\Rule;

class BatchAttendanceRequest extends BaseSmsRequest
{
    protected function prepareForValidation(): void
    {
        $this->mergeCamelCaseAliases([
            'classId' => 'class_id',
            'scheduleId' => 'schedule_id',
            'attendanceDate' => 'attendance_date',
        ]);

        if (is_array($this->input('records'))) {
            $normalized = [];
            foreach ($this->input('records') as $key => $row) {
                if (is_array($row)) {
                    $normalized[$key] = [
                        'enrollment_id' => $row['enrollment_id'] ?? $row['enrollmentId'] ?? null,
                        'status' => $row['status'] ?? null,
                        'note' => $row['note'] ?? null,
                    ];
                }
            }
            $this->merge(['records' => $normalized]);
        }
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'class_id' => ['required', 'integer', Rule::exists('classes', 'id')->whereNull('deleted_at')],
            'schedule_id' => ['nullable', 'integer', Rule::exists('schedules', 'id')->whereNull('deleted_at')],
            'attendance_date' => ['required', 'date'],
            'records' => ['required', 'array', 'min:1'],
            'records.*.enrollment_id' => ['required', 'integer', 'distinct', Rule::exists('enrollments', 'id')->whereNull('deleted_at')],
            'records.*.status' => ['required', Rule::in(AttendanceStatus::values())],
            'records.*.note' => ['nullable', 'string', 'max:500'],
        ];
    }
}
