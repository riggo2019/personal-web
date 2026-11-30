<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('daily_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->date('log_date');
            $table->unsignedInteger('steps')->default(0);
            $table->decimal('bmr_snapshot', 7, 2)->default(0);
            $table->decimal('tdee_snapshot', 7, 2)->default(0);
            $table->timestamps();

            $table->unique(['user_id', 'log_date']);
            $table->index('log_date');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('daily_logs');
    }
};
