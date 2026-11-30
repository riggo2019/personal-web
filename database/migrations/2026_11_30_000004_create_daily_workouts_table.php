<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('daily_workouts', function (Blueprint $table) {
            $table->id();
            $table->foreignId('daily_log_id')->constrained('daily_logs')->cascadeOnDelete();
            $table->string('name', 120);
            $table->decimal('met_value', 4, 2)->nullable();
            $table->unsignedSmallInteger('duration_min')->default(30);
            $table->decimal('kcal_burned', 7, 2);
            $table->timestamps();

            $table->index('daily_log_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('daily_workouts');
    }
};
