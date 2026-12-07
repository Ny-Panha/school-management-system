<?php

namespace App\Http\Controllers\Api\V1;

use App\Exceptions\BusinessRuleException;
use App\Http\Controllers\Controller;
use App\Http\Requests\BatchGradeRequest;
use App\Http\Requests\LockGradesRequest;
use App\Http\Requests\PublishGradesRequest;
use App\Http\Requests\UpdateGradeRequest;
use App\Http\Resources\GradeResource;
use App\Models\AcademicYear;
use App\Models\Grade;
use App\Models\Student;
use App\Services\GradeService;
use App\Support\ApiPagination;
use App\Support\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class GradeController extends Controller
{
    public function __construct(private readonly GradeService $service) {}

    public function index(Request $request): JsonResponse
    {
        $filters = [
            'class_id' => $request->input('class_id') ?? $request->input('classId'),
            'subject_id' => $request->input('subject_id') ?? $request->input('subjectId'),
            'student_id' => $request->input('student_id') ?? $request->input('studentId'),
            'enrollment_id' => $request->input('enrollment_id') ?? $request->input('enrollmentId'),
            'term_code' => $request->input('term_code') ?? $request->input('termCode'),
            'assessment_type' => $request->input('assessment_type') ?? $request->input('assessmentType'),
        ];

        $paginator = $this->service->paginate(
            $filters,
            $request->user(),
            ApiPagination::limit($request, 25),
        );

        return ApiResponse::paginated(
            $paginator,
            GradeResource::collection($paginator->items())->resolve($request),
        );
    }

    public function batch(BatchGradeRequest $request): JsonResponse
    {
        $saved = $this->service->batchUpsert($request->user(), $request->validated());

        return ApiResponse::success(
            GradeResource::collection($saved)->resolve($request),
            "បានរក្សាទុកពិន្ទុចំនួន {$saved->count()} កំណត់ត្រាដោយជោគជ័យ",
            201,
        );
    }

    public function update(UpdateGradeRequest $request, Grade $grade): JsonResponse
    {
        $updated = $this->service->updateSingle($request->user(), $grade, $request->validated());

        return ApiResponse::success(
            (new GradeResource($updated))->resolve($request),
            'បានកែប្រែពិន្ទុដោយជោគជ័យ',
        );
    }

    public function publish(PublishGradesRequest $request): JsonResponse
    {
        $count = $this->service->publish($request->user(), $request->validated());

        return ApiResponse::success(
            ['updatedCount' => $count],
            "បានផ្សព្វផ្សាយពិន្ទុចំនួន {$count} កំណត់ត្រាដោយជោគជ័យ",
        );
    }

    public function lock(LockGradesRequest $request): JsonResponse
    {
        $count = $this->service->lock($request->validated());

        return ApiResponse::success(
            ['updatedCount' => $count],
            "បានធ្វើបច្ចុប្បន្នភាពការចាក់សោពិន្ទុចំនួន {$count} កំណត់ត្រា",
        );
    }

    public function transcript(Request $request, Student $student): JsonResponse
    {
        $yearParam = $request->input('academic_year_id') ?? $request->input('academicYearId');
        $academicYearId = $yearParam !== null && $yearParam !== ''
            ? (int) $yearParam
            : (int) (AcademicYear::query()->where('is_current', true)->value('id') ?: AcademicYear::query()->value('id'));

        if ($academicYearId <= 0) {
            throw new BusinessRuleException(422, 'VALIDATION_ERROR', 'សូមជ្រើសរើសឆ្នាំសិក្សាជាមុនសិន');
        }

        $term = $request->input('term_code') ?? $request->input('termCode');
        $transcript = $this->service->studentTranscript(
            $request->user(),
            $student,
            $academicYearId,
            $term !== null && $term !== '' ? (string) $term : null,
        );

        return ApiResponse::success($transcript);
    }
}
