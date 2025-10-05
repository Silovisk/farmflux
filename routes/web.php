<?php

use Illuminate\Support\Facades\Route;
use Inertia\Inertia;

Route::get('/', function () {
    return Inertia::render('Welcome');
})->name('home');

Route::get('dashboard', function () {
    return redirect()->route('farm.dashboard');
})->middleware(['auth', 'verified'])->name('dashboard');

// Farm Game Routes
Route::middleware(['auth', 'verified'])->group(function () {
    Route::get('/farm', [App\Http\Controllers\FarmController::class, 'index'])->name('farm.dashboard');
    Route::get('/farm/create', [App\Http\Controllers\FarmController::class, 'create'])->name('farm.create');
    Route::post('/farm', [App\Http\Controllers\FarmController::class, 'store'])->name('farm.store');
    
    // Farm API routes
    Route::post('/farm/{farm}/activity', [App\Http\Controllers\FarmController::class, 'performActivity'])->name('farm.activity');
    Route::post('/farm/{farm}/plant', [App\Http\Controllers\FarmController::class, 'plantCrop'])->name('farm.plant');
    Route::post('/crop/{crop}/harvest', [App\Http\Controllers\FarmController::class, 'harvestCrop'])->name('crop.harvest');
    Route::get('/farm/{farm}/weather', [App\Http\Controllers\FarmController::class, 'getWeatherForecast'])->name('farm.weather');
    Route::get('/farm/{farm}/stats', [App\Http\Controllers\FarmController::class, 'getFarmStats'])->name('farm.stats');
});

require __DIR__.'/settings.php';
require __DIR__.'/auth.php';
