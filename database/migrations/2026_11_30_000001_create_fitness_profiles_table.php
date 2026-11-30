<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('fitness_profiles', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->unique()->constrained()->cascadeOnDelete();
            $table->enum('gender', ['male', 'female'])->default('male');
            $table->unsignedTinyInteger('age')->default(25);
            $table->decimal('height_cm', 5, 2)->default(170.00);
            $table->decimal('start_weight_kg', 5, 2)->default(70.00);
            $table->decimal('target_weight_kg', 5, 2)->default(65.00);
            $table->date('start_date');
            $table->date('target_date')->nullable();
            $table->integer('daily_deficit_goal')->default(500);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('fitness_profiles');
    }
};
