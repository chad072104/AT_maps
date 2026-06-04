<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\AqiController;

// UI Dashboard Route Layout
Route::get('/', [AqiController::class, 'index'])->name('map.index');

// Reactive JavaScript API endpoint
Route::get('/api/aqi-points', [AqiController::class, 'getPoints'])->name('api.aqi.points');