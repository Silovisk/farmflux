<?php

namespace App\Services;

use App\Models\Farm;
use App\Models\WeatherData;
use Carbon\Carbon;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class NasaWeatherService
{
    private const NASA_POWER_BASE_URL = 'https://power.larc.nasa.gov/api/temporal/daily/point';
    
    private const REQUIRED_PARAMETERS = [
        'T2M',      // Temperature at 2 meters (Celsius)
        'T2M_MIN',  // Minimum Temperature at 2 meters (Celsius)
        'T2M_MAX',  // Maximum Temperature at 2 meters (Celsius)
        'PRECTOTCORR', // Precipitation Corrected (mm/day)
        'RH2M',     // Relative Humidity at 2 meters (%)
        'WS2M',     // Wind Speed at 2 meters (m/s)
    ];

    public function fetchWeatherData(Farm $farm, Carbon $startDate, Carbon $endDate): array
    {
        try {
            $response = Http::timeout(30)->get(self::NASA_POWER_BASE_URL, [
                'parameters' => implode(',', self::REQUIRED_PARAMETERS),
                'community' => 'AG', // Agricultural community
                'longitude' => $farm->longitude,
                'latitude' => $farm->latitude,
                'start' => $startDate->format('Ymd'),
                'end' => $endDate->format('Ymd'),
                'format' => 'JSON'
            ]);

            if (!$response->successful()) {
                Log::warning('NASA API request failed', [
                    'status' => $response->status(),
                    'body' => $response->body()
                ]);
                return [];
            }

            $data = $response->json();
            return $this->processWeatherData($farm, $data);

        } catch (\Exception $e) {
            Log::error('Error fetching NASA weather data', [
                'farm_id' => $farm->id,
                'error' => $e->getMessage()
            ]);
            
            // Fallback to generating realistic sample data
            return $this->generateSampleWeatherData($farm, $startDate, $endDate);
        }
    }

    public function updateFarmWeatherData(Farm $farm, int $daysBack = 7): bool
    {
        $endDate = Carbon::now();
        $startDate = $endDate->copy()->subDays($daysBack);

        $weatherData = $this->fetchWeatherData($farm, $startDate, $endDate);

        if (empty($weatherData)) {
            return false;
        }

        foreach ($weatherData as $dayData) {
            WeatherData::updateOrCreate(
                [
                    'farm_id' => $farm->id,
                    'date' => $dayData['date']
                ],
                $dayData
            );
        }

        return true;
    }

    private function processWeatherData(Farm $farm, array $nasaData): array
    {
        if (!isset($nasaData['properties']['parameter'])) {
            return [];
        }

        $parameters = $nasaData['properties']['parameter'];
        $processed = [];

        // Get all dates from the first parameter
        $dates = array_keys($parameters['T2M'] ?? []);

        foreach ($dates as $dateStr) {
            try {
                $date = Carbon::createFromFormat('Ymd', $dateStr);
                
                // Validate data - NASA uses -999 as sentinel for missing data
                $temp = $parameters['T2M'][$dateStr] ?? -999;
                $tempMin = $parameters['T2M_MIN'][$dateStr] ?? -999;
                $tempMax = $parameters['T2M_MAX'][$dateStr] ?? -999;
                $precip = $parameters['PRECTOTCORR'][$dateStr] ?? -999;
                $humidity = $parameters['RH2M'][$dateStr] ?? -999;
                $windSpeed = $parameters['WS2M'][$dateStr] ?? -999;
                
                // Skip invalid data
                if ($temp < -100 || $temp > 60) {
                    Log::warning('Invalid temperature data from NASA', ['date' => $dateStr, 'temp' => $temp]);
                    continue;
                }
                
                $processed[] = [
                    'farm_id' => $farm->id,
                    'date' => $date,
                    'temperature_avg' => $temp,
                    'temperature_min' => $tempMin > -100 ? $tempMin : $temp - 5,
                    'temperature_max' => $tempMax > -100 ? $tempMax : $temp + 5,
                    'precipitation' => $precip >= 0 ? $precip : 0,
                    'humidity' => $humidity >= 0 ? $humidity : 50,
                    'wind_speed' => $windSpeed >= 0 ? $windSpeed : 2,
                    'solar_radiation' => 0, // Will be added in future API version
                    'source' => 'NASA_POWER',
                ];
            } catch (\Exception $e) {
                Log::warning('Error processing weather data for date', [
                    'date' => $dateStr,
                    'error' => $e->getMessage()
                ]);
                continue;
            }
        }

        return $processed;
    }

    private function generateSampleWeatherData(Farm $farm, Carbon $startDate, Carbon $endDate): array
    {
        $data = [];
        $currentDate = $startDate->copy();

        // Generate realistic weather patterns based on location
        $baseTemp = $this->getBaseTemperatureForLocation($farm->latitude);
        
        while ($currentDate <= $endDate) {
            // Add some seasonal and daily variation
            $dayOfYear = $currentDate->dayOfYear;
            $seasonalVariation = sin(($dayOfYear / 365) * 2 * pi()) * 15;
            $randomVariation = mt_rand(-5, 5);
            
            $avgTemp = $baseTemp + $seasonalVariation + $randomVariation;
            $minTemp = $avgTemp - mt_rand(5, 12);
            $maxTemp = $avgTemp + mt_rand(5, 12);
            
            $data[] = [
                'farm_id' => $farm->id,
                'date' => $currentDate->copy(),
                'temperature_avg' => round($avgTemp, 2),
                'temperature_min' => round($minTemp, 2),
                'temperature_max' => round($maxTemp, 2),
                'precipitation' => mt_rand(0, 20) / 10, // 0-2mm typically, occasional higher
                'humidity' => mt_rand(40, 80),
                'wind_speed' => mt_rand(2, 15) / 10, // 0.2 to 1.5 m/s
                'solar_radiation' => mt_rand(15, 30), // MJ/m^2/day
                'source' => 'SIMULATED',
            ];
            
            $currentDate->addDay();
        }

        return $data;
    }

    private function getBaseTemperatureForLocation(float $latitude): float
    {
        // Simplified temperature model based on latitude
        // Equator = ~26°C, Poles = ~-10°C
        $absLatitude = abs($latitude);
        return 26 - ($absLatitude / 90) * 36;
    }

    public function getWeatherForecast(Farm $farm, int $days = 7): array
    {
        // In a real implementation, this would call a weather forecast API
        // For the game, we'll generate a realistic forecast based on recent weather
        
        $recentWeather = $farm->weatherData()
            ->orderBy('date', 'desc')
            ->limit(7)
            ->get();

        if ($recentWeather->isEmpty()) {
            // If no historical data, generate sample forecast
            $startDate = Carbon::now()->addDay();
            $endDate = Carbon::now()->addDays($days);
            return $this->generateSampleWeatherData($farm, $startDate, $endDate);
        }

        // Generate forecast based on recent trends
        $forecast = [];
        $avgTemp = $recentWeather->avg('temperature_avg');
        $avgPrecip = $recentWeather->avg('precipitation');
        
        for ($i = 1; $i <= $days; $i++) {
            $date = Carbon::now()->addDays($i);
            $tempVariation = mt_rand(-3, 3);
            
            $forecast[] = [
                'date' => $date,
                'temperature_avg' => round($avgTemp + $tempVariation, 1),
                'temperature_min' => round($avgTemp + $tempVariation - 5, 1),
                'temperature_max' => round($avgTemp + $tempVariation + 8, 1),
                'precipitation' => max(0, $avgPrecip + mt_rand(-5, 10) / 10),
                'humidity' => mt_rand(50, 80),
                'wind_speed' => mt_rand(5, 15) / 10,
                'solar_radiation' => mt_rand(18, 28),
                'weather_condition' => $this->predictWeatherCondition($avgTemp + $tempVariation, $avgPrecip),
            ];
        }

        return $forecast;
    }

    private function predictWeatherCondition(float $temp, float $precip): string
    {
        if ($precip > 10) return 'rainy';
        if ($temp > 30) return 'hot';
        if ($temp < 10) return 'cold';
        return 'favorable';
    }
}