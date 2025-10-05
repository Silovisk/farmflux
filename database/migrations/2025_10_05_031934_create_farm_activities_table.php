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
        Schema::create('farm_activities', function (Blueprint $table) {
            $table->id();
            $table->foreignId('farm_id')->constrained()->onDelete('cascade');
            $table->foreignId('crop_id')->nullable()->constrained()->onDelete('cascade');
            $table->string('type'); // fertilization, irrigation, livestock_management
            $table->string('action'); // specific action taken
            $table->decimal('amount', 8, 2)->nullable(); // quantity used
            $table->string('unit')->nullable(); // kg, liters, etc.
            $table->decimal('cost', 8, 2)->default(0);
            $table->integer('environmental_impact')->default(0); // -100 to +100
            $table->integer('sustainability_points')->default(0);
            $table->json('effects')->nullable(); // Store calculated effects
            $table->text('notes')->nullable();
            $table->timestamp('performed_at');
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('farm_activities');
    }
};
