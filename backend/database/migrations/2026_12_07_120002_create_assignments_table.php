<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('assignments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('academic_year_id')->constrained('academic_years')->restrictOnDelete();
            $table->foreignId('class_id')->constrained('classes')->restrictOnDelete();
            $table->foreignId('subject_id')->constrained('subjects')->restrictOnDelete();
            $table->foreignId('teacher_id')->constrained('teachers')->restrictOnDelete();
            $table->string('title', 160);
            $table->text('description')->nullable();
            $table->dateTime('due_at');
            $table->decimal('max_score', 6, 2)->default(100.00);
            $table->string('status', 20)->default('DRAFT');
            $table->dateTime('created_at')->useCurrent();
            $table->dateTime('updated_at')->useCurrent()->useCurrentOnUpdate();
            $table->dateTime('deleted_at')->nullable();

            $table->index(['class_id', 'status', 'due_at', 'deleted_at'], 'idx_assignments_class_status_due');
            $table->index(['teacher_id', 'deleted_at'], 'idx_assignments_teacher');
        });

        if (in_array(DB::getDriverName(), ['mysql', 'mariadb'], true)) {
            DB::statement('ALTER TABLE assignments ADD CONSTRAINT chk_assignments_max_score CHECK (max_score > 0)');
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('assignments');
    }
};
