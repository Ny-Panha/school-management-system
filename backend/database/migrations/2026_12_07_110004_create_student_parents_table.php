<?php

use App\Enums\RelationshipType;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('student_parents', function (Blueprint $table) {
            $table->id();
            $table->foreignId('student_id')->constrained('students')->cascadeOnDelete();
            $table->foreignId('parent_id')->constrained('parents')->cascadeOnDelete();
            $table->enum('relationship', RelationshipType::values())->default(RelationshipType::GUARDIAN->value);
            $table->boolean('is_primary')->default(false);
            $table->boolean('receive_alerts')->default(true);
            $table->dateTime('created_at')->useCurrent();
            $table->dateTime('updated_at')->useCurrent()->useCurrentOnUpdate();

            $table->unique(['student_id', 'parent_id'], 'uq_student_parent');
            $table->index('parent_id', 'idx_student_parents_parent');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('student_parents');
    }
};
