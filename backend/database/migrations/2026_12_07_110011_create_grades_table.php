<?php

use App\Enums\AssessmentType;
use App\Enums\TermCode;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('grades', function (Blueprint $table) {
            $table->id();
            $table->foreignId('enrollment_id')->constrained('enrollments')->restrictOnDelete();
            $table->foreignId('subject_id')->constrained('subjects')->restrictOnDelete();
            $table->foreignId('recorded_by')->constrained('teachers')->restrictOnDelete();
            $table->enum('term_code', TermCode::values());
            $table->enum('assessment_type', AssessmentType::values());
            $table->string('assessment_label', 80)->default('');
            $table->decimal('score', 6, 2);
            $table->decimal('max_score', 6, 2)->default(100.00);
            $table->decimal('weight', 5, 2)->default(100.00);
            $table->string('letter_grade', 5)->nullable();
            $table->decimal('gpa_point', 3, 2)->nullable();
            $table->boolean('is_published')->default(false);
            $table->boolean('is_locked')->default(false);
            $table->text('remark')->nullable();
            $table->dateTime('created_at')->useCurrent();
            $table->dateTime('updated_at')->useCurrent()->useCurrentOnUpdate();

            $table->unique(['enrollment_id', 'subject_id', 'term_code', 'assessment_type', 'assessment_label'], 'uq_grade_entry');
            $table->index(['enrollment_id', 'term_code'], 'idx_grades_enrollment_term');
            $table->index(['subject_id', 'term_code', 'is_published'], 'idx_grades_subject_term');
        });

        if (in_array(DB::getDriverName(), ['mysql', 'mariadb'], true)) {
            DB::statement('ALTER TABLE grades ADD CONSTRAINT chk_grade_score CHECK (score >= 0 AND max_score > 0 AND score <= max_score)');
            DB::statement('ALTER TABLE grades ADD CONSTRAINT chk_grade_weight CHECK (weight > 0 AND weight <= 100)');
            DB::statement('ALTER TABLE grades ADD CONSTRAINT chk_grade_gpa CHECK (gpa_point IS NULL OR (gpa_point >= 0 AND gpa_point <= 4.00))');
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('grades');
    }
};
