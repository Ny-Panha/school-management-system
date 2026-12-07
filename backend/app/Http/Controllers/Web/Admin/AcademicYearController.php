<?php

namespace App\Http\Controllers\Web\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreAcademicYearRequest;
use App\Http\Requests\UpdateAcademicYearRequest;
use App\Models\AcademicYear;
use App\Services\AcademicYearService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class AcademicYearController extends Controller
{
    public function __construct(private readonly AcademicYearService $service) {}

    public function index(Request $request): View
    {
        $academicYears = $this->service->paginate($request->only('search'));

        return view('pages.admin.academic-years.index', [
            'academicYears' => $academicYears,
        ]);
    }

    public function store(StoreAcademicYearRequest $request): RedirectResponse
    {
        $this->service->create($request->validated());

        return redirect()
            ->route('admin.academic-years.index')
            ->with('success', 'បានបង្កើតឆ្នាំសិក្សាថ្មីដោយជោគជ័យ');
    }

    public function update(UpdateAcademicYearRequest $request, AcademicYear $academicYear): RedirectResponse
    {
        $this->service->update($academicYear, $request->validated());

        return redirect()
            ->route('admin.academic-years.index')
            ->with('success', 'បានរក្សាទុកការកែប្រែឆ្នាំសិក្សាដោយជោគជ័យ');
    }

    public function setCurrent(AcademicYear $academicYear): RedirectResponse
    {
        $this->service->setCurrent($academicYear);

        return redirect()
            ->route('admin.academic-years.index')
            ->with('success', "បានកំណត់ឆ្នាំសិក្សា {$academicYear->name} ជាឆ្នាំសិក្សាបច្ចុប្បន្ន");
    }

    public function destroy(AcademicYear $academicYear): RedirectResponse
    {
        $this->service->delete($academicYear);

        return redirect()
            ->route('admin.academic-years.index')
            ->with('success', 'បានលុបឆ្នាំសិក្សាដោយជោគជ័យ');
    }
}
