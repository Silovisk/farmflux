<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class FarmActivity extends Model
{
    use HasFactory;

    protected $fillable = [
        'farm_id',
        'crop_id',
        'type',
        'action',
        'amount',
        'unit',
        'cost',
        'environmental_impact',
        'sustainability_points',
        'effects',
        'notes',
        'performed_at',
    ];

    protected $casts = [
        'amount' => 'decimal:2',
        'cost' => 'decimal:2',
        'effects' => 'array',
        'performed_at' => 'datetime',
    ];

    public function farm(): BelongsTo
    {
        return $this->belongsTo(Farm::class);
    }

    public function crop(): BelongsTo
    {
        return $this->belongsTo(Crop::class);
    }

    public static function getActivityTypes(): array
    {
        return [
            'fertilization' => [
                'organic_fertilizer' => ['impact' => 10, 'cost_per_hectare' => 150],
                'chemical_fertilizer' => ['impact' => -15, 'cost_per_hectare' => 200],
                'compost' => ['impact' => 20, 'cost_per_hectare' => 100],
            ],
            'irrigation' => [
                'drip_irrigation' => ['impact' => 15, 'cost_per_hectare' => 300],
                'sprinkler_irrigation' => ['impact' => 0, 'cost_per_hectare' => 200],
                'flood_irrigation' => ['impact' => -20, 'cost_per_hectare' => 100],
            ],
            'livestock_management' => [
                'rotational_grazing' => ['impact' => 25, 'cost_per_hectare' => 50],
                'feed_supplementation' => ['impact' => 5, 'cost_per_hectare' => 100],
                'veterinary_care' => ['impact' => 10, 'cost_per_hectare' => 75],
            ],
        ];
    }

    public function calculateEffects(): array
    {
        $activityData = self::getActivityTypes()[$this->type][$this->action] ?? [];
        
        return [
            'yield_impact' => $this->calculateYieldImpact($activityData),
            'soil_impact' => $this->calculateSoilImpact($activityData),
            'water_impact' => $this->calculateWaterImpact($activityData),
            'sustainability_impact' => $activityData['impact'] ?? 0,
        ];
    }

    private function calculateYieldImpact(array $activityData): float
    {
        $baseImpact = ($activityData['impact'] ?? 0) * 0.1;
        
        // Weather conditions affect activity effectiveness
        if ($this->farm && $this->farm->latestWeather) {
            $weather = $this->farm->latestWeather;
            
            if ($this->type === 'irrigation' && $weather->precipitation > 15) {
                $baseImpact *= 0.5; // Less effective in rainy conditions
            }
            
            if ($this->type === 'fertilization' && $weather->temperature_avg < 10) {
                $baseImpact *= 0.7; // Less effective in cold weather
            }
        }
        
        return $baseImpact;
    }

    private function calculateSoilImpact(array $activityData): float
    {
        return ($activityData['impact'] ?? 0) * 0.05;
    }

    private function calculateWaterImpact(array $activityData): float
    {
        if ($this->type === 'irrigation') {
            return ($activityData['impact'] ?? 0) * 0.1;
        }
        
        return 0;
    }
}
