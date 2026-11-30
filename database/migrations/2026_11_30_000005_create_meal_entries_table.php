<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('meal_entries', function (Blueprint $table) {
            $table->id();
            $table->foreignId('daily_log_id')->constrained('daily_logs')->cascadeOnDelete();
            $table->enum('meal_type', ['breakfast', 'lunch', 'dinner', 'snack'])->default('breakfast');
            $table->foreignId('food_id')->nullable()->constrained('foods')->nullOnDelete();
            $table->string('food_name', 150);
            $table->decimal('grams', 7, 2)->nullable();
            $table->decimal('kcal', 7, 2);
            $table->decimal('protein', 6, 2)->default(0);
            $table->decimal('carb', 6, 2)->default(0);
            $table->decimal('fat', 6, 2)->default(0);
            $table->boolean('is_one_time')->default(false);
            $table->timestamps();

            $table->index(['daily_log_id', 'meal_type']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('meal_entries');
    }
};
