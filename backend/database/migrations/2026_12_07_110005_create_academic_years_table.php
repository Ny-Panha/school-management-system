<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('academic_years', function (Blueprint $table) {
            $table->id();
            $table->string('name', 60);
            $table->date('start_date');
            $table->date('end_date');
            $table->boolean('is_current')->default(false);
            $table->dateTime('created_at')->useCurrent();
            $table->dateTime('updated_at')->useCurrent()->useCurrentOnUpdate();
            $table->dateTime('deleted_at')->nullable();
            $table->tinyInteger('active_flag')->storedAs('CASE WHEN deleted_at IS NULL THEN 1 ELSE NULL END');
            $table->tinyInteger('current_active_flag')->storedAs('CASE WHEN is_current = 1 AND deleted_at IS NULL THEN 1 ELSE NULL END');

            $table->unique(['name', 'active_flag'], 'uq_academic_years_name_active');
            $table->unique(['current_active_flag'], 'uq_academic_years_single_current');
        });

        if (in_array(DB::getDriverName(), ['mysql', 'mariadb'], true)) {
            DB::statement('ALTER TABLE academic_years ADD CONSTRAINT chk_academic_year_dates CHECK (end_date > start_date)');
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('academic_years');
    }
};
