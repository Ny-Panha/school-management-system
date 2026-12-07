<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Http\Requests\GradeSubmissionRequest;
use App\Http\Requests\StoreAssignmentRequest;
use App\Models\Assignment;
use App\Models\Subject;
use App\Models\Submission;
use App\Services\AssignmentService;
use App\Services\SchoolClassService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class AssignmentController extends Controller
{
    public function __construct(
        private readonly AssignmentService $service,
        private readonly SchoolClassService $classService,
    ) {}

    public function index(Request $request): View
    {
        $actor = $request->user();
        $assignments = $this->service->paginate(
            $request->only(['class_id', 'subject_id', 'status']),
            $actor,
            limit: 20,
        );

        $classes = $this->classService->scopedQuery($actor)->with('academicYear')->orderBy('code')->get();
        $subjects = Subject::query()->orderBy('code')->get();

        return view('pages.assignments.index', [
            'assignments' => $assignments,
            'classes' => $classes,
            'subjects' => $subjects,
        ]);
    }

    public function show(Request $request, Assignment $assignment): View
    {
        $actor = $request->user();
        $submissions = $this->service->listSubmissions($actor, $assignment);
        $assignment->load(['schoolClass.academicYear', 'subject', 'teacher.user']);

        return view('pages.assignments.show', [
            'assignment' => $assignment,
            'submissions' => $submissions,
        ]);
    }

    public function store(StoreAssignmentRequest $request): RedirectResponse
    {
        $this->service->create($request->user(), $request->validated());

        return redirect()
            ->route('assignments.index')
            ->with('success', 'បានបង្កើតកិច្ចការផ្ទះដោយជោគជ័យ');
    }

    public function publish(Request $request, Assignment $assignment): RedirectResponse
    {
        $this->service->publish($request->user(), $assignment);

        return back()->with('success', 'បានផ្សព្វផ្សាយកិច្ចការផ្ទះដោយជោគជ័យ');
    }

    public function close(Request $request, Assignment $assignment): RedirectResponse
    {
        $this->service->close($request->user(), $assignment);

        return back()->with('success', 'បានបិទការប្រគល់កិច្ចការផ្ទះដោយជោគជ័យ');
    }

    public function destroy(Request $request, Assignment $assignment): RedirectResponse
    {
        $this->service->delete($request->user(), $assignment);

        return redirect()
            ->route('assignments.index')
            ->with('success', 'បានលុបកិច្ចការផ្ទះដោយជោគជ័យ');
    }

    public function grade(GradeSubmissionRequest $request, Submission $submission): RedirectResponse
    {
        $graded = $this->service->gradeSubmission($request->user(), $submission, $request->validated());

        return redirect()
            ->route('assignments.show', $graded->assignment_id)
            ->with('success', 'បានដាក់ពិន្ទុកិច្ចការផ្ទះដោយជោគជ័យ');
    }
}
