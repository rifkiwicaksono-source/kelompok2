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

Route::post('/sensor/{sensor}/state', [DashboardController::class, 'updateSensorState'])
    ->whereIn('sensor', ['temperature', 'gas'])
    ->name('dashboard.sensor.state');

Route::post('/actuators/control', [DashboardController::class, 'controlActuators'])
    ->name('dashboard.actuators.control');
