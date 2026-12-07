<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('classes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('academic_year_id')->constrained('academic_years')->restrictOnDelete();
            $table->foreignId('homeroom_teacher_id')->nullable()->constrained('teachers')->nullOnDelete();
            $table->string('code', 40);
            $table->string('name', 120);
            $table->string('grade_level', 40);
            $table->string('section', 20)->nullable();
            $table->string('room', 40)->nullable();
            $table->unsignedInteger('capacity')->default(40);
            $table->dateTime('created_at')->useCurrent();
            $table->dateTime('updated_at')->useCurrent()->useCurrentOnUpdate();
            $table->dateTime('deleted_at')->nullable();
            $table->tinyInteger('active_flag')->storedAs('CASE WHEN deleted_at IS NULL THEN 1 ELSE NULL END');

            $table->unique(['academic_year_id', 'code', 'active_flag'], 'uq_classes_year_code');
            $table->index(['homeroom_teacher_id', 'deleted_at'], 'idx_classes_homeroom');
        });

        if (in_array(DB::getDriverName(), ['mysql', 'mariadb'], true)) {
            DB::statement('ALTER TABLE classes ADD CONSTRAINT chk_class_capacity CHECK (capacity > 0)');
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('classes');
    }
};
