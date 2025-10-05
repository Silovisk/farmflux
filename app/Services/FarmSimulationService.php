<?php

namespace App\Services;

use App\Models\Farm;
use App\Models\Crop;
use App\Models\FarmActivity;
use App\Models\WeatherData;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;

class FarmSimulationService
{
    private NasaWeatherService $weatherService;

    public function __construct(NasaWeatherService $weatherService)
    {
        $this->weatherService = $weatherService;
    }

    public function performActivity(Farm $farm, array $activityData): array
    {
        DB::beginTransaction();
        
        try {
            // Create the activity record
            $activity = FarmActivity::create([
                'farm_id' => $farm->id,
                'crop_id' => $activityData['crop_id'] ?? null,
                'type' => $activityData['type'],
                'action' => $activityData['action'],
                'amount' => $activityData['amount'] ?? 0,
                'unit' => $activityData['unit'] ?? null,
                'cost' => $this->calculateActivityCost($activityData),
                'performed_at' => now(),
                'notes' => $activityData['notes'] ?? null,
            ]);

            // Calculate effects of the activity
            $effects = $this->calculateActivityEffects($farm, $activity);
            
            // Update activity with calculated effects
            $activity->update([
                'environmental_impact' => $effects['environmental_impact'],
                'sustainability_points' => $effects['sustainability_points'],
                'effects' => $effects,
            ]);

            // Apply effects to farm and crops
            $this->applyActivityEffects($farm, $activity, $effects);

            DB::commit();

            return [
                'success' => true,
                'activity' => $activity,
                'effects' => $effects,
                'feedback' => $this->generateActivityFeedback($activity, $effects),
            ];

        } catch (\Exception $e) {
            DB::rollBack();
            
            return [
                'success' => false,
                'error' => $e->getMessage(),
            ];
        }
    }

    public function simulateGrowth(Farm $farm): void
    {
        $activeCrops = $farm->crops()->where('status', 'growing')->get();
        
        foreach ($activeCrops as $crop) {
            $this->simulateCropGrowth($crop);
        }
        
        // Update farm metrics based on overall health
        $this->updateFarmMetrics($farm);
    }

    public function plantCrop(Farm $farm, array $cropData): Crop
    {
        return Crop::create([
            'farm_id' => $farm->id,
            'type' => $cropData['type'],
            'area_hectares' => $cropData['area_hectares'],
            'planted_at' => $cropData['planted_at'] ?? now(),
            'expected_yield' => $this->calculateExpectedYield($cropData),
            'health' => 100,
            'status' => 'growing',
            'growth_stages' => $this->initializeGrowthStages(),
        ]);
    }

    public function harvestCrop(Crop $crop): array
    {
        if (!$crop->isReadyForHarvest()) {
            return [
                'success' => false,
                'message' => 'Crop is not ready for harvest yet.',
            ];
        }

        $actualYield = $this->calculateActualYield($crop);
        $income = $this->calculateHarvestIncome($crop, $actualYield);

        $crop->update([
            'status' => 'harvested',
            'actual_yield' => $actualYield,
            'harvest_date' => now(),
        ]);

        // Update farm total yield
        $crop->farm->increment('total_yield', $actualYield);

        return [
            'success' => true,
            'yield' => $actualYield,
            'income' => $income,
            'quality_grade' => $this->getYieldQualityGrade($crop->expected_yield, $actualYield),
        ];
    }

    private function calculateActivityCost(array $activityData): float
    {
        $activityTypes = FarmActivity::getActivityTypes();
        $typeData = $activityTypes[$activityData['type']][$activityData['action']] ?? [];
        
        $baseCost = $typeData['cost_per_hectare'] ?? 100;
        $amount = $activityData['amount'] ?? 1;
        
        return $baseCost * $amount;
    }

    private function calculateActivityEffects(Farm $farm, FarmActivity $activity): array
    {
        $effects = $activity->calculateEffects();
        $weather = $farm->latestWeather;
        
        // Weather conditions affect activity effectiveness
        if ($weather) {
            $effects = $this->adjustEffectsForWeather($effects, $weather, $activity);
        }
        
        // Calculate sustainability points based on environmental impact
        $sustainabilityPoints = max(0, $effects['sustainability_impact']);
        
        return array_merge($effects, [
            'environmental_impact' => (int) $effects['sustainability_impact'],
            'sustainability_points' => (int) $sustainabilityPoints,
        ]);
    }

