<?php

namespace App\Http\Controllers\Web\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\BulkInvoiceRequest;
use App\Http\Requests\StoreInvoiceRequest;
use App\Http\Requests\StorePaymentRequest;
use App\Http\Requests\VoidPaymentRequest;
use App\Models\AcademicYear;
use App\Models\Invoice;
use App\Models\Payment;
use App\Models\SchoolClass;
use App\Models\Student;
use App\Services\TuitionService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class TuitionController extends Controller
{
    public function __construct(private readonly TuitionService $service) {}

    public function index(Request $request): View
    {
        $invoices = $this->service->paginateInvoices(
            $request->only(['search', 'status', 'academic_year_id', 'student_id']),
            $request->user(),
        );

        $academicYears = AcademicYear::query()->orderByDesc('is_current')->get();
        $classes = SchoolClass::query()->with('academicYear')->orderBy('code')->get();
        $students = Student::query()->with('user')->orderBy('first_name')->get();

        return view('pages.admin.tuition.index', [
            'invoices' => $invoices,
            'academicYears' => $academicYears,
            'classes' => $classes,
            'students' => $students,
        ]);
    }

    public function show(Invoice $invoice): View
    {
        $invoice->load(['student.user', 'academicYear', 'payments.receiver']);

        return view('pages.admin.tuition.show', [
            'invoice' => $invoice,
        ]);
    }

    public function storeInvoice(StoreInvoiceRequest $request): RedirectResponse
    {
        $invoice = $this->service->createInvoice($request->user(), $request->validated());

        return redirect()
            ->route('admin.tuition.show', $invoice)
            ->with('success', "បានចេញវិក្កយបត្រ {$invoice->invoice_number} ដោយជោគជ័យ");
    }

    public function bulkInvoices(BulkInvoiceRequest $request): RedirectResponse
    {
        $created = $this->service->bulkCreateByClass($request->user(), $request->validated());

        return redirect()
            ->route('admin.tuition.index')
            ->with('success', "បានចេញវិក្កយបត្រចំនួន {$created->count()} ច្បាប់ដោយជោគជ័យ");
    }

    public function cancelInvoice(Invoice $invoice): RedirectResponse
    {
        $this->service->cancelInvoice($invoice);

        return redirect()
            ->route('admin.tuition.show', $invoice)
            ->with('success', 'បានបោះបង់វិក្កយបត្រដោយជោគជ័យ');
    }

    public function storePayment(StorePaymentRequest $request): RedirectResponse
    {
        $payment = $this->service->recordPayment($request->user(), $request->validated());

        return redirect()
            ->route('admin.tuition.show', $payment->invoice_id)
            ->with('success', "បានកត់ត្រាការបង់ប្រាក់ {$payment->receipt_number} ដោយជោគជ័យ");
    }

    public function voidPayment(VoidPaymentRequest $request, Payment $payment): RedirectResponse
    {
        $updated = $this->service->voidPayment($payment, $request->validated());

        return redirect()
            ->route('admin.tuition.show', $updated->invoice_id)
            ->with('success', 'បានធ្វើបច្ចុប្បន្នភាពស្ថានភាពការបង់ប្រាក់ដោយជោគជ័យ');
    }
}
