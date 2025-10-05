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
        Schema::create('weather_data', function (Blueprint $table) {
            $table->id();
            $table->foreignId('farm_id')->constrained()->onDelete('cascade');
            $table->date('date');
            $table->decimal('temperature_avg', 5, 2); // Celsius
            $table->decimal('temperature_min', 5, 2);
            $table->decimal('temperature_max', 5, 2);
            $table->decimal('precipitation', 6, 2)->default(0); // mm
            $table->decimal('humidity', 5, 2)->default(0); // percentage
            $table->decimal('wind_speed', 5, 2)->default(0); // m/s
            $table->decimal('solar_radiation', 8, 2)->default(0); // MJ/m2/day
            $table->string('source')->default('NASA_POWER'); // Data source
            $table->timestamps();
            
            $table->unique(['farm_id', 'date']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('weather_data');
    }
};
