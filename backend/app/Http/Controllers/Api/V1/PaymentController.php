<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\StorePaymentRequest;
use App\Http\Requests\VoidPaymentRequest;
use App\Http\Resources\PaymentResource;
use App\Models\Payment;
use App\Services\TuitionService;
use App\Support\ApiPagination;
use App\Support\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class PaymentController extends Controller
{
    public function __construct(private readonly TuitionService $service) {}

    public function index(Request $request): JsonResponse
    {
        $filters = [
            'invoice_id' => $request->input('invoice_id') ?? $request->input('invoiceId'),
            'student_id' => $request->input('student_id') ?? $request->input('studentId'),
            'method' => $request->input('method'),
            'status' => $request->input('status'),
        ];

        $paginator = $this->service->paginatePayments(
            $filters,
            $request->user(),
            ApiPagination::limit($request),
        );

        return ApiResponse::paginated(
            $paginator,
            PaymentResource::collection($paginator->items())->resolve($request),
        );
    }

    public function store(StorePaymentRequest $request): JsonResponse
    {
        $payment = $this->service->recordPayment($request->user(), $request->validated());

        return ApiResponse::success(
            (new PaymentResource($payment))->resolve($request),
            "បានកត់ត្រាការបង់ប្រាក់ {$payment->receipt_number} ដោយជោគជ័យ",
            201,
        );
    }

    public function void(VoidPaymentRequest $request, Payment $payment): JsonResponse
    {
        $updated = $this->service->voidPayment($payment, $request->validated());

        return ApiResponse::success(
            (new PaymentResource($updated))->resolve($request),
            'បានធ្វើបច្ចុប្បន្នភាពស្ថានភាពការបង់ប្រាក់ដោយជោគជ័យ',
        );
    }
}
