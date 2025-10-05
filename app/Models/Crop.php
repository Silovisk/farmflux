<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Carbon\Carbon;

class Crop extends Model
{
    use HasFactory;

    protected $fillable = [
        'farm_id',
        'type',
        'status',
        'planted_at',
        'harvest_date',
        'area_hectares',
        'expected_yield',
        'actual_yield',
        'health',
        'growth_stages',
    ];

    protected $casts = [
        'planted_at' => 'date',
        'harvest_date' => 'date',
        'area_hectares' => 'decimal:2',
        'expected_yield' => 'decimal:2',
        'actual_yield' => 'decimal:2',
        'growth_stages' => 'array',
    ];

    public function farm(): BelongsTo
    {
        return $this->belongsTo(Farm::class);
    }

    public function activities(): HasMany
    {
        return $this->hasMany(FarmActivity::class);
    }

    public function getDaysPlantedAttribute(): int
    {
        return $this->planted_at->diffInDays(now());
    }

    public function getGrowthStageAttribute(): string
    {
        $daysPlanted = $this->days_planted;
        
        if ($daysPlanted < 30) return 'seedling';
        if ($daysPlanted < 60) return 'vegetative';
        if ($daysPlanted < 90) return 'flowering';
        if ($daysPlanted < 120) return 'fruiting';
        return 'mature';
    }

    public function isReadyForHarvest(): bool
    {
        return $this->growth_stage === 'mature' && $this->health > 50;
    }

    public static function getCropTypes(): array
    {
        return [
            'corn' => ['growth_days' => 120, 'yield_per_hectare' => 8.5],
            'wheat' => ['growth_days' => 100, 'yield_per_hectare' => 6.2],
            'soybean' => ['growth_days' => 110, 'yield_per_hectare' => 3.8],
            'rice' => ['growth_days' => 130, 'yield_per_hectare' => 7.1],
            'cotton' => ['growth_days' => 140, 'yield_per_hectare' => 2.1],
        ];
    }
}
