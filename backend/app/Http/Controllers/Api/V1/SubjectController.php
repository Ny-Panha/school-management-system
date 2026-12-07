<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreSubjectRequest;
use App\Http\Requests\UpdateSubjectRequest;
use App\Http\Resources\SubjectResource;
use App\Models\Subject;
use App\Services\SubjectService;
use App\Support\ApiPagination;
use App\Support\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class SubjectController extends Controller
{
    public function __construct(private readonly SubjectService $service) {}

    public function index(Request $request): JsonResponse
    {
        $paginator = $this->service->paginate(
            $request->only('search'),
            ApiPagination::limit($request),
        );

        return ApiResponse::paginated(
            $paginator,
            SubjectResource::collection($paginator->items())->resolve($request),
        );
    }

    public function store(StoreSubjectRequest $request): JsonResponse
    {
        $subject = $this->service->create($request->validated());

        return ApiResponse::success(
            (new SubjectResource($subject))->resolve($request),
            'បានបង្កើតមុខវិជ្ជាថ្មីដោយជោគជ័យ',
            201,
        );
    }

    public function update(UpdateSubjectRequest $request, Subject $subject): JsonResponse
    {
        $updated = $this->service->update($subject, $request->validated());

        return ApiResponse::success(
            (new SubjectResource($updated))->resolve($request),
            'បានកែប្រែមុខវិជ្ជាដោយជោគជ័យ',
        );
    }

    public function destroy(Subject $subject): JsonResponse
    {
        $this->service->delete($subject);

        return ApiResponse::success(null, 'បានលុបមុខវិជ្ជាដោយជោគជ័យ');
    }
}
