<?php

namespace App\Http\Controllers\Web;

use App\Enums\UserRole;
use App\Http\Controllers\Controller;
use App\Http\Requests\StoreScheduleRequest;
use App\Http\Requests\UpdateScheduleRequest;
use App\Models\Schedule;
use App\Models\Subject;
use App\Models\Teacher;
use App\Services\ScheduleService;
use App\Services\SchoolClassService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ScheduleController extends Controller
{
    public function __construct(
        private readonly ScheduleService $service,
        private readonly SchoolClassService $classService,
    ) {}

    public function index(Request $request): View
    {
        $actor = $request->user();
        $schedules = $this->service->paginate(
            $request->only(['class_id', 'teacher_id', 'day_of_week']),
            $actor,
            limit: 100,
        );

        $classes = $this->classService->scopedQuery($actor)->with('academicYear')->orderBy('code')->get();
        $subjects = Subject::query()->orderBy('code')->get();
        $teachers = Teacher::query()->with('user')->orderBy('first_name')->get();

        return view('pages.schedules.index', [
            'schedules' => $schedules,
            'classes' => $classes,
            'subjects' => $subjects,
            'teachers' => $teachers,
            'isAdmin' => $actor->role === UserRole::ADMIN,
        ]);
    }

    public function store(StoreScheduleRequest $request): RedirectResponse
    {
        $this->service->create($request->validated());

        return redirect()
            ->route('schedules.index', $request->only('class_id'))
            ->with('success', 'បានបន្ថែមម៉ោងសិក្សាក្នុងកាលវិភាគដោយជោគជ័យ');
    }

    public function update(UpdateScheduleRequest $request, Schedule $schedule): RedirectResponse
    {
        $this->service->update($schedule, $request->validated());

        return redirect()
            ->route('schedules.index', ['class_id' => $schedule->class_id])
            ->with('success', 'បានកែប្រែម៉ោងសិក្សាដោយជោគជ័យ');
    }

    public function destroy(Schedule $schedule): RedirectResponse
    {
        $this->service->delete($schedule);

        return redirect()
            ->route('schedules.index')
            ->with('success', 'បានលុបម៉ោងសិក្សាដោយជោគជ័យ');
    }
}
