<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Http\Requests\BatchAttendanceRequest;
use App\Http\Requests\UpdateAttendanceRequest;
use App\Models\Attendance;
use App\Models\Schedule;
use App\Services\AttendanceService;
use App\Services\SchoolClassService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class AttendanceController extends Controller
{
    public function __construct(
        private readonly AttendanceService $service,
        private readonly SchoolClassService $classService,
    ) {}

    public function index(Request $request): View
    {
        $actor = $request->user();
        $classes = $this->classService->scopedQuery($actor)->with('academicYear')->orderBy('code')->get();

        $selectedClassId = $request->integer('class_id') ?: ($classes->first()?->id ?? null);
        $selectedDate = (string) ($request->input('date') ?: now((string) config('sms.display_timezone', 'Asia/Phnom_Penh'))->toDateString());
        $selectedScheduleId = $request->filled('schedule_id') ? $request->integer('schedule_id') : null;

        $roster = collect();
        $schedules = collect();

        if ($selectedClassId) {
            $schedules = Schedule::query()
                ->with('subject')
                ->where('class_id', $selectedClassId)
                ->orderBy('day_of_week')
                ->orderBy('start_time')
                ->get();

            $roster = $this->service->getRoster($actor, $selectedClassId, $selectedDate, $selectedScheduleId);
        }

        $history = $this->service->paginate(
            $request->only(['class_id', 'status', 'date_from', 'date_to']),
            $actor,
            limit: 15,
        );

        return view('pages.attendance.index', [
            'classes' => $classes,
            'schedules' => $schedules,
            'selectedClassId' => $selectedClassId,
            'selectedDate' => $selectedDate,
            'selectedScheduleId' => $selectedScheduleId,
            'roster' => $roster,
            'history' => $history,
        ]);
    }

    public function batch(BatchAttendanceRequest $request): RedirectResponse
    {
        $saved = $this->service->batchUpsert($request->user(), $request->validated());

        return redirect()
            ->route('attendance.index', [
                'class_id' => $request->input('class_id'),
                'schedule_id' => $request->input('schedule_id'),
                'date' => $request->input('attendance_date'),
            ])
            ->with('success', "បានរក្សាទុកវត្តមានសិស្សចំនួន {$saved->count()} នាក់ដោយជោគជ័យ");
    }

    public function update(UpdateAttendanceRequest $request, Attendance $attendance): RedirectResponse
    {
        $this->service->updateSingle($request->user(), $attendance, $request->validated());

        return back()->with('success', 'បានកែប្រែវត្តមានដោយជោគជ័យ');
    }
}
