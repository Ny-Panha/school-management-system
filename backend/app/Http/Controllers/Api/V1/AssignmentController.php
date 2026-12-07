<?php

namespace App\Http\Controllers\Api\V1;

use App\Exceptions\BusinessRuleException;
use App\Http\Controllers\Controller;
use App\Http\Requests\GradeSubmissionRequest;
use App\Http\Requests\StoreAssignmentRequest;
use App\Http\Requests\SubmitAssignmentRequest;
use App\Http\Requests\UpdateAssignmentRequest;
use App\Http\Resources\AssignmentResource;
use App\Http\Resources\SubmissionResource;
use App\Models\Assignment;
use App\Models\Submission;
use App\Services\AssignmentService;
use App\Support\ApiPagination;
use App\Support\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class AssignmentController extends Controller
{
    public function __construct(private readonly AssignmentService $service) {}

    public function index(Request $request): JsonResponse
    {
        $filters = [
            'academic_year_id' => $request->input('academic_year_id') ?? $request->input('academicYearId'),
            'class_id' => $request->input('class_id') ?? $request->input('classId'),
            'subject_id' => $request->input('subject_id') ?? $request->input('subjectId'),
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
            AssignmentResource::collection($paginator->items())->resolve($request),
        );
    }

    public function show(Request $request, Assignment $assignment): JsonResponse
    {
        $actor = $request->user();
        if (! $this->service->canViewAssignment($actor, $assignment)) {
            throw new BusinessRuleException(403, 'FORBIDDEN', 'អ្នកមិនមានសិទ្ធិមើលកិច្ចការផ្ទះនេះទេ');
        }

        $assignment->load(['academicYear', 'schoolClass', 'subject', 'teacher.user']);
        if ($actor->student) {
            $assignment->load(['submissions' => fn ($q) => $q->where('student_id', $actor->student->id)]);
        }

        return ApiResponse::success((new AssignmentResource($assignment))->resolve($request));
    }

    public function store(StoreAssignmentRequest $request): JsonResponse
    {
        $assignment = $this->service->create($request->user(), $request->validated());

        return ApiResponse::success(
            (new AssignmentResource($assignment))->resolve($request),
            'បានបង្កើតកិច្ចការផ្ទះដោយជោគជ័យ',
            201,
        );
    }

    public function update(UpdateAssignmentRequest $request, Assignment $assignment): JsonResponse
    {
        $updated = $this->service->update($request->user(), $assignment, $request->validated());

        return ApiResponse::success(
            (new AssignmentResource($updated))->resolve($request),
            'បានកែប្រែកិច្ចការផ្ទះដោយជោគជ័យ',
        );
    }

    public function destroy(Request $request, Assignment $assignment): JsonResponse
    {
        $this->service->delete($request->user(), $assignment);

        return ApiResponse::success(null, 'បានលុបកិច្ចការផ្ទះដោយជោគជ័យ');
    }

    public function publish(Request $request, Assignment $assignment): JsonResponse
    {
        $published = $this->service->publish($request->user(), $assignment);

        return ApiResponse::success(
            (new AssignmentResource($published))->resolve($request),
            'បានផ្សព្វផ្សាយកិច្ចការផ្ទះទៅសិស្សដោយជោគជ័យ',
        );
    }

    public function close(Request $request, Assignment $assignment): JsonResponse
    {
        $closed = $this->service->close($request->user(), $assignment);

        return ApiResponse::success(
            (new AssignmentResource($closed))->resolve($request),
            'បានបិទការប្រគល់កិច្ចការផ្ទះដោយជោគជ័យ',
        );
    }

    public function submissions(Request $request, Assignment $assignment): JsonResponse
    {
        $items = $this->service->listSubmissions($request->user(), $assignment);

        return ApiResponse::success(
            SubmissionResource::collection($items)->resolve($request),
        );
    }

    public function submit(SubmitAssignmentRequest $request, Assignment $assignment): JsonResponse
    {
        $submission = $this->service->submit($request->user(), $assignment, $request->validated());

        return ApiResponse::success(
            (new SubmissionResource($submission))->resolve($request),
            'បានប្រគល់កិច្ចការផ្ទះដោយជោគជ័យ',
            201,
        );
    }

    public function grade(GradeSubmissionRequest $request, Submission $submission): JsonResponse
    {
        $graded = $this->service->gradeSubmission($request->user(), $submission, $request->validated());

        return ApiResponse::success(
            (new SubmissionResource($graded))->resolve($request),
            'បានដាក់ពិន្ទុកិច្ចការផ្ទះដោយជោគជ័យ',
        );
    }
}
