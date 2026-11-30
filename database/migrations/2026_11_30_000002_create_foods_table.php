<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('foods', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->nullable()->constrained()->cascadeOnDelete();
            $table->string('name', 150);
            $table->string('search_name', 180)->index();
            $table->string('category', 60)->index();
            $table->decimal('kcal_per_100g', 7, 2);
            $table->decimal('protein_per_100g', 6, 2)->default(0);
            $table->decimal('carb_per_100g', 6, 2)->default(0);
            $table->decimal('fat_per_100g', 6, 2)->default(0);
            $table->boolean('is_custom')->default(false)->index();
            $table->timestamps();

            $table->index(['user_id', 'category']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('foods');
    }
};
