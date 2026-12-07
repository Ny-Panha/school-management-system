<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('exam_sessions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('academic_year_id')->constrained('academic_years')->restrictOnDelete();
            $table->foreignId('class_id')->constrained('classes')->restrictOnDelete();
            $table->foreignId('subject_id')->constrained('subjects')->restrictOnDelete();
            $table->string('term', 20);
            $table->string('title', 160);
            $table->date('exam_date');
            $table->time('start_time');
            $table->time('end_time');
            $table->string('room', 40)->nullable();
            $table->decimal('max_score', 6, 2)->default(100.00);
            $table->string('status', 20)->default('SCHEDULED');
            $table->foreignId('created_by')->constrained('users')->restrictOnDelete();
            $table->dateTime('created_at')->useCurrent();
            $table->dateTime('updated_at')->useCurrent()->useCurrentOnUpdate();
            $table->dateTime('deleted_at')->nullable();

            $table->index(['class_id', 'exam_date', 'deleted_at'], 'idx_exam_sessions_class_date');
            $table->index(['room', 'exam_date', 'deleted_at'], 'idx_exam_sessions_room_date');
            $table->index(['academic_year_id', 'term', 'deleted_at'], 'idx_exam_sessions_year_term');
        });

        if (in_array(DB::getDriverName(), ['mysql', 'mariadb'], true)) {
            DB::statement('ALTER TABLE exam_sessions ADD CONSTRAINT chk_exam_session_times CHECK (end_time > start_time)');
            DB::statement('ALTER TABLE exam_sessions ADD CONSTRAINT chk_exam_session_max_score CHECK (max_score > 0)');
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('exam_sessions');
    }
};
