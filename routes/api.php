<?php

use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\CarrierController;
use App\Http\Controllers\Api\DashboardStatsController;
use App\Http\Controllers\Api\ExceptionController;
use App\Http\Controllers\Api\ExtendedFeaturesController;
use App\Http\Controllers\Api\FleetMapController;
use App\Http\Controllers\Api\LocationController;
use App\Http\Controllers\Api\ShipmentController;
use App\Http\Controllers\Api\TrackingController;
use App\Http\Controllers\Api\WeatherController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| CargoTrace REST API Routes
|--------------------------------------------------------------------------
*/

// Authentication
Route::post('/register', [AuthController::class, 'register'])->name('api.register');
Route::post('/login', [AuthController::class, 'login'])->name('api.login');

// Protected Routes (Sanctum Token or Web Session)
Route::middleware(['auth:sanctum,web'])->group(function () {
    Route::post('/logout', [AuthController::class, 'logout'])->name('api.logout');
    Route::get('/user', [AuthController::class, 'user'])->name('api.user');

    // Dashboard Statistics, Group Scenarios & Live Fleet
    Route::get('/dashboard/stats', [DashboardStatsController::class, 'index'])->name('api.dashboard.stats');
    Route::get('/fleet/live-positions', [FleetMapController::class, 'livePositions'])->name('api.fleet.live');
    Route::post('/scenario/switch', [ExtendedFeaturesController::class, 'switchScenario'])->name('api.scenario.switch');

    // Shipments & Tracking
    Route::apiResource('shipments', ShipmentController::class)->names('api.shipments');
    Route::get('/shipments/{shipment}/tracking', [TrackingController::class, 'index'])->name('api.shipments.tracking.index');
    Route::post('/shipments/{shipment}/tracking', [TrackingController::class, 'store'])->name('api.shipments.tracking.store');
    Route::get('/shipments/{shipment}/telemetry', [ExtendedFeaturesController::class, 'shipmentTelemetry'])->name('api.shipments.telemetry');
    Route::get('/shipments/{shipment}/ai-prediction', [ExtendedFeaturesController::class, 'aiPrediction'])->name('api.shipments.ai_prediction');

    // Exceptions
    Route::get('/shipments/{shipment}/exceptions', [ExceptionController::class, 'index'])->name('api.shipments.exceptions.index');
    Route::post('/shipments/{shipment}/exceptions', [ExceptionController::class, 'store'])->name('api.shipments.exceptions.store');
    Route::patch('/exceptions/{exception}', [ExceptionController::class, 'update'])->name('api.exceptions.update');

    // Carriers & Locations CRUD
    Route::get('/carriers', [CarrierController::class, 'index'])->name('api.carriers.index');
    Route::post('/carriers', [CarrierController::class, 'store'])->name('api.carriers.store');
    Route::put('/carriers/{carrier}', [CarrierController::class, 'update'])->name('api.carriers.update');
    Route::delete('/carriers/{carrier}', [CarrierController::class, 'destroy'])->name('api.carriers.destroy');

    Route::get('/locations', [LocationController::class, 'index'])->name('api.locations.index');
    Route::post('/locations', [LocationController::class, 'store'])->name('api.locations.store');
    Route::put('/locations/{location}', [LocationController::class, 'update'])->name('api.locations.update');
    Route::delete('/locations/{location}', [LocationController::class, 'destroy'])->name('api.locations.destroy');

    // Users / Customers CRUD
    Route::get('/users', [ExtendedFeaturesController::class, 'usersIndex'])->name('api.users.index');
    Route::post('/users', [ExtendedFeaturesController::class, 'usersStore'])->name('api.users.store');
    Route::put('/users/{user}', [ExtendedFeaturesController::class, 'usersUpdate'])->name('api.users.update');
    Route::delete('/users/{user}', [ExtendedFeaturesController::class, 'usersDestroy'])->name('api.users.destroy');

    // External APIs: Weather + Geocoding
    Route::get('/weather', [WeatherController::class, 'show'])->name('api.weather');
    Route::get('/geocode', [ExtendedFeaturesController::class, 'geocode'])->name('api.geocode');

    // Extended / Simulated Modules: Billing, EDI Integrations, GPS IoT, Microservice Mesh
    Route::get('/invoices', [ExtendedFeaturesController::class, 'invoicesIndex'])->name('api.invoices.index');
    Route::post('/invoices', [ExtendedFeaturesController::class, 'invoicesStore'])->name('api.invoices.store');
    Route::post('/invoices/{invoice}/pay', [ExtendedFeaturesController::class, 'invoicesPay'])->name('api.invoices.pay');
    Route::post('/integrations/simulate', [ExtendedFeaturesController::class, 'simulateIntegration'])->name('api.integrations.simulate');
    Route::post('/telemetry/ping', [ExtendedFeaturesController::class, 'telemetryPing'])->name('api.telemetry.ping');
    Route::get('/system/health', [ExtendedFeaturesController::class, 'systemHealth'])->name('api.system.health');
});
