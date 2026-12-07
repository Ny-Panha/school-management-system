<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\LinkStudentParentRequest;
use App\Http\Requests\StoreStudentRequest;
use App\Http\Requests\UpdateStudentRequest;
use App\Http\Resources\StudentResource;
use App\Models\ParentProfile;
use App\Models\Student;
use App\Services\PeopleService;
use App\Support\ApiPagination;
use App\Support\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class StudentController extends Controller
{
    public function __construct(private readonly PeopleService $service) {}

    public function index(Request $request): JsonResponse
    {
        $filters = [
            'search' => $request->input('search'),
            'class_id' => $request->input('class_id') ?? $request->input('classId'),
            'academic_year_id' => $request->input('academic_year_id') ?? $request->input('academicYearId'),
            'gender' => $request->input('gender'),
        ];

        $paginator = $this->service->paginateStudents(
            $filters,
            $request->user(),
            ApiPagination::limit($request),
        );

        return ApiResponse::paginated(
            $paginator,
            StudentResource::collection($paginator->items())->resolve($request),
        );
    }

    public function show(Request $request, Student $student): JsonResponse
    {
        if (! $this->service->canViewStudent($request->user(), $student)) {
            return ApiResponse::error('FORBIDDEN', 'អ្នកមិនមានសិទ្ធិមើលទិន្នន័យសិស្សនេះទេ', 403);
        }

        $student->load(['user', 'studentParents.parentProfile.user']);

        return ApiResponse::success(
            (new StudentResource($student))->resolve($request),
            'OK',
        );
    }

    public function store(StoreStudentRequest $request): JsonResponse
    {
        $student = $this->service->createStudent($request->validated());

        return ApiResponse::success(
            (new StudentResource($student))->resolve($request),
            'បានបង្កើតសិស្សថ្មីដោយជោគជ័យ',
            201,
        );
    }

    public function update(UpdateStudentRequest $request, Student $student): JsonResponse
    {
        $updated = $this->service->updateStudent($student, $request->validated());

        return ApiResponse::success(
            (new StudentResource($updated))->resolve($request),
            'បានកែប្រែព័ត៌មានសិស្សដោយជោគជ័យ',
        );
    }

    public function destroy(Student $student): JsonResponse
    {
        $this->service->deleteStudent($student);

        return ApiResponse::success(null, 'បានលុបសិស្សដោយជោគជ័យ');
    }

    public function linkParent(LinkStudentParentRequest $request, Student $student): JsonResponse
    {
        $link = $this->service->linkParent($student, $request->validated());

        return ApiResponse::success([
            'id' => $link->id,
            'studentId' => $link->student_id,
            'parentId' => $link->parent_id,
            'relationship' => $link->relationship?->value ?? $link->relationship,
            'isPrimary' => (bool) $link->is_primary,
            'receiveAlerts' => (bool) $link->receive_alerts,
        ], 'បានភ្ជាប់អាណាព្យាបាលដោយជោគជ័យ', 201);
    }

    public function unlinkParent(Student $student, ParentProfile $parent): JsonResponse
    {
        $this->service->unlinkParent($student, $parent);

        return ApiResponse::success(null, 'បានផ្តាច់ទំនាក់ទំនងអាណាព្យាបាលដោយជោគជ័យ');
    }
}
