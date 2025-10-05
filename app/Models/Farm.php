<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class Farm extends Model
{
    use HasFactory;

    protected $fillable = [
        'user_id',
        'name',
        'latitude',
        'longitude',
        'size_hectares',
        'soil_quality',
        'water_level',
        'sustainability_score',
        'total_yield',
        'settings',
    ];

    protected $casts = [
        'latitude' => 'decimal:7',
        'longitude' => 'decimal:7',
        'size_hectares' => 'decimal:2',
        'total_yield' => 'decimal:2',
        'settings' => 'array',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function crops(): HasMany
    {
        return $this->hasMany(Crop::class);
    }

    public function weatherData(): HasMany
    {
        return $this->hasMany(WeatherData::class);
    }

    public function activities(): HasMany
    {
        return $this->hasMany(FarmActivity::class);
    }

    public function getLatestWeatherAttribute()
    {
        return $this->weatherData()->latest('date')->first();
    }

    public function calculateTotalScore(): int
    {
        // Calculate overall farm performance score
        return (int) round(
            ($this->soil_quality + $this->water_level + $this->sustainability_score) / 3
        );
    }
}
