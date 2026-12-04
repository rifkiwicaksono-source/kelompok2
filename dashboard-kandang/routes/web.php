<?php

use App\Http\Controllers\DashboardController;
use Illuminate\Support\Facades\Route;

// Route::get('/', function () {
//     return view('welcome');
// });


Route::get('/', [DashboardController::class, 'index'])
    ->name('dashboard');

Route::post('/sensor/trigger', [DashboardController::class, 'triggerSensor'])
    ->name('dashboard.sensor.trigger');