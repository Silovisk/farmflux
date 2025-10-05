<?php

namespace Database\Seeders;

use App\Models\User;
use App\Models\Farm;
use App\Models\Crop;
use App\Models\WeatherData;
use App\Services\NasaWeatherService;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class FarmGameSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        // Create a demo user
        $user = User::firstOrCreate(
            ['email' => 'demo@farmflux.com'],
            [
                'name' => 'Demo Farmer',
                'password' => Hash::make('password'),
                'email_verified_at' => now(),
            ]
        );

        // Create a demo farm
        $farm = Farm::firstOrCreate(
            ['user_id' => $user->id],
            [
                'name' => 'Sustainable Demo Farm',
                'latitude' => 41.8781, // Iowa, great for corn
                'longitude' => -93.0977,
                'size_hectares' => 25.5,
                'soil_quality' => 75,
                'water_level' => 65,
                'sustainability_score' => 70,
                'total_yield' => 0,
            ]
        );

        // Initialize weather data
        $weatherService = new NasaWeatherService();
        $weatherService->updateFarmWeatherData($farm, 30);

        // Plant some sample crops
        Crop::firstOrCreate([
            'farm_id' => $farm->id,
            'type' => 'corn',
            'area_hectares' => 10.0,
            'planted_at' => now()->subDays(45),
            'status' => 'growing',
            'expected_yield' => 85.0, // 8.5 tons/hectare * 10 hectares
            'health' => 85,
        ]);

        Crop::firstOrCreate([
            'farm_id' => $farm->id,
            'type' => 'soybean',
            'area_hectares' => 8.0,
            'planted_at' => now()->subDays(30),
            'status' => 'growing',
            'expected_yield' => 30.4, // 3.8 tons/hectare * 8 hectares
            'health' => 78,
        ]);

        $this->command->info('Demo farm created successfully!');
        $this->command->info('Login: demo@farmflux.com');
        $this->command->info('Password: password');
    }
}
