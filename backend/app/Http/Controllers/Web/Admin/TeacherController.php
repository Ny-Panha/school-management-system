<?php

namespace App\Http\Controllers\Web\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreTeacherRequest;
use App\Http\Requests\UpdateTeacherRequest;
use App\Models\Teacher;
use App\Services\PeopleService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class TeacherController extends Controller
{
    public function __construct(private readonly PeopleService $service) {}

    public function index(Request $request): View
    {
        $teachers = $this->service->paginateTeachers($request->only(['search', 'specialization']));

        return view('pages.admin.teachers.index', [
            'teachers' => $teachers,
        ]);
    }

    public function store(StoreTeacherRequest $request): RedirectResponse
    {
        $this->service->createTeacher($request->validated());

        return redirect()
            ->route('admin.teachers.index')
            ->with('success', 'បានបង្កើតគណនី និងប្រវត្តិរូបគ្រូបង្រៀនដោយជោគជ័យ');
    }

    public function update(UpdateTeacherRequest $request, Teacher $teacher): RedirectResponse
    {
        $this->service->updateTeacher($teacher, $request->validated());

        return redirect()
            ->route('admin.teachers.index')
            ->with('success', 'បានកែប្រែព័ត៌មានគ្រូបង្រៀនដោយជោគជ័យ');
    }

    public function destroy(Teacher $teacher): RedirectResponse
    {
        $this->service->deleteTeacher($teacher);

        return redirect()
            ->route('admin.teachers.index')
            ->with('success', 'បានលុបគ្រូបង្រៀនដោយជោគជ័យ');
    }
}
