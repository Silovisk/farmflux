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
        Schema::create('crops', function (Blueprint $table) {
            $table->id();
            $table->foreignId('farm_id')->constrained()->onDelete('cascade');
            $table->string('type'); // corn, wheat, soybean, etc.
            $table->string('status')->default('growing'); // growing, harvested, dead
            $table->date('planted_at');
            $table->date('harvest_date')->nullable();
            $table->decimal('area_hectares', 8, 2);
            $table->decimal('expected_yield', 8, 2)->default(0);
            $table->decimal('actual_yield', 8, 2)->default(0);
            $table->integer('health')->default(100); // 0-100 scale
            $table->json('growth_stages')->nullable(); // Track growth progress
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('crops');
    }
};
