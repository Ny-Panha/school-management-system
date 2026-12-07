<?php

namespace App\Http\Controllers\Web\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreSubjectRequest;
use App\Http\Requests\UpdateSubjectRequest;
use App\Models\Subject;
use App\Services\SubjectService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class SubjectController extends Controller
{
    public function __construct(private readonly SubjectService $service) {}

    public function index(Request $request): View
    {
        $subjects = $this->service->paginate($request->only('search'));

        return view('pages.admin.subjects.index', [
            'subjects' => $subjects,
        ]);
    }

    public function store(StoreSubjectRequest $request): RedirectResponse
    {
        $this->service->create($request->validated());

        return redirect()
            ->route('admin.subjects.index')
            ->with('success', 'បានបង្កើតមុខវិជ្ជាថ្មីដោយជោគជ័យ');
    }

    public function update(UpdateSubjectRequest $request, Subject $subject): RedirectResponse
    {
        $this->service->update($subject, $request->validated());

        return redirect()
            ->route('admin.subjects.index')
            ->with('success', 'បានរក្សាទុកការកែប្រែមុខវិជ្ជាដោយជោគជ័យ');
    }

    public function destroy(Subject $subject): RedirectResponse
    {
        $this->service->delete($subject);

        return redirect()
            ->route('admin.subjects.index')
            ->with('success', 'បានលុបមុខវិជ្ជាដោយជោគជ័យ');
    }
}
