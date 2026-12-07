<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\BatchAttendanceRequest;
use App\Http\Requests\UpdateAttendanceRequest;
use App\Http\Resources\AttendanceResource;
use App\Http\Resources\StudentResource;
use App\Models\Attendance;
use App\Models\Student;
use App\Services\AttendanceService;
use App\Support\ApiPagination;
use App\Support\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class AttendanceController extends Controller
{
    public function __construct(private readonly AttendanceService $service) {}

    public function index(Request $request): JsonResponse
    {
        $filters = [
            'class_id' => $request->input('class_id') ?? $request->input('classId'),
            'schedule_id' => $request->input('schedule_id') ?? $request->input('scheduleId'),
            'student_id' => $request->input('student_id') ?? $request->input('studentId'),
            'enrollment_id' => $request->input('enrollment_id') ?? $request->input('enrollmentId'),
            'date_from' => $request->input('date_from') ?? $request->input('dateFrom'),
            'date_to' => $request->input('date_to') ?? $request->input('dateTo'),
            'status' => $request->input('status'),
        ];

        $paginator = $this->service->paginate(
            $filters,
            $request->user(),
            ApiPagination::limit($request),
        );

        return ApiResponse::paginated(
            $paginator,
            AttendanceResource::collection($paginator->items())->resolve($request),
        );
    }

    public function roster(Request $request): JsonResponse
    {
        $request->merge([
            'class_id' => $request->input('class_id') ?? $request->input('classId'),
            'schedule_id' => $request->input('schedule_id') ?? $request->input('scheduleId'),
            'date' => $request->input('date') ?? $request->input('attendance_date') ?? $request->input('attendanceDate'),
        ]);

        $validated = $request->validate([
            'class_id' => ['required', 'integer', Rule::exists('classes', 'id')->whereNull('deleted_at')],
            'schedule_id' => ['nullable', 'integer', Rule::exists('schedules', 'id')->whereNull('deleted_at')],
            'date' => ['nullable', 'date'],
        ]);

        $date = (string) ($validated['date'] ?? now((string) config('sms.display_timezone', 'Asia/Phnom_Penh'))->toDateString());
        $scheduleId = isset($validated['schedule_id']) ? (int) $validated['schedule_id'] : null;

        $roster = $this->service->getRoster(
            $request->user(),
            (int) $validated['class_id'],
            $date,
            $scheduleId,
        )->map(function (array $row) use ($request): array {
            return [
                'enrollmentId' => $row['enrollmentId'],
                'rollNumber' => $row['rollNumber'],
                'student' => $row['student'] ? (new StudentResource($row['student']))->resolve($request) : null,
                'attendanceId' => $row['attendanceId'],
                'status' => $row['status'],
                'note' => $row['note'],
            ];
        })->values();

        return ApiResponse::success([
            'classId' => (int) $validated['class_id'],
            'scheduleId' => $scheduleId,
            'attendanceDate' => $date,
            'records' => $roster,
        ]);
    }

    public function batch(BatchAttendanceRequest $request): JsonResponse
    {
        $saved = $this->service->batchUpsert($request->user(), $request->validated());

        return ApiResponse::success(
            AttendanceResource::collection($saved)->resolve($request),
            "បានរក្សាទុកវត្តមានសិស្សចំនួន {$saved->count()} នាក់ដោយជោគជ័យ",
            201,
        );
    }

    public function update(UpdateAttendanceRequest $request, Attendance $attendance): JsonResponse
    {
        $updated = $this->service->updateSingle($request->user(), $attendance, $request->validated());

        return ApiResponse::success(
            (new AttendanceResource($updated))->resolve($request),
            'បានកែប្រែវត្តមានដោយជោគជ័យ',
        );
    }

    public function studentSummary(Request $request, Student $student): JsonResponse
    {
        $academicYearId = $request->input('academic_year_id') ?? $request->input('academicYearId');
        $dateFrom = $request->input('date_from') ?? $request->input('dateFrom');
        $dateTo = $request->input('date_to') ?? $request->input('dateTo');

        $summary = $this->service->studentSummary(
            $request->user(),
            $student,
            $academicYearId !== null && $academicYearId !== '' ? (int) $academicYearId : null,
            $dateFrom ? (string) $dateFrom : null,
            $dateTo ? (string) $dateTo : null,
        );

        return ApiResponse::success($summary);
    }
}
