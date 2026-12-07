<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('parents', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->unique('uq_parents_user')->constrained('users')->restrictOnDelete();
            $table->string('first_name', 80);
            $table->string('last_name', 80);
            $table->string('khmer_name', 160)->nullable();
            $table->string('occupation', 120)->nullable();
            $table->string('phone', 30);
            $table->text('address')->nullable();
            $table->dateTime('created_at')->useCurrent();
            $table->dateTime('updated_at')->useCurrent()->useCurrentOnUpdate();
            $table->dateTime('deleted_at')->nullable();

            $table->index(['phone', 'deleted_at'], 'idx_parents_phone');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('parents');
    }
};
