<?php

use App\Enums\GenderType;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('teachers', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->unique('uq_teachers_user')->constrained('users')->restrictOnDelete();
            $table->string('teacher_code', 40);
            $table->string('first_name', 80);
            $table->string('last_name', 80);
            $table->string('khmer_name', 160)->nullable();
            $table->enum('gender', GenderType::values());
            $table->string('specialization', 120)->nullable();
            $table->date('hire_date');
            $table->text('address')->nullable();
            $table->text('avatar_url')->nullable();
            $table->dateTime('created_at')->useCurrent();
            $table->dateTime('updated_at')->useCurrent()->useCurrentOnUpdate();
            $table->dateTime('deleted_at')->nullable();
            $table->tinyInteger('active_flag')->storedAs('CASE WHEN deleted_at IS NULL THEN 1 ELSE NULL END');

            $table->unique(['teacher_code', 'active_flag'], 'uq_teachers_code_active');
            $table->index(['last_name', 'first_name', 'deleted_at'], 'idx_teachers_name');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('teachers');
    }
};
