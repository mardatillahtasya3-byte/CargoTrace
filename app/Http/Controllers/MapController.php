<?php

namespace App\Http\Controllers;

use App\Models\Carrier;
use App\Models\Location;
use App\Models\Shipment;
use App\Services\ExternalApiService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class MapController extends Controller
{
    public function __construct(
        protected ExternalApiService $weatherService
    ) {}

    /**
     * Display the Real-Time Fleet & Transportation Visibility Map.
     */
    public function index(Request $request): View
    {
        $user = Auth::user();

        // Get active shipments (in transit, picked up, booked, delivered)
        $shipments = Shipment::query()
            ->forUser($user)
            ->with(['customer', 'carrier', 'origin', 'destination', 'trackingEvents', 'gpsTelemetryLogs', 'openExceptions'])
            ->latest('id')
            ->get();

        $carriers = Carrier::where('is_active', true)->orderBy('name')->get();
        $locations = Location::all();

        // Prepare fleet data formatted for the interactive map
        $fleetData = $shipments->map(function ($s) {
            $latestEvent = $s->trackingEvents->whereNotNull('latitude')->last();
            $latestGps = $s->gpsTelemetryLogs->first();
            $useGps = $latestGps && (! $latestEvent || $latestGps->recorded_at?->gt($latestEvent->event_time));

            // Current position: latest GPS ping or latest tracking event with coords, or origin coords
            $currentLat = $useGps
                ? $latestGps->latitude
                : ($latestEvent?->latitude ?? $s->origin?->latitude ?? 0);
            $currentLng = $useGps
                ? $latestGps->longitude
                : ($latestEvent?->longitude ?? $s->origin?->longitude ?? 0);

            // Determine vehicle type and icon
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

            // Waypoints array for route polyline
            $waypoints = [];
            if ($s->origin && $s->origin->latitude) {
                $waypoints[] = [
                    'title' => 'Asal: ' . $s->origin->name . ' (' . $s->origin->city . ')',
                    'lat' => (float) $s->origin->latitude,
                    'lng' => (float) $s->origin->longitude,
                    'type' => 'origin',
                ];
            }

            foreach ($s->trackingEvents as $ev) {
                if ($ev->latitude && $ev->longitude) {
                    $waypoints[] = [
                        'title' => $ev->location_name . ' (' . $ev->status . ')',
                        'lat' => (float) $ev->latitude,
                        'lng' => (float) $ev->longitude,
                        'type' => $ev->is_exception ? 'exception' : 'waypoint',
                        'time' => $ev->event_time->format('d M, H:i'),
                        'desc' => $ev->description,
                    ];
                }
            }

            if ($s->destination && $s->destination->latitude) {
                $waypoints[] = [
                    'title' => 'Tujuan: ' . $s->destination->name . ' (' . $s->destination->city . ')',
                    'lat' => (float) $s->destination->latitude,
                    'lng' => (float) $s->destination->longitude,
                    'type' => 'destination',
                ];
            }

            // Estimate speed / progress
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
                'service_type' => $serviceType,
                'carrier_name' => $s->carrier?->name ?? 'Logistics Carrier',
                'customer_name' => $s->customer?->company_name ?? $s->customer?->name,
                'cargo_type' => $s->cargo_type,
                'weight_kg' => number_format($s->total_weight_kg),
                'current_status' => $s->current_status,
                'delay_status' => $s->delay_status,
                'delay_hours' => $s->delay_duration_hours,
                'delay_severity' => $s->delay_severity,
                'origin_city' => $s->origin?->city ?? 'Asal',
                'origin_country' => $s->origin?->country_code ?? 'ID',
                'dest_city' => $s->destination?->city ?? 'Tujuan',
                'dest_country' => $s->destination?->country_code ?? 'GL',
                'expected_departure' => $s->expected_departure->format('d M Y, H:i'),
                'expected_arrival' => $s->expected_arrival->format('d M Y, H:i'),
                'estimated_arrival' => $s->estimated_arrival?->format('d M Y, H:i') ?? $s->expected_arrival->format('d M Y, H:i'),
                'current_lat' => (float) $currentLat,
                'current_lng' => (float) $currentLng,
                'current_location_name' => $latestEvent?->location_name ?? $s->origin?->name ?? 'Posisi Terkini',
                'speed' => $speed,
                'waypoints' => $waypoints,
                'events_count' => $s->trackingEvents->count(),
                'open_exceptions_count' => $s->openExceptions->count(),
            ];
        });

        return view('map.index', compact('fleetData', 'carriers', 'locations'));
    }
}
