<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Shipment;
use App\Services\ExternalApiService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class FleetMapController extends Controller
{
    public function __construct(
        protected ExternalApiService $weatherService
    ) {}

    /**
     * Return live GPS positions and telemetry for all active transportations.
     */
    public function livePositions(Request $request): JsonResponse
    {
        $user = $request->user();

        $shipments = Shipment::query()
            ->forUser($user)
            ->with(['carrier', 'origin', 'destination', 'trackingEvents', 'openExceptions'])
            ->latest('id')
            ->get();

        $liveFleet = $shipments->map(function ($s) {
            $latestEvent = $s->trackingEvents->whereNotNull('latitude')->last();
            
            $currentLat = $latestEvent?->latitude ?? $s->origin?->latitude ?? 0;
            $currentLng = $latestEvent?->longitude ?? $s->origin?->longitude ?? 0;

            $serviceType = $s->carrier?->service_type ?? 'OCEAN';
            $vehicleType = match($serviceType) {
                'AIR' => 'PESAWAT',
                'GROUND' => 'TRUK',
                default => 'KAPAL',
            };

            return [
                'id' => $s->id,
                'shipment_number' => $s->shipment_number,
                'vehicle_type' => $vehicleType,
                'carrier_name' => $s->carrier?->name,
                'current_status' => $s->current_status,
                'delay_status' => $s->delay_status,
                'delay_hours' => $s->delay_duration_hours,
                'delay_severity' => $s->delay_severity,
                'current_lat' => (float) $currentLat,
                'current_lng' => (float) $currentLng,
                'current_location' => $latestEvent?->location_name ?? $s->origin?->name,
                'route' => ($s->origin?->city ?? 'Origin') . ' → ' . ($s->destination?->city ?? 'Dest'),
                'updated_at' => now()->toISOString(),
            ];
        });

        return response()->json([
            'status' => 'success',
            'timestamp' => now()->toISOString(),
            'total_active' => $liveFleet->count(),
            'fleet' => $liveFleet,
        ]);
    }
}