    private function adjustEffectsForWeather(array $effects, WeatherData $weather, FarmActivity $activity): array
    {
        switch ($activity->type) {
            case 'irrigation':
                if ($weather->precipitation > 15) {
                    $effects['yield_impact'] *= 0.3; // Less effective when it's already raining
                    $effects['sustainability_impact'] *= 0.5;
                }
                break;
                
            case 'fertilization':
                if ($weather->temperature_avg < 5 || $weather->temperature_avg > 35) {
                    $effects['yield_impact'] *= 0.6; // Less effective in extreme temperatures
                }
                if ($weather->precipitation > 25) {
                    $effects['yield_impact'] *= 0.4; // Nutrients wash away in heavy rain
                }
                break;
                
            case 'livestock_management':
                if ($weather->weather_condition === 'favorable') {
                    $effects['yield_impact'] *= 1.2; // Animals perform better in good weather
                }
                break;
        }
        
        return $effects;
    }

    private function applyActivityEffects(Farm $farm, FarmActivity $activity, array $effects): void
    {
        // Apply effects to specific crop if specified
        if ($activity->crop_id) {
            $crop = $activity->crop;
            if ($crop) {
                $crop->increment('health', $effects['yield_impact'] * 2);
                $crop->health = min(100, max(0, $crop->health)); // Clamp between 0-100
                $crop->save();
            }
        }

        // Apply effects to farm metrics
        $farm->increment('soil_quality', $effects['soil_impact']);
        $farm->increment('water_level', $effects['water_impact']);
        $farm->increment('sustainability_score', $effects['sustainability_impact'] * 0.1);

        // Clamp farm metrics between 0-100
        $farm->soil_quality = min(100, max(0, $farm->soil_quality));
        $farm->water_level = min(100, max(0, $farm->water_level));
        $farm->sustainability_score = min(100, max(0, $farm->sustainability_score));
        
        $farm->save();
    }

    private function generateActivityFeedback(FarmActivity $activity, array $effects): array
    {
        $feedback = [];
        
        // Generate specific feedback based on activity type and effects
        if ($effects['environmental_impact'] > 0) {
            $feedback[] = [
                'type' => 'positive',
                'message' => "Great choice! This {$activity->action} is environmentally friendly and sustainable.",
            ];
        } elseif ($effects['environmental_impact'] < -10) {
            $feedback[] = [
                'type' => 'warning',
                'message' => "This {$activity->action} has a negative environmental impact. Consider more sustainable alternatives.",
            ];
        }
        
        if ($effects['yield_impact'] > 0.5) {
            $feedback[] = [
                'type' => 'positive',
                'message' => "Your crops will benefit significantly from this treatment!",
            ];
        } elseif ($effects['yield_impact'] < 0) {
            $feedback[] = [
                'type' => 'negative',
                'message' => "This activity might harm your crop yield. Check weather conditions and timing.",
            ];
        }
        
        // Add educational tips based on activity type
        $tips = $this->getEducationalTips($activity);
        if ($tips) {
            $feedback[] = [
                'type' => 'tip',
                'message' => $tips,
            ];
        }
        
        return $feedback;
    }

    private function getEducationalTips(FarmActivity $activity): ?string
    {
        $tips = [
            'fertilization' => [
                'organic_fertilizer' => 'Organic fertilizers release nutrients slowly and improve soil health over time.',
                'chemical_fertilizer' => 'Chemical fertilizers provide quick nutrition but can harm soil microorganisms.',
                'compost' => 'Composting recycles organic waste and creates nutrient-rich soil amendment.',
            ],
            'irrigation' => [
                'drip_irrigation' => 'Drip irrigation saves up to 50% more water than traditional methods.',
                'sprinkler_irrigation' => 'Sprinklers work best in the early morning to reduce evaporation.',
                'flood_irrigation' => 'Flood irrigation can lead to water waste and soil erosion.',
            ],
            'livestock_management' => [
                'rotational_grazing' => 'Rotating pastures prevents overgrazing and improves soil health.',
                'feed_supplementation' => 'Proper nutrition improves animal health and reduces methane emissions.',
            ],
        ];
        
        return $tips[$activity->type][$activity->action] ?? null;
    }

