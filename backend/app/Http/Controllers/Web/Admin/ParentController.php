<?php

namespace App\Http\Controllers\Web\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreParentRequest;
use App\Http\Requests\UpdateParentRequest;
use App\Models\ParentProfile;
use App\Services\PeopleService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ParentController extends Controller
{
    public function __construct(private readonly PeopleService $service) {}

    public function index(Request $request): View
    {
        $parents = $this->service->paginateParents($request->only('search'));

        return view('pages.admin.parents.index', [
            'parents' => $parents,
        ]);
    }

    public function store(StoreParentRequest $request): RedirectResponse
    {
        $this->service->createParent($request->validated());

        return redirect()
            ->route('admin.parents.index')
            ->with('success', 'បានបង្កើតគណនី និងប្រវត្តិរូបអាណាព្យាបាលដោយជោគជ័យ');
    }

    public function update(UpdateParentRequest $request, ParentProfile $parent): RedirectResponse
    {
        $this->service->updateParent($parent, $request->validated());

        return redirect()
            ->route('admin.parents.index')
            ->with('success', 'បានកែប្រែព័ត៌មានអាណាព្យាបាលដោយជោគជ័យ');
    }

    public function destroy(ParentProfile $parent): RedirectResponse
    {
        $this->service->deleteParent($parent);

        return redirect()
            ->route('admin.parents.index')
            ->with('success', 'បានលុបអាណាព្យាបាលដោយជោគជ័យ');
    }
}
