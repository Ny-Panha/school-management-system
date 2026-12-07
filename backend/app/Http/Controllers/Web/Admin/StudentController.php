<?php

namespace App\Http\Controllers\Web\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\LinkStudentParentRequest;
use App\Http\Requests\StoreStudentRequest;
use App\Http\Requests\UpdateStudentRequest;
use App\Models\ParentProfile;
use App\Models\SchoolClass;
use App\Models\Student;
use App\Services\PeopleService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class StudentController extends Controller
{
    public function __construct(private readonly PeopleService $service) {}

    public function index(Request $request): View
    {
        $students = $this->service->paginateStudents(
            $request->only(['search', 'class_id', 'gender']),
            $request->user(),
        );

        $classes = SchoolClass::query()->with('academicYear')->orderByDesc('id')->get();
        $parents = ParentProfile::query()->with('user')->orderBy('first_name')->get();

        return view('pages.admin.students.index', [
            'students' => $students,
            'classes' => $classes,
            'parents' => $parents,
        ]);
    }

    public function store(StoreStudentRequest $request): RedirectResponse
    {
        $this->service->createStudent($request->validated());

        return redirect()
            ->route('admin.students.index')
            ->with('success', 'បានបង្កើតគណនី និងប្រវត្តិរូបសិស្សដោយជោគជ័យ');
    }

    public function update(UpdateStudentRequest $request, Student $student): RedirectResponse
    {
        $this->service->updateStudent($student, $request->validated());

        return redirect()
            ->route('admin.students.index')
            ->with('success', 'បានកែប្រែព័ត៌មានសិស្សដោយជោគជ័យ');
    }

    public function destroy(Student $student): RedirectResponse
    {
        $this->service->deleteStudent($student);

        return redirect()
            ->route('admin.students.index')
            ->with('success', 'បានលុបសិស្សដោយជោគជ័យ');
    }

    public function linkParent(LinkStudentParentRequest $request, Student $student): RedirectResponse
    {
        $this->service->linkParent($student, $request->validated());

        return redirect()
            ->route('admin.students.index')
            ->with('success', 'បានភ្ជាប់អាណាព្យាបាលជាមួយសិស្សដោយជោគជ័យ');
    }

    public function unlinkParent(Student $student, ParentProfile $parent): RedirectResponse
    {
        $this->service->unlinkParent($student, $parent);

        return redirect()
            ->route('admin.students.index')
            ->with('success', 'បានផ្តាច់ទំនាក់ទំនងអាណាព្យាបាលដោយជោគជ័យ');
    }
}
