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
            ->when($request->filled('shipment_id'), fn ($q) => $q->where('id', $request->integer('shipment_id')))
            ->with(['carrier', 'origin', 'destination', 'trackingEvents', 'gpsTelemetryLogs', 'openExceptions'])
            ->latest('id')
            ->get();

        $liveFleet = $shipments->map(function ($s) {
            $latestEvent = $s->trackingEvents->whereNotNull('latitude')->last();
            $latestGps = $s->gpsTelemetryLogs->first();

            $useGps = $latestGps && (! $latestEvent || $latestGps->recorded_at?->gt($latestEvent->event_time));

            $currentLat = $useGps
                ? $latestGps->latitude
                : ($latestEvent?->latitude ?? $s->origin?->latitude ?? 0);
            $currentLng = $useGps
                ? $latestGps->longitude
                : ($latestEvent?->longitude ?? $s->origin?->longitude ?? 0);

            $serviceType = $s->carrier?->service_type ?? 'OCEAN';
            $vehicleType = match($serviceType) {
                'AIR' => 'PESAWAT',
                'GROUND' => 'TRUK',
                default => 'KAPAL',
            };

            $vehicleName = match($serviceType) {
                'AIR' => 'Air Cargo ' . ($s->carrier?->code ?? 'FL') . '-' . substr($s->shipment_number, -3),
                'GROUND' => 'Express Truck ' . ($s->carrier?->code ?? 'TR') . '-' . substr($s->shipment_number, -3),
                default => 'MV ' . ($s->carrier?->name ?? 'Cargo') . ' Pioneer ' . substr($s->shipment_number, -3),
            };

            $speed = match($serviceType) {
                'AIR' => ($s->current_status === 'IN_TRANSIT' ? '480 knots (890 km/j)' : '0 km/j (Standby)'),
                'GROUND' => ($s->current_status === 'IN_TRANSIT' ? '65 km/j' : '0 km/j (Parkir)'),
                default => ($s->current_status === 'IN_TRANSIT' ? '18.4 knots (34 km/j)' : '0 knots (Berlabuh)'),
            };

            return [
                'id' => $s->id,
                'shipment_number' => $s->shipment_number,
                'vehicle_name' => $vehicleName,
                'vehicle_type' => $vehicleType,
                'carrier_name' => $s->carrier?->name,
                'current_status' => $s->current_status,
                'delay_status' => $s->delay_status,
                'delay_hours' => $s->delay_duration_hours,
                'delay_severity' => $s->delay_severity,
                'current_lat' => (float) $currentLat,
                'current_lng' => (float) $currentLng,
                'current_location' => $useGps
                    ? 'GPS IoT (' . number_format((float) $latestGps->latitude, 4) . ', ' . number_format((float) $latestGps->longitude, 4) . ')'
                    : ($latestEvent?->location_name ?? $s->origin?->name),
                'origin_city' => $s->origin?->city ?? 'Origin',
                'dest_city' => $s->destination?->city ?? 'Dest',
                'speed' => $speed,
                'route' => ($s->origin?->city ?? 'Origin') . ' → ' . ($s->destination?->city ?? 'Dest'),
                'events_count' => $s->trackingEvents->count(),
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
