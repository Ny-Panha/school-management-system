<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreScheduleRequest;
use App\Http\Requests\UpdateScheduleRequest;
use App\Http\Resources\ScheduleResource;
use App\Models\Schedule;
use App\Services\ScheduleService;
use App\Support\ApiPagination;
use App\Support\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ScheduleController extends Controller
{
    public function __construct(private readonly ScheduleService $service) {}

    public function index(Request $request): JsonResponse
    {
        $filters = [
            'class_id' => $request->input('class_id') ?? $request->input('classId'),
            'teacher_id' => $request->input('teacher_id') ?? $request->input('teacherId'),
            'academic_year_id' => $request->input('academic_year_id') ?? $request->input('academicYearId'),
            'day_of_week' => $request->input('day_of_week') ?? $request->input('dayOfWeek'),
            'student_id' => $request->input('student_id') ?? $request->input('studentId'),
        ];

        $paginator = $this->service->paginate(
            $filters,
            $request->user(),
            ApiPagination::limit($request, 50),
        );

        return ApiResponse::paginated(
            $paginator,
            ScheduleResource::collection($paginator->items())->resolve($request),
        );
    }

    public function store(StoreScheduleRequest $request): JsonResponse
    {
        $schedule = $this->service->create($request->validated());

        return ApiResponse::success(
            (new ScheduleResource($schedule))->resolve($request),
            'បានបន្ថែមម៉ោងសិក្សាក្នុងកាលវិភាគដោយជោគជ័យ',
            201,
        );
    }

    public function update(UpdateScheduleRequest $request, Schedule $schedule): JsonResponse
    {
        $updated = $this->service->update($schedule, $request->validated());

        return ApiResponse::success(
            (new ScheduleResource($updated))->resolve($request),
            'បានកែប្រែម៉ោងសិក្សាដោយជោគជ័យ',
        );
    }

    public function destroy(Schedule $schedule): JsonResponse
    {
        $this->service->delete($schedule);

        return ApiResponse::success(null, 'បានលុបម៉ោងសិក្សាដោយជោគជ័យ');
    }
}
