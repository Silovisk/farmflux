<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('farms', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->onDelete('cascade');
            $table->string('name');
            $table->decimal('latitude', 10, 7);
            $table->decimal('longitude', 10, 7);
            $table->decimal('size_hectares', 8, 2);
            $table->integer('soil_quality')->default(50); // 0-100 scale
            $table->integer('water_level')->default(50); // 0-100 scale
            $table->integer('sustainability_score')->default(50); // 0-100 scale
            $table->decimal('total_yield', 10, 2)->default(0);
            $table->json('settings')->nullable(); // Store game settings
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('farms');
    }
};
