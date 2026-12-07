<?php

use App\Enums\EnrollmentStatus;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('enrollments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('student_id')->constrained('students')->restrictOnDelete();
            $table->foreignId('class_id')->constrained('classes')->restrictOnDelete();
            $table->foreignId('academic_year_id')->constrained('academic_years')->restrictOnDelete();
            $table->string('roll_number', 20)->nullable();
            $table->enum('status', EnrollmentStatus::values())->default(EnrollmentStatus::ACTIVE->value);
            $table->date('enrolled_at');
            $table->dateTime('created_at')->useCurrent();
            $table->dateTime('updated_at')->useCurrent()->useCurrentOnUpdate();
            $table->dateTime('deleted_at')->nullable();
            $table->tinyInteger('active_flag')->storedAs('CASE WHEN deleted_at IS NULL THEN 1 ELSE NULL END');

            $table->unique(['student_id', 'class_id', 'academic_year_id', 'active_flag'], 'uq_enrollments_student_class_year');
            $table->index(['class_id', 'status', 'deleted_at'], 'idx_enrollments_class_status');
            $table->index(['student_id', 'academic_year_id', 'deleted_at'], 'idx_enrollments_student_year');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('enrollments');
    }
};
