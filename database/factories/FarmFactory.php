<?php

namespace Database\Factories;

use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\Farm>
 */
class FarmFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        // Agricultural regions with realistic coordinates
        $regions = [
            ['lat' => 41.8781, 'lng' => -93.0977, 'name' => 'Iowa Corn Belt'],
            ['lat' => -23.5505, 'lng' => -46.6333, 'name' => 'São Paulo Agriculture'],
            ['lat' => 30.7333, 'lng' => 76.7794, 'name' => 'Punjab Farmland'],
            ['lat' => 52.1326, 'lng' => 5.2913, 'name' => 'Netherlands Agriculture'],
            ['lat' => 45.5017, 'lng' => -73.5673, 'name' => 'Quebec Farming'],
        ];
        
        $region = $this->faker->randomElement($regions);
        
        return [
            'user_id' => User::factory(),
            'name' => $this->faker->words(2, true) . ' Farm',
            'latitude' => $region['lat'] + $this->faker->randomFloat(4, -0.5, 0.5),
            'longitude' => $region['lng'] + $this->faker->randomFloat(4, -0.5, 0.5),
            'size_hectares' => $this->faker->randomFloat(1, 5, 50),
            'soil_quality' => $this->faker->numberBetween(30, 90),
            'water_level' => $this->faker->numberBetween(40, 80),
            'sustainability_score' => $this->faker->numberBetween(35, 75),
            'total_yield' => $this->faker->randomFloat(2, 0, 100),
        ];
    }
}
