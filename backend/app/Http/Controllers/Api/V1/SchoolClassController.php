<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreSchoolClassRequest;
use App\Http\Requests\UpdateSchoolClassRequest;
use App\Http\Resources\SchoolClassResource;
use App\Models\SchoolClass;
use App\Services\SchoolClassService;
use App\Support\ApiPagination;
use App\Support\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class SchoolClassController extends Controller
{
    public function __construct(private readonly SchoolClassService $service) {}

    public function index(Request $request): JsonResponse
    {
        $filters = [
            'search' => $request->input('search'),
            'academic_year_id' => $request->input('academic_year_id') ?? $request->input('academicYearId'),
            'grade_level' => $request->input('grade_level') ?? $request->input('gradeLevel'),
            'homeroom_teacher_id' => $request->input('homeroom_teacher_id') ?? $request->input('homeroomTeacherId'),
        ];

        $paginator = $this->service->paginate(
            $filters,
            $request->user(),
            ApiPagination::limit($request),
        );

        return ApiResponse::paginated(
            $paginator,
            SchoolClassResource::collection($paginator->items())->resolve($request),
        );
    }

    public function show(Request $request, SchoolClass $schoolClass): JsonResponse
    {
        if (! $this->service->canView($request->user(), $schoolClass)) {
            return ApiResponse::error('FORBIDDEN', 'អ្នកមិនមានសិទ្ធិមើលថ្នាក់រៀននេះទេ', 403);
        }

        $schoolClass->load(['academicYear', 'homeroomTeacher.user'])
            ->loadCount([
                'enrollments as active_enrollments_count' => fn ($q) => $q->where('status', 'ACTIVE'),
            ]);

        return ApiResponse::success(
            (new SchoolClassResource($schoolClass))->resolve($request),
            'OK',
        );
    }

    public function store(StoreSchoolClassRequest $request): JsonResponse
    {
        $class = $this->service->create($request->validated());

        return ApiResponse::success(
            (new SchoolClassResource($class))->resolve($request),
            'បានបង្កើតថ្នាក់រៀនថ្មីដោយជោគជ័យ',
            201,
        );
    }

    public function update(UpdateSchoolClassRequest $request, SchoolClass $schoolClass): JsonResponse
    {
        $class = $this->service->update($schoolClass, $request->validated());

        return ApiResponse::success(
            (new SchoolClassResource($class))->resolve($request),
            'បានកែប្រែថ្នាក់រៀនដោយជោគជ័យ',
        );
    }

    public function destroy(SchoolClass $schoolClass): JsonResponse
    {
        $this->service->delete($schoolClass);

        return ApiResponse::success(null, 'បានលុបថ្នាក់រៀនដោយជោគជ័យ');
    }
}
