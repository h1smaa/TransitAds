<?php

use App\Http\Controllers\{AuthController, CampaignController, DeviceController, FleetController, OverviewController};
use App\Http\Middleware\Administrator;
use Illuminate\Support\Facades\Route;

Route::view('/', 'home');
Route::middleware('guest')->group(function () {
    Route::view('/login', 'auth', ['register' => false])->name('login');
    Route::view('/register', 'auth', ['register' => true])->name('register');
    Route::post('/login', [AuthController::class, 'login'])->middleware('throttle:8,1');
    Route::post('/register', [AuthController::class, 'register'])->middleware('throttle:5,1');
});
Route::middleware('auth')->group(function () {
    Route::get('/dashboard', [OverviewController::class, 'dashboard'])->name('dashboard');
    Route::get('/analytics', [OverviewController::class, 'analytics'])->name('analytics');
    Route::get('/analytics/csv', [OverviewController::class, 'csv'])->name('analytics.csv');
    Route::view('/profile', 'profile')->name('profile');
    Route::patch('/profile', [AuthController::class, 'profile']);
    Route::patch('/profile/password', [AuthController::class, 'password'])->middleware('throttle:8,1');
    Route::post('/logout', [AuthController::class, 'logout'])->name('logout');
    Route::get('/campaigns', [CampaignController::class, 'index'])->name('campaigns.index');
    Route::get('/campaigns/new', [CampaignController::class, 'form'])->name('campaigns.new');
    Route::post('/campaigns', [CampaignController::class, 'save'])->name('campaigns.store');
    Route::get('/campaigns/{campaign}/edit', [CampaignController::class, 'form'])->name('campaigns.edit');
    Route::patch('/campaigns/{campaign}', [CampaignController::class, 'save'])->name('campaigns.update');
    Route::delete('/campaigns/{campaign}', [CampaignController::class, 'delete'])->name('campaigns.delete');
    Route::get('/media/{campaign}', [CampaignController::class, 'media'])->name('media');

    Route::middleware(Administrator::class)->group(function () {
        Route::get('/monitoring', [OverviewController::class, 'monitoring'])->name('monitoring');
        Route::get('/vehicles', [FleetController::class, 'vehicles'])->name('vehicles.index');
        Route::get('/vehicles/new', [FleetController::class, 'vehicleForm'])->name('vehicles.new');
        Route::post('/vehicles', [FleetController::class, 'saveVehicle'])->name('vehicles.store');
        Route::get('/vehicles/{vehicle}/edit', [FleetController::class, 'vehicleForm'])->name('vehicles.edit');
        Route::patch('/vehicles/{vehicle}', [FleetController::class, 'saveVehicle'])->name('vehicles.update');
        Route::delete('/vehicles/{vehicle}', [FleetController::class, 'deleteVehicle'])->name('vehicles.delete');
        Route::get('/screens', [FleetController::class, 'screens'])->name('screens.index');
        Route::get('/screens/new', [FleetController::class, 'screenForm'])->name('screens.new');
        Route::post('/screens', [FleetController::class, 'saveScreen'])->name('screens.store');
        Route::get('/screens/{screen}/edit', [FleetController::class, 'screenForm'])->name('screens.edit');
        Route::patch('/screens/{screen}', [FleetController::class, 'saveScreen'])->name('screens.update');
        Route::delete('/screens/{screen}', [FleetController::class, 'deleteScreen'])->name('screens.delete');
        Route::post('/screens/{screen}/status', [FleetController::class, 'status'])->name('screens.status');
        Route::post('/screens/{screen}/token', [FleetController::class, 'token'])->name('screens.token');
        Route::get('/player/{screen:code}', [DeviceController::class, 'player'])->name('player');
        Route::match(['get','post'], '/player/{screen:code}/{action}', [DeviceController::class, 'exchange'])
            ->whereIn('action', ['heartbeat','queue','impressions'])->middleware('throttle:100,1')->name('player.exchange');
    });
});