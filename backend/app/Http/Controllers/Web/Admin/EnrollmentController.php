<?php

namespace App\Http\Controllers\Web\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\BulkStoreEnrollmentRequest;
use App\Http\Requests\StoreEnrollmentRequest;
use App\Http\Requests\UpdateEnrollmentRequest;
use App\Models\AcademicYear;
use App\Models\Enrollment;
use App\Models\SchoolClass;
use App\Models\Student;
use App\Services\EnrollmentService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class EnrollmentController extends Controller
{
    public function __construct(private readonly EnrollmentService $service) {}

    public function index(Request $request): View
    {
        $enrollments = $this->service->paginate(
            $request->only(['search', 'academic_year_id', 'class_id', 'status']),
            $request->user(),
        );

        $academicYears = AcademicYear::query()->orderByDesc('is_current')->orderByDesc('start_date')->get();
        $classes = SchoolClass::query()->with('academicYear')->orderByDesc('id')->get();
        $students = Student::query()->with('user')->orderBy('first_name')->get();

        return view('pages.admin.enrollments.index', [
            'enrollments' => $enrollments,
            'academicYears' => $academicYears,
            'classes' => $classes,
            'students' => $students,
        ]);
    }

    public function store(StoreEnrollmentRequest $request): RedirectResponse
    {
        $this->service->enrollSingle($request->validated());

        return redirect()
            ->route('admin.enrollments.index')
            ->with('success', 'បានចុះឈ្មោះសិស្សចូលថ្នាក់រៀនដោយជោគជ័យ');
    }

    public function bulkStore(BulkStoreEnrollmentRequest $request): RedirectResponse
    {
        $created = $this->service->enrollBulk($request->validated());

        return redirect()
            ->route('admin.enrollments.index')
            ->with('success', "បានចុះឈ្មោះសិស្សចំនួន {$created->count()} នាក់ចូលថ្នាក់ដោយជោគជ័យ");
    }

    public function update(UpdateEnrollmentRequest $request, Enrollment $enrollment): RedirectResponse
    {
        $this->service->update($enrollment, $request->validated());

        return redirect()
            ->route('admin.enrollments.index')
            ->with('success', 'បានធ្វើបច្ចុប្បន្នភាពការចុះឈ្មោះដោយជោគជ័យ');
    }

    public function destroy(Enrollment $enrollment): RedirectResponse
    {
        $this->service->delete($enrollment);

        return redirect()
            ->route('admin.enrollments.index')
            ->with('success', 'បានលុបការចុះឈ្មោះដោយជោគជ័យ');
    }
}
