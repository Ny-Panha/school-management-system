<?php

use App\Enums\AttendanceStatus;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('attendances', function (Blueprint $table) {
            $table->id();
            $table->foreignId('enrollment_id')->constrained('enrollments')->restrictOnDelete();
            $table->foreignId('schedule_id')->nullable()->constrained('schedules')->restrictOnDelete();
            $table->foreignId('marked_by')->constrained('users')->restrictOnDelete();
            $table->date('attendance_date');
            $table->enum('status', AttendanceStatus::values());
            $table->text('note')->nullable();
            $table->dateTime('created_at')->useCurrent();
            $table->dateTime('updated_at')->useCurrent()->useCurrentOnUpdate();
            $table->unsignedBigInteger('schedule_slot_key')->storedAs('COALESCE(schedule_id, 0)');

            $table->unique(['enrollment_id', 'schedule_slot_key', 'attendance_date'], 'uq_attendance_entry');
            $table->index(['attendance_date', 'status'], 'idx_attendances_date_status');
            $table->index(['schedule_id', 'attendance_date'], 'idx_attendances_schedule_date');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('attendances');
    }
};
