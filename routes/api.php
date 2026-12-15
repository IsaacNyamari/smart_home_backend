<?php

use App\Http\Controllers\Api\DeviceCommandController;
use App\Http\Controllers\Api\DeviceController;
use App\Http\Controllers\Api\DeviceSyncController;
use App\Http\Controllers\Api\LoginController;
use Illuminate\Support\Facades\Route;

// The app (users). Sanctum bearer tokens.
Route::post('login', [LoginController::class, 'login'])->middleware('throttle:10,1');

Route::middleware('auth:sanctum')->group(function () {
    Route::post('logout', [LoginController::class, 'logout']);

    Route::get('devices', [DeviceController::class, 'index']);
    Route::post('devices', [DeviceController::class, 'store']);
    Route::get('devices/{id}', [DeviceController::class, 'show'])->whereNumber('id');
    Route::post('devices/{id}/token', [DeviceController::class, 'rotateToken'])->whereNumber('id');
    Route::delete('devices/{id}', [DeviceController::class, 'destroy'])->whereNumber('id');

    Route::post('devices/{id}/commands', [DeviceCommandController::class, 'store'])->whereNumber('id');
});

// The ESP32 (devices). The device token is checked by the device.auth middleware.
Route::post('device/sync', DeviceSyncController::class)->middleware('device.auth');
