<?php

namespace App\Http\Controllers;

use App\Models\Farm;
use App\Models\Crop;
use App\Services\FarmSimulationService;
use App\Services\NasaWeatherService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Inertia\Inertia;

class FarmController extends Controller
{
    use AuthorizesRequests;

    private FarmSimulationService $simulationService;
    private NasaWeatherService $weatherService;

    public function __construct(FarmSimulationService $simulationService, NasaWeatherService $weatherService)
    {
        $this->simulationService = $simulationService;
        $this->weatherService = $weatherService;
    }

    public function index()
    {
        $user = Auth::user();
        $farm = $user->activeFarm;

        if (!$farm) {
            return Inertia::render('Farm/Setup');
        }

        // Update weather data
        $this->weatherService->updateFarmWeatherData($farm, 7);
        
        // Simulate daily growth
        $this->simulationService->simulateGrowth($farm);

        // Get current farm data
        $farmData = $this->getFarmData($farm);

        return Inertia::render('Farm/Dashboard', $farmData);
    }

    public function create()
    {
        return Inertia::render('Farm/Setup');
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'latitude' => 'required|numeric|between:-90,90',
            'longitude' => 'required|numeric|between:-180,180',
            'size_hectares' => 'required|numeric|min:0.1|max:10000',
        ]);

        $farm = Farm::create([
            'user_id' => Auth::id(),
            'name' => $validated['name'],
            'latitude' => $validated['latitude'],
            'longitude' => $validated['longitude'],
            'size_hectares' => $validated['size_hectares'],
        ]);

        // Initialize with weather data
        $this->weatherService->updateFarmWeatherData($farm, 30);

        return redirect()->route('farm.dashboard');
    }

    public function performActivity(Request $request, Farm $farm)
    {
        $this->authorize('update', $farm);

        $validated = $request->validate([
            'type' => 'required|in:fertilization,irrigation,livestock_management',
            'action' => 'required|string',
            'crop_id' => 'nullable|exists:crops,id',
            'amount' => 'nullable|numeric|min:0',
            'unit' => 'nullable|string',
            'notes' => 'nullable|string|max:500',
        ]);

        $result = $this->simulationService->performActivity($farm, $validated);

        if ($result['success']) {
            // Format feedback messages for toast display
            $feedbackMessages = collect($result['feedback'])
                ->map(function ($item) {
                    $emoji = match($item['type']) {
                        'positive' => '✅',
                        'warning' => '⚠️',
                        'tip' => '💡',
                        default => 'ℹ️',
                    };
                    return $emoji . ' ' . $item['message'];
                })
                ->join(' • ');
            
            return back()->with('success', $feedbackMessages);
        }

        return back()->with('error', $result['error']);
    }

    public function plantCrop(Request $request, Farm $farm)
    {
        $this->authorize('update', $farm);

        $validated = $request->validate([
            'type' => 'required|in:corn,wheat,soybean,rice,cotton',
            'area_hectares' => 'required|numeric|min:0.1',
        ]);

        // Check if farm has enough available area
        $usedArea = $farm->crops()->where('status', 'growing')->sum('area_hectares');
        if ($usedArea + $validated['area_hectares'] > $farm->size_hectares) {
            return back()->with('error', 'Not enough available farm area.');
        }

        $crop = $this->simulationService->plantCrop($farm, $validated);

        return back()->with('success', 'Crop planted successfully!');
    }

    public function harvestCrop(Request $request, Crop $crop)
    {
        $this->authorize('update', $crop->farm);

        $result = $this->simulationService->harvestCrop($crop);

        if ($result['success']) {
            return back()->with('success', $result['message']);
        }

        return back()->with('error', $result['error']);
    }

    public function getWeatherForecast(Farm $farm)
    {
        $this->authorize('view', $farm);

        $forecast = $this->weatherService->getWeatherForecast($farm, 7);

        return response()->json(['forecast' => $forecast]);
    }

    public function getFarmStats(Farm $farm)
    {
        $this->authorize('view', $farm);

        return response()->json($this->getFarmData($farm));
    }

    private function getFarmData(Farm $farm): array
    {
        return [
            'farm' => [
                'id' => $farm->id,
                'name' => $farm->name,
                'latitude' => $farm->latitude,
                'longitude' => $farm->longitude,
                'size_hectares' => $farm->size_hectares,
                'soil_quality' => $farm->soil_quality,
                'water_level' => $farm->water_level,
                'sustainability_score' => $farm->sustainability_score,
                'total_yield' => $farm->total_yield,
                'total_score' => $farm->calculateTotalScore(),
                'used_area' => $farm->crops()->where('status', 'growing')->sum('area_hectares'),
                'available_area' => $farm->size_hectares - $farm->crops()->where('status', 'growing')->sum('area_hectares'),
            ],
            'crops' => $farm->crops()->where('status', '!=', 'harvested')->get()->map(function ($crop) {
                return [
                    'id' => $crop->id,
                    'type' => $crop->type,
                    'status' => $crop->status,
                    'area_hectares' => $crop->area_hectares,
                    'health' => $crop->health,
                    'days_planted' => $crop->days_planted,
                    'growth_stage' => $crop->growth_stage,
                    'expected_yield' => $crop->expected_yield,
                    'is_ready_for_harvest' => $crop->isReadyForHarvest(),
                ];
            }),
            'weather' => [
                'current' => $farm->latestWeather ? [
                    'date' => $farm->latestWeather->date,
                    'temperature_avg' => $farm->latestWeather->temperature_avg,
                    'temperature_min' => $farm->latestWeather->temperature_min,
                    'temperature_max' => $farm->latestWeather->temperature_max,
                    'precipitation' => $farm->latestWeather->precipitation,
                    'humidity' => $farm->latestWeather->humidity,
                    'wind_speed' => $farm->latestWeather->wind_speed,
                    'weather_condition' => $farm->latestWeather->weather_condition,
                    'optimal_for_irrigation' => $farm->latestWeather->optimal_for_irrigation,
                    'optimal_for_fertilization' => $farm->latestWeather->optimal_for_fertilization,
                ] : null,
                'forecast' => $this->weatherService->getWeatherForecast($farm, 5),
                'history' => $farm->weatherData()->orderBy('date', 'desc')->limit(30)->get()->reverse()->values()->map(function($w) {
                    return [
                        'date' => $w->date->format('Y-m-d'),
                        'temperature_avg' => $w->temperature_avg,
                        'precipitation' => $w->precipitation,
                        'humidity' => $w->humidity,
                    ];
                }),
            ],
            'activities' => $farm->activities()->with('crop')->latest()->limit(10)->get(),
            'activity_types' => \App\Models\FarmActivity::getActivityTypes(),
            'crop_types' => \App\Models\Crop::getCropTypes(),
        ];
    }
}
