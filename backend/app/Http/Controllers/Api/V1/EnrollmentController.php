<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\BulkStoreEnrollmentRequest;
use App\Http\Requests\StoreEnrollmentRequest;
use App\Http\Requests\UpdateEnrollmentRequest;
use App\Http\Resources\EnrollmentResource;
use App\Models\Enrollment;
use App\Services\EnrollmentService;
use App\Support\ApiPagination;
use App\Support\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class EnrollmentController extends Controller
{
    public function __construct(private readonly EnrollmentService $service) {}

    public function index(Request $request): JsonResponse
    {
        $filters = [
            'search' => $request->input('search'),
            'academic_year_id' => $request->input('academic_year_id') ?? $request->input('academicYearId'),
            'class_id' => $request->input('class_id') ?? $request->input('classId'),
            'student_id' => $request->input('student_id') ?? $request->input('studentId'),
            'status' => $request->input('status'),
        ];

        $paginator = $this->service->paginate(
            $filters,
            $request->user(),
            ApiPagination::limit($request),
        );

        return ApiResponse::paginated(
            $paginator,
            EnrollmentResource::collection($paginator->items())->resolve($request),
        );
    }

    public function store(StoreEnrollmentRequest $request): JsonResponse
    {
        $enrollment = $this->service->enrollSingle($request->validated());

        return ApiResponse::success(
            (new EnrollmentResource($enrollment))->resolve($request),
            'បានចុះឈ្មោះសិស្សចូលថ្នាក់ដោយជោគជ័យ',
            201,
        );
    }

    public function bulkStore(BulkStoreEnrollmentRequest $request): JsonResponse
    {
        $created = $this->service->enrollBulk($request->validated());

        return ApiResponse::success(
            EnrollmentResource::collection($created)->resolve($request),
            "បានចុះឈ្មោះសិស្សចំនួន {$created->count()} នាក់ដោយជោគជ័យ",
            201,
        );
    }

    public function update(UpdateEnrollmentRequest $request, Enrollment $enrollment): JsonResponse
    {
        $updated = $this->service->update($enrollment, $request->validated());

        return ApiResponse::success(
            (new EnrollmentResource($updated))->resolve($request),
            'បានធ្វើបច្ចុប្បន្នភាពការចុះឈ្មោះដោយជោគជ័យ',
        );
    }

    public function destroy(Enrollment $enrollment): JsonResponse
    {
        $this->service->delete($enrollment);

        return ApiResponse::success(null, 'បានលុបការចុះឈ្មោះដោយជោគជ័យ');
    }
}
