<?php

namespace App\Http\Controllers\Web\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreSchoolClassRequest;
use App\Http\Requests\UpdateSchoolClassRequest;
use App\Models\AcademicYear;
use App\Models\SchoolClass;
use App\Models\Teacher;
use App\Services\SchoolClassService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class SchoolClassController extends Controller
{
    public function __construct(private readonly SchoolClassService $service) {}

    public function index(Request $request): View
    {
        $classes = $this->service->paginate(
            $request->only(['search', 'academic_year_id', 'grade_level']),
            $request->user(),
        );

        $academicYears = AcademicYear::query()->orderByDesc('is_current')->orderByDesc('start_date')->get();
        $teachers = Teacher::query()->with('user')->orderBy('first_name')->get();

        return view('pages.admin.classes.index', [
            'classes' => $classes,
            'academicYears' => $academicYears,
            'teachers' => $teachers,
        ]);
    }

    public function store(StoreSchoolClassRequest $request): RedirectResponse
    {
        $this->service->create($request->validated());

        return redirect()
            ->route('admin.classes.index')
            ->with('success', 'បានបង្កើតថ្នាក់រៀនថ្មីដោយជោគជ័យ');
    }

    public function update(UpdateSchoolClassRequest $request, SchoolClass $schoolClass): RedirectResponse
    {
        $this->service->update($schoolClass, $request->validated());

        return redirect()
            ->route('admin.classes.index')
            ->with('success', 'បានរក្សាទុកការកែប្រែថ្នាក់រៀនដោយជោគជ័យ');
    }

    public function destroy(SchoolClass $schoolClass): RedirectResponse
    {
        $this->service->delete($schoolClass);

        return redirect()
            ->route('admin.classes.index')
            ->with('success', 'បានលុបថ្នាក់រៀនដោយជោគជ័យ');
    }
}
