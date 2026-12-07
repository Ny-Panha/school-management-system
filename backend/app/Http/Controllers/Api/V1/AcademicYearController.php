<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreAcademicYearRequest;
use App\Http\Requests\UpdateAcademicYearRequest;
use App\Http\Resources\AcademicYearResource;
use App\Models\AcademicYear;
use App\Services\AcademicYearService;
use App\Support\ApiPagination;
use App\Support\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class AcademicYearController extends Controller
{
    public function __construct(private readonly AcademicYearService $service) {}

    public function index(Request $request): JsonResponse
    {
        $paginator = $this->service->paginate(
            $request->only('search'),
            ApiPagination::limit($request),
        );

        return ApiResponse::paginated(
            $paginator,
            AcademicYearResource::collection($paginator->items())->resolve($request),
        );
    }

    public function store(StoreAcademicYearRequest $request): JsonResponse
    {
        $year = $this->service->create($request->validated());

        return ApiResponse::success(
            (new AcademicYearResource($year))->resolve($request),
            'បានបង្កើតឆ្នាំសិក្សាថ្មីដោយជោគជ័យ',
            201,
        );
    }

    public function update(UpdateAcademicYearRequest $request, AcademicYear $academicYear): JsonResponse
    {
        $year = $this->service->update($academicYear, $request->validated());

        return ApiResponse::success(
            (new AcademicYearResource($year))->resolve($request),
            'បានកែប្រែឆ្នាំសិក្សាដោយជោគជ័យ',
        );
    }

    public function setCurrent(Request $request, AcademicYear $academicYear): JsonResponse
    {
        $year = $this->service->setCurrent($academicYear);

        return ApiResponse::success(
            (new AcademicYearResource($year))->resolve($request),
            'បានកំណត់ឆ្នាំសិក្សាបច្ចុប្បន្នដោយជោគជ័យ',
        );
    }

    public function destroy(AcademicYear $academicYear): JsonResponse
    {
        $this->service->delete($academicYear);

        return ApiResponse::success(null, 'បានលុបឆ្នាំសិក្សាដោយជោគជ័យ');
    }
}
