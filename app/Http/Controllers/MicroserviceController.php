<?php

namespace App\Http\Controllers;

use App\Models\GpsTelemetryLog;
use App\Models\Shipment;
use App\Services\AiEtaPredictionService;
use App\Services\ExternalApiService;
use App\Services\MicroserviceHealthService;
use Illuminate\View\View;

class MicroserviceController extends Controller
{
    public function __construct(
        protected MicroserviceHealthService $healthService,
        protected AiEtaPredictionService $aiService,
        protected ExternalApiService $weatherService
    ) {}

    public function index(): View
    {
        $mesh = $this->healthService->getMeshStatus();

        $activeShipments = Shipment::with(['carrier', 'origin', 'destination', 'openExceptions'])
            ->latest('id')
            ->take(8)
            ->get()
            ->map(function ($shipment) {
                $weather = null;
                if ($shipment->destination?->latitude && $shipment->destination?->longitude) {
                    $weather = $this->weatherService->getWeather(
                        (float) $shipment->destination->latitude,
                        (float) $shipment->destination->longitude
                    );
                }
                return [
                    'shipment' => $shipment,
                    'prediction' => $this->aiService->predict($shipment, $weather),
                ];
            });

        $telemetryLogs = GpsTelemetryLog::with('shipment')->latest('recorded_at')->take(12)->get();

        return view('microservices.index', compact('mesh', 'activeShipments', 'telemetryLogs'));
    }
}
