<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('schedules', function (Blueprint $table) {
            $table->id();
            $table->foreignId('class_id')->constrained('classes')->restrictOnDelete();
            $table->foreignId('subject_id')->constrained('subjects')->restrictOnDelete();
            $table->foreignId('teacher_id')->constrained('teachers')->restrictOnDelete();
            $table->unsignedTinyInteger('day_of_week')->comment('1 = Monday .. 7 = Sunday (ISO-8601)');
            $table->time('start_time');
            $table->time('end_time');
            $table->string('room', 40)->nullable();
            $table->dateTime('created_at')->useCurrent();
            $table->dateTime('updated_at')->useCurrent()->useCurrentOnUpdate();
            $table->dateTime('deleted_at')->nullable();
            $table->tinyInteger('active_flag')->storedAs('CASE WHEN deleted_at IS NULL THEN 1 ELSE NULL END');

            $table->unique(['class_id', 'day_of_week', 'start_time', 'end_time', 'active_flag'], 'uq_schedules_class_exact_slot');
            $table->index(['teacher_id', 'day_of_week', 'start_time', 'deleted_at'], 'idx_schedules_teacher_day');
            $table->index(['room', 'day_of_week', 'start_time', 'deleted_at'], 'idx_schedules_room_day');
        });

        if (in_array(DB::getDriverName(), ['mysql', 'mariadb'], true)) {
            DB::statement('ALTER TABLE schedules ADD CONSTRAINT chk_schedule_day CHECK (day_of_week BETWEEN 1 AND 7)');
            DB::statement('ALTER TABLE schedules ADD CONSTRAINT chk_schedule_times CHECK (end_time > start_time)');
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('schedules');
    }
};
