<?php

namespace App\Http\Controllers\Api\V1;

use App\Exceptions\BusinessRuleException;
use App\Http\Controllers\Controller;
use App\Http\Requests\BulkInvoiceRequest;
use App\Http\Requests\StoreInvoiceRequest;
use App\Http\Resources\InvoiceResource;
use App\Models\Invoice;
use App\Services\TuitionService;
use App\Support\ApiPagination;
use App\Support\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class InvoiceController extends Controller
{
    public function __construct(private readonly TuitionService $service) {}

    public function index(Request $request): JsonResponse
    {
        $filters = [
            'search' => $request->input('search'),
            'status' => $request->input('status'),
            'academic_year_id' => $request->input('academic_year_id') ?? $request->input('academicYearId'),
            'student_id' => $request->input('student_id') ?? $request->input('studentId'),
        ];

        $paginator = $this->service->paginateInvoices(
            $filters,
            $request->user(),
            ApiPagination::limit($request),
        );

        return ApiResponse::paginated(
            $paginator,
            InvoiceResource::collection($paginator->items())->resolve($request),
        );
    }

    public function show(Request $request, Invoice $invoice): JsonResponse
    {
        if (! $this->service->canViewInvoice($request->user(), $invoice)) {
            throw new BusinessRuleException(403, 'FORBIDDEN', 'អ្នកមិនមានសិទ្ធិមើលវិក្កយបត្រនេះទេ');
        }

        $invoice->load(['student.user', 'academicYear', 'payments.receiver']);

        return ApiResponse::success((new InvoiceResource($invoice))->resolve($request));
    }

    public function store(StoreInvoiceRequest $request): JsonResponse
    {
        $invoice = $this->service->createInvoice($request->user(), $request->validated());

        return ApiResponse::success(
            (new InvoiceResource($invoice))->resolve($request),
            "បានចេញវិក្កយបត្រ {$invoice->invoice_number} ដោយជោគជ័យ",
            201,
        );
    }

    public function bulkStore(BulkInvoiceRequest $request): JsonResponse
    {
        $created = $this->service->bulkCreateByClass($request->user(), $request->validated());

        return ApiResponse::success(
            InvoiceResource::collection($created)->resolve($request),
            "បានចេញវិក្កយបត្រចំនួន {$created->count()} ច្បាប់ដោយជោគជ័យ",
            201,
        );
    }

    public function cancel(Request $request, Invoice $invoice): JsonResponse
    {
        $cancelled = $this->service->cancelInvoice($invoice);

        return ApiResponse::success(
            (new InvoiceResource($cancelled))->resolve($request),
            'បានបោះបង់វិក្កយបត្រដោយជោគជ័យ',
        );
    }
}
