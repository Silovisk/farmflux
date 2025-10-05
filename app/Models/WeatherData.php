<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class WeatherData extends Model
{
    use HasFactory;

    protected $fillable = [
        'farm_id',
        'date',
        'temperature_avg',
        'temperature_min',
        'temperature_max',
        'precipitation',
        'humidity',
        'wind_speed',
        'solar_radiation',
        'source',
    ];

    protected $casts = [
        'date' => 'date',
        'temperature_avg' => 'decimal:2',
        'temperature_min' => 'decimal:2',
        'temperature_max' => 'decimal:2',
        'precipitation' => 'decimal:2',
        'humidity' => 'decimal:2',
        'wind_speed' => 'decimal:2',
        'solar_radiation' => 'decimal:2',
    ];

    public function farm(): BelongsTo
    {
        return $this->belongsTo(Farm::class);
    }

    public function getOptimalForIrrigationAttribute(): bool
    {
        return $this->precipitation < 5 && $this->temperature_avg > 25;
    }

    public function getOptimalForFertilizationAttribute(): bool
    {
        return $this->temperature_avg > 15 && $this->temperature_avg < 30 && $this->precipitation < 10;
    }

    public function getWeatherConditionAttribute(): string
    {
        if ($this->precipitation > 20) return 'rainy';
        if ($this->temperature_avg > 35) return 'hot';
        if ($this->temperature_avg < 5) return 'cold';
        if ($this->wind_speed > 15) return 'windy';
        return 'favorable';
    }
}
