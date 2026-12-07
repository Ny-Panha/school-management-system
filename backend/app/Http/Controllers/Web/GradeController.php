<?php

namespace App\Http\Controllers\Web;

use App\Enums\EnrollmentStatus;
use App\Enums\UserRole;
use App\Http\Controllers\Controller;
use App\Http\Requests\BatchGradeRequest;
use App\Http\Requests\LockGradesRequest;
use App\Http\Requests\PublishGradesRequest;
use App\Models\AcademicYear;
use App\Models\Enrollment;
use App\Models\Student;
use App\Models\Subject;
use App\Services\GradeService;
use App\Services\SchoolClassService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class GradeController extends Controller
{
    public function __construct(
        private readonly GradeService $service,
        private readonly SchoolClassService $classService,
    ) {}

    public function index(Request $request): View
    {
        $actor = $request->user();
        $grades = $this->service->paginate(
            $request->only(['class_id', 'subject_id', 'term_code', 'assessment_type']),
            $actor,
            limit: 20,
        );

        $classes = $this->classService->scopedQuery($actor)->with('academicYear')->orderBy('code')->get();
        $subjects = Subject::query()->orderBy('code')->get();
        $enrollments = Enrollment::query()
            ->with(['student', 'schoolClass'])
            ->where('status', EnrollmentStatus::ACTIVE->value)
            ->when($classes->isNotEmpty(), fn ($q) => $q->whereIn('class_id', $classes->pluck('id')))
            ->orderBy('class_id')
            ->get();

        $academicYears = AcademicYear::query()->orderByDesc('is_current')->get();

        return view('pages.grades.index', [
            'grades' => $grades,
            'classes' => $classes,
            'subjects' => $subjects,
            'enrollments' => $enrollments,
            'academicYears' => $academicYears,
            'isAdmin' => $actor->role === UserRole::ADMIN,
        ]);
    }

    public function batch(BatchGradeRequest $request): RedirectResponse
    {
        $saved = $this->service->batchUpsert($request->user(), $request->validated());

        return redirect()
            ->route('grades.index')
            ->with('success', "បានរក្សាទុកពិន្ទុចំនួន {$saved->count()} កំណត់ត្រាដោយជោគជ័យ");
    }

    public function publish(PublishGradesRequest $request): RedirectResponse
    {
        $count = $this->service->publish($request->user(), $request->validated());

        return back()->with('success', "បានផ្សព្វផ្សាយពិន្ទុចំនួន {$count} កំណត់ត្រាដោយជោគជ័យ");
    }

    public function lock(LockGradesRequest $request): RedirectResponse
    {
        $count = $this->service->lock($request->validated());

        return back()->with('success', "បានធ្វើបច្ចុប្បន្នភាពការចាក់សោពិន្ទុចំនួន {$count} កំណត់ត្រា");
    }

    public function transcript(Request $request, Student $student): View
    {
        $academicYearId = $request->integer('academic_year_id')
            ?: (int) (AcademicYear::query()->where('is_current', true)->value('id') ?: AcademicYear::query()->value('id'));

        $term = $request->filled('term_code') ? (string) $request->input('term_code') : null;
        $transcript = $this->service->studentTranscript($request->user(), $student, $academicYearId, $term);
        $academicYears = AcademicYear::query()->orderByDesc('is_current')->get();

        return view('pages.grades.transcript', [
            'student' => $student->load('user'),
            'transcript' => $transcript,
            'academicYears' => $academicYears,
            'selectedYearId' => $academicYearId,
            'selectedTerm' => $term,
        ]);
    }
}
