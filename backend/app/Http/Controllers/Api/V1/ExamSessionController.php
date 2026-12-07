<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreExamSessionRequest;
use App\Http\Requests\UpdateExamSessionRequest;
use App\Http\Resources\ExamSessionResource;
use App\Models\ExamSession;
use App\Services\ExamSessionService;
use App\Support\ApiPagination;
use App\Support\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ExamSessionController extends Controller
{
    public function __construct(private readonly ExamSessionService $service) {}

    public function index(Request $request): JsonResponse
    {
        $filters = [
            'academic_year_id' => $request->input('academic_year_id') ?? $request->input('academicYearId'),
            'class_id' => $request->input('class_id') ?? $request->input('classId'),
            'subject_id' => $request->input('subject_id') ?? $request->input('subjectId'),
            'term' => $request->input('term'),
            'status' => $request->input('status'),
            'student_id' => $request->input('student_id') ?? $request->input('studentId'),
        ];

        $paginator = $this->service->paginate(
            $filters,
            $request->user(),
            ApiPagination::limit($request),
        );

        return ApiResponse::paginated(
            $paginator,
            ExamSessionResource::collection($paginator->items())->resolve($request),
        );
    }

    public function store(StoreExamSessionRequest $request): JsonResponse
    {
        $session = $this->service->create($request->user(), $request->validated());

        return ApiResponse::success(
            (new ExamSessionResource($session))->resolve($request),
            'បានបង្កើតកាលវិភាគប្រឡងដោយជោគជ័យ',
            201,
        );
    }

    public function update(UpdateExamSessionRequest $request, ExamSession $examSession): JsonResponse
    {
        $updated = $this->service->update($request->user(), $examSession, $request->validated());

        return ApiResponse::success(
            (new ExamSessionResource($updated))->resolve($request),
            'បានកែប្រែកាលវិភាគប្រឡងដោយជោគជ័យ',
        );
    }

    public function destroy(Request $request, ExamSession $examSession): JsonResponse
    {
        $this->service->delete($request->user(), $examSession);

        return ApiResponse::success(null, 'បានលុបកាលវិភាគប្រឡងដោយជោគជ័យ');
    }
}
