<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('subjects', function (Blueprint $table) {
            $table->id();
            $table->string('code', 40);
            $table->string('name', 120);
            $table->string('khmer_name', 160)->nullable();
            $table->decimal('credits', 4, 1)->default(1.0);
            $table->decimal('max_score', 6, 2)->default(100.00);
            $table->decimal('pass_score', 6, 2)->default(50.00);
            $table->text('description')->nullable();
            $table->dateTime('created_at')->useCurrent();
            $table->dateTime('updated_at')->useCurrent()->useCurrentOnUpdate();
            $table->dateTime('deleted_at')->nullable();
            $table->tinyInteger('active_flag')->storedAs('CASE WHEN deleted_at IS NULL THEN 1 ELSE NULL END');

            $table->unique(['code', 'active_flag'], 'uq_subjects_code_active');
        });

        if (in_array(DB::getDriverName(), ['mysql', 'mariadb'], true)) {
            DB::statement('ALTER TABLE subjects ADD CONSTRAINT chk_subject_scores CHECK (credits >= 0 AND max_score > 0 AND pass_score >= 0 AND pass_score <= max_score)');
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('subjects');
    }
};
