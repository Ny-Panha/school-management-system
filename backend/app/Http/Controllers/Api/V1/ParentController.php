<?php

namespace App\Http\Controllers\Api\V1;

use App\Enums\UserRole;
use App\Http\Controllers\Controller;
use App\Http\Requests\StoreParentRequest;
use App\Http\Requests\UpdateParentRequest;
use App\Http\Resources\ParentResource;
use App\Models\ParentProfile;
use App\Services\PeopleService;
use App\Support\ApiPagination;
use App\Support\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ParentController extends Controller
{
    public function __construct(private readonly PeopleService $service) {}

    public function index(Request $request): JsonResponse
    {
        $paginator = $this->service->paginateParents(
            $request->only('search'),
            ApiPagination::limit($request),
        );

        return ApiResponse::paginated(
            $paginator,
            ParentResource::collection($paginator->items())->resolve($request),
        );
    }

    public function show(Request $request, ParentProfile $parent): JsonResponse
    {
        $actor = $request->user();
        if ($actor->role === UserRole::PARENT && $parent->user_id !== $actor->id) {
            return ApiResponse::error('FORBIDDEN', 'អ្នកមិនមានសិទ្ធិមើលទិន្នន័យអាណាព្យាបាលផ្សេងទេ', 403);
        }

        $parent->load(['user', 'studentParents.student']);

        return ApiResponse::success(
            (new ParentResource($parent))->resolve($request),
            'OK',
        );
    }

    public function store(StoreParentRequest $request): JsonResponse
    {
        $parent = $this->service->createParent($request->validated());

        return ApiResponse::success(
            (new ParentResource($parent))->resolve($request),
            'បានបង្កើតអាណាព្យាបាលថ្មីដោយជោគជ័យ',
            201,
        );
    }

    public function update(UpdateParentRequest $request, ParentProfile $parent): JsonResponse
    {
        $actor = $request->user();
        $isSelfParent = $actor->role === UserRole::PARENT;

        if ($isSelfParent && $parent->user_id !== $actor->id) {
            return ApiResponse::error('FORBIDDEN', 'អ្នកមិនមានសិទ្ធិកែប្រែទិន្នន័យអាណាព្យាបាលផ្សេងទេ', 403);
        }

        $updated = $this->service->updateParent($parent, $request->validated(), contactOnly: $isSelfParent);

        return ApiResponse::success(
            (new ParentResource($updated))->resolve($request),
            'បានកែប្រែព័ត៌មានអាណាព្យាបាលដោយជោគជ័យ',
        );
    }

    public function destroy(ParentProfile $parent): JsonResponse
    {
        $this->service->deleteParent($parent);

        return ApiResponse::success(null, 'បានលុបអាណាព្យាបាលដោយជោគជ័យ');
    }
}
