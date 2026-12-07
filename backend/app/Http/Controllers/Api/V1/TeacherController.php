<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreTeacherRequest;
use App\Http\Requests\UpdateTeacherRequest;
use App\Http\Resources\TeacherResource;
use App\Models\Teacher;
use App\Services\PeopleService;
use App\Support\ApiPagination;
use App\Support\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class TeacherController extends Controller
{
    public function __construct(private readonly PeopleService $service) {}

    public function index(Request $request): JsonResponse
    {
        $paginator = $this->service->paginateTeachers(
            $request->only(['search', 'specialization']),
            ApiPagination::limit($request),
        );

        return ApiResponse::paginated(
            $paginator,
            TeacherResource::collection($paginator->items())->resolve($request),
        );
    }

    public function show(Request $request, Teacher $teacher): JsonResponse
    {
        $teacher->load('user')->loadCount('homeroomClasses');

        return ApiResponse::success(
            (new TeacherResource($teacher))->resolve($request),
            'OK',
        );
    }

    public function store(StoreTeacherRequest $request): JsonResponse
    {
        $teacher = $this->service->createTeacher($request->validated());

        return ApiResponse::success(
            (new TeacherResource($teacher))->resolve($request),
            'បានបង្កើតគ្រូបង្រៀនថ្មីដោយជោគជ័យ',
            201,
        );
    }

    public function update(UpdateTeacherRequest $request, Teacher $teacher): JsonResponse
    {
        $updated = $this->service->updateTeacher($teacher, $request->validated());

        return ApiResponse::success(
            (new TeacherResource($updated))->resolve($request),
            'បានកែប្រែព័ត៌មានគ្រូបង្រៀនដោយជោគជ័យ',
        );
    }

    public function destroy(Teacher $teacher): JsonResponse
    {
        $this->service->deleteTeacher($teacher);

        return ApiResponse::success(null, 'បានលុបគ្រូបង្រៀនដោយជោគជ័យ');
    }
}
