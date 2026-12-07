<?php

use App\Http\Controllers\DeviceController;
use Illuminate\Support\Facades\Route;

Route::middleware('throttle:120,1')->group(function () {
    Route::match(['get','post'], '/devices/{screen:code}/{action}', [DeviceController::class, 'exchange'])
        ->whereIn('action', ['heartbeat','queue','impressions'])->name('device.exchange');
    Route::get('/media/{campaign}', [DeviceController::class, 'image'])->name('device.image');
});