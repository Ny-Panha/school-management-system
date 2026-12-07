<?php

use App\Enums\CurrencyCode;
use App\Enums\InvoiceStatus;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('invoices', function (Blueprint $table) {
            $table->id();
            $table->string('invoice_number', 40)->unique('uq_invoices_number');
            $table->foreignId('student_id')->constrained('students')->restrictOnDelete();
            $table->foreignId('academic_year_id')->constrained('academic_years')->restrictOnDelete();
            $table->foreignId('enrollment_id')->nullable()->constrained('enrollments')->nullOnDelete();
            $table->foreignId('created_by')->constrained('users')->restrictOnDelete();
            $table->string('title', 160);
            $table->text('description')->nullable();
            $table->decimal('subtotal', 12, 2);
            $table->decimal('discount', 12, 2)->default(0.00);
            $table->decimal('total_amount', 12, 2);
            $table->decimal('paid_amount', 12, 2)->default(0.00);
            $table->enum('currency', CurrencyCode::values())->default(CurrencyCode::USD->value);
            $table->enum('status', InvoiceStatus::values())->default(InvoiceStatus::UNPAID->value);
            $table->date('issue_date');
            $table->date('due_date');
            $table->dateTime('created_at')->useCurrent();
            $table->dateTime('updated_at')->useCurrent()->useCurrentOnUpdate();
            $table->dateTime('deleted_at')->nullable();

            $table->index(['student_id', 'status', 'deleted_at'], 'idx_invoices_student_status');
            $table->index(['due_date', 'status', 'deleted_at'], 'idx_invoices_due_status');
        });

        if (in_array(DB::getDriverName(), ['mysql', 'mariadb'], true)) {
            DB::statement('ALTER TABLE invoices ADD CONSTRAINT chk_invoice_amounts CHECK (subtotal >= 0 AND discount >= 0 AND discount <= subtotal AND total_amount = subtotal - discount AND paid_amount >= 0 AND paid_amount <= total_amount)');
            DB::statement('ALTER TABLE invoices ADD CONSTRAINT chk_invoice_dates CHECK (due_date >= issue_date)');
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('invoices');
    }
};