    private function simulateCropGrowth(Crop $crop): void
    {
        $weather = $crop->farm->latestWeather;
        $growthRate = $this->calculateGrowthRate($crop, $weather);
        
        // Update crop health based on weather and farm conditions
        $healthChange = $this->calculateHealthChange($crop, $weather);
        $crop->increment('health', $healthChange);
        $crop->health = min(100, max(0, $crop->health));
        
        // Update expected yield based on current health and growth conditions
        $crop->expected_yield *= (1 + $growthRate * 0.01);
        $crop->save();
    }

    private function calculateGrowthRate(Crop $crop, ?WeatherData $weather): float
    {
        if (!$weather) return 0.5; // Default slow growth
        
        $baseRate = 1.0;
        
        // Temperature affects growth
        if ($weather->temperature_avg < 10 || $weather->temperature_avg > 35) {
            $baseRate *= 0.3; // Poor growth in extreme temperatures
        } elseif ($weather->temperature_avg >= 20 && $weather->temperature_avg <= 30) {
            $baseRate *= 1.5; // Optimal temperature range
        }
        
        // Adequate water is essential
        if ($weather->precipitation > 2 || $crop->farm->water_level > 70) {
            $baseRate *= 1.2;
        } elseif ($weather->precipitation < 0.5 && $crop->farm->water_level < 30) {
            $baseRate *= 0.4; // Drought stress
        }
        
        // Solar radiation for photosynthesis
        if ($weather->solar_radiation > 20) {
            $baseRate *= 1.1;
        }
        
        return $baseRate;
    }

    private function calculateHealthChange(Crop $crop, ?WeatherData $weather): float
    {
        if (!$weather) return -0.5; // Slight decline without weather data
        
        $healthChange = 0;
        
        // Weather stress factors
        if ($weather->temperature_avg < 5 || $weather->temperature_avg > 40) {
            $healthChange -= 5; // Extreme temperature stress
        }
        
        if ($weather->wind_speed > 20) {
            $healthChange -= 2; // Wind damage
        }
        
        if ($weather->precipitation > 50) {
            $healthChange -= 3; // Flooding damage
        }
        
        // Farm condition bonuses
        if ($crop->farm->soil_quality > 70) {
            $healthChange += 1;
        }
        
        if ($crop->farm->sustainability_score > 60) {
            $healthChange += 0.5;
        }
        
        return $healthChange;
    }

    private function calculateExpectedYield(array $cropData): float
    {
        $cropTypes = Crop::getCropTypes();
        $typeData = $cropTypes[$cropData['type']] ?? ['yield_per_hectare' => 5.0];
        
        return $typeData['yield_per_hectare'] * $cropData['area_hectares'];
    }

    private function calculateActualYield(Crop $crop): float
    {
        $healthMultiplier = $crop->health / 100;
        $farmConditionMultiplier = ($crop->farm->soil_quality + $crop->farm->water_level) / 200;
        
        return $crop->expected_yield * $healthMultiplier * $farmConditionMultiplier;
    }

    private function calculateHarvestIncome(Crop $crop, float $actualYield): float
    {
        // Simplified pricing model (per ton)
        $prices = [
            'corn' => 200,
            'wheat' => 250,
            'soybean' => 400,
            'rice' => 300,
            'cotton' => 1500,
        ];
        
        $pricePerTon = $prices[$crop->type] ?? 200;
        return $actualYield * $pricePerTon;
    }

    private function getYieldQualityGrade(float $expected, float $actual): string
    {
        $ratio = $actual / $expected;
        
        if ($ratio >= 1.2) return 'Excellent';
        if ($ratio >= 1.0) return 'Good';
        if ($ratio >= 0.8) return 'Average';
        if ($ratio >= 0.6) return 'Poor';
        return 'Failed';
    }

    private function initializeGrowthStages(): array
    {
        return [
            'seedling' => ['completed' => false, 'progress' => 0],
            'vegetative' => ['completed' => false, 'progress' => 0],
            'flowering' => ['completed' => false, 'progress' => 0],
            'fruiting' => ['completed' => false, 'progress' => 0],
            'mature' => ['completed' => false, 'progress' => 0],
        ];
    }

    private function updateFarmMetrics(Farm $farm): void
    {
        $crops = $farm->crops()->where('status', 'growing')->get();
        
        if ($crops->isEmpty()) {
            return;
        }
        
        $avgCropHealth = $crops->avg('health');
        
        // Farm health affects all metrics slightly
        if ($avgCropHealth > 80) {
            $farm->increment('sustainability_score', 0.1);
        } elseif ($avgCropHealth < 40) {
            $farm->decrement('sustainability_score', 0.2);
        }
        
        $farm->save();
    }
}