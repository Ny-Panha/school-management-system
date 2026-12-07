<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreExamSessionRequest;
use App\Http\Requests\UpdateExamSessionRequest;
use App\Models\ExamSession;
use App\Models\Subject;
use App\Services\ExamSessionService;
use App\Services\SchoolClassService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ExamSessionController extends Controller
{
    public function __construct(
        private readonly ExamSessionService $service,
        private readonly SchoolClassService $classService,
    ) {}

    public function index(Request $request): View
    {
        $actor = $request->user();
        $examSessions = $this->service->paginate(
            $request->only(['class_id', 'subject_id', 'term', 'status']),
            $actor,
            limit: 20,
        );

        $classes = $this->classService->scopedQuery($actor)->with('academicYear')->orderBy('code')->get();
        $subjects = Subject::query()->orderBy('code')->get();

        return view('pages.exam-sessions.index', [
            'examSessions' => $examSessions,
            'classes' => $classes,
            'subjects' => $subjects,
        ]);
    }

    public function store(StoreExamSessionRequest $request): RedirectResponse
    {
        $this->service->create($request->user(), $request->validated());

        return redirect()
            ->route('exam-sessions.index')
            ->with('success', 'បានបង្កើតកាលវិភាគប្រឡងដោយជោគជ័យ');
    }

    public function update(UpdateExamSessionRequest $request, ExamSession $examSession): RedirectResponse
    {
        $this->service->update($request->user(), $examSession, $request->validated());

        return redirect()
            ->route('exam-sessions.index')
            ->with('success', 'បានកែប្រែកាលវិភាគប្រឡងដោយជោគជ័យ');
    }

    public function destroy(Request $request, ExamSession $examSession): RedirectResponse
    {
        $this->service->delete($request->user(), $examSession);

        return redirect()
            ->route('exam-sessions.index')
            ->with('success', 'បានលុបកាលវិភាគប្រឡងដោយជោគជ័យ');
    }
}
