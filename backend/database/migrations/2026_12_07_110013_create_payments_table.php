<?php

use App\Enums\CurrencyCode;
use App\Enums\PaymentMethod;
use App\Enums\PaymentStatus;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('payments', function (Blueprint $table) {
            $table->id();
            $table->string('receipt_number', 40)->unique('uq_payments_receipt');
            $table->foreignId('invoice_id')->constrained('invoices')->restrictOnDelete();
            $table->foreignId('received_by')->nullable()->constrained('users')->nullOnDelete();
            $table->decimal('amount', 12, 2);
            $table->enum('currency', CurrencyCode::values())->default(CurrencyCode::USD->value);
            $table->enum('method', PaymentMethod::values());
            $table->enum('status', PaymentStatus::values())->default(PaymentStatus::COMPLETED->value);
            $table->string('reference_no', 100)->nullable();
            $table->dateTime('paid_at')->useCurrent();
            $table->text('void_reason')->nullable();
            $table->dateTime('voided_at')->nullable();
            $table->text('note')->nullable();
            $table->dateTime('created_at')->useCurrent();
            $table->dateTime('updated_at')->useCurrent()->useCurrentOnUpdate();

            $table->index(['invoice_id', 'status'], 'idx_payments_invoice_status');
            $table->index('paid_at', 'idx_payments_paid_at');
        });

        if (in_array(DB::getDriverName(), ['mysql', 'mariadb'], true)) {
            DB::statement('ALTER TABLE payments ADD CONSTRAINT chk_payment_amount CHECK (amount > 0)');
            DB::statement("ALTER TABLE payments ADD CONSTRAINT chk_payment_void CHECK ((status IN ('VOIDED', 'REFUNDED') AND voided_at IS NOT NULL) OR (status IN ('COMPLETED', 'PENDING')))");
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('payments');
    }
};
