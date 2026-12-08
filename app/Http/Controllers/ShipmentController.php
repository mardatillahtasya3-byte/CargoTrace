<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use App\Models\Carrier;
use App\Models\Location;
use App\Models\Shipment;
use App\Models\User;
use App\Services\AiEtaPredictionService;
use App\Services\ExternalApiService;
use App\Services\GpsTelemetryService;
use App\Services\ShipmentService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class ShipmentController extends Controller
{
    public function __construct(
        protected ShipmentService $shipmentService,
        protected ExternalApiService $weatherService,
        protected AiEtaPredictionService $aiPredictor,
        protected GpsTelemetryService $gpsTelemetryService
    ) {}

    public function index(Request $request): View
    {
        $user = Auth::user();

        $query = Shipment::query()
            ->with(['customer', 'carrier', 'origin', 'destination', 'latestTrackingEvent', 'openExceptions'])
            ->forUser($user)
            ->search($request->input('search'))
            ->filterStatus($request->input('status'))
            ->filterCarrier($request->integer('carrier_id') ?: null)
            ->filterOrigin($request->integer('origin_location_id') ?: null)
            ->filterDestination($request->integer('destination_location_id') ?: null)
            ->filterScenarioGroup($request->input('scenario_group'))
            ->filterDelay($request->input('delay_status'))
            ->filterDateRange($request->input('date_from'), $request->input('date_to'))
            ->applySort($request->input('sort_by'), $request->input('sort_dir', 'desc'));

        $shipments = $query->paginate(10)->withQueryString();
        $carriers = Carrier::where('is_active', true)->orderBy('name')->get();
        $locations = Location::orderBy('country')->orderBy('name')->get();

        return view('shipments.index', compact('shipments', 'carriers', 'locations'));
    }

    public function create(): View
    {
        Gate::authorize('create', Shipment::class);

        $carriers = Carrier::where('is_active', true)->orderBy('name')->get();
        $locations = Location::orderBy('country')->orderBy('name')->get();
        $customers = User::where('role', 'customer')->orderBy('name')->get();

        return view('shipments.create', compact('carriers', 'locations', 'customers'));
    }

    public function store(Request $request): RedirectResponse
    {
        Gate::authorize('create', Shipment::class);

        $validated = $request->validate([
            'shipment_number' => ['nullable', 'string', 'unique:shipments,shipment_number'],
            'customer_id' => ['required', 'exists:users,id'],
            'carrier_id' => ['required', 'exists:carriers,id'],
            'origin_location_id' => ['required', 'exists:locations,id'],
            'destination_location_id' => ['required', 'exists:locations,id', 'different:origin_location_id'],
            'cargo_type' => ['required', 'string'],
            'scenario_group' => ['nullable', 'in:A,B,C'],
            'total_weight_kg' => ['required', 'numeric', 'min:0.01'],
            'total_volume_cbm' => ['nullable', 'numeric', 'min:0'],
            'expected_departure' => ['required', 'date'],
            'expected_arrival' => ['required', 'date', 'after:expected_departure'],
            'estimated_arrival' => ['nullable', 'date'],
            'special_instructions' => ['nullable', 'string'],
            'items' => ['nullable', 'array'],
            'items.*.item_description' => ['nullable', 'string'],
            'items.*.package_type' => ['nullable', 'string'],
            'items.*.quantity' => ['nullable', 'integer', 'min:1'],
            'items.*.weight_kg' => ['nullable', 'numeric', 'min:0'],
            'items.*.volume_cbm' => ['nullable', 'numeric', 'min:0'],
            'items.*.hs_code' => ['nullable', 'string'],
        ]);

        if (! empty($validated['items'])) {
            $validated['items'] = array_filter($validated['items'], fn ($i) => ! empty($i['item_description']));
        }

        $shipment = $this->shipmentService->createShipment($validated, Auth::user());

        return redirect()->route('shipments.show', $shipment)
            ->with('success', "Pengiriman {$shipment->shipment_number} berhasil dibuat.");
    }

    public function show(Shipment $shipment): View
    {
        Gate::authorize('view', $shipment);

        $shipment->load([
            'customer',
            'carrier',
            'origin',
            'destination',
            'items',
            'trackingEvents.location',
            'trackingEvents.creator',
            'exceptions.loggedBy',
            'exceptions.resolvedBy',
            'invoices',
            'integrationLogs',
            'gpsTelemetryLogs',
        ]);

        $mapPoints = [];

        if ($shipment->origin && $shipment->origin->latitude && $shipment->origin->longitude) {
            $mapPoints[] = [
                'type' => 'origin',
                'name' => $shipment->origin->name . ' (' . $shipment->origin->city . ')',
                'lat' => (float) $shipment->origin->latitude,
                'lng' => (float) $shipment->origin->longitude,
                'time' => $shipment->expected_departure->format('M d, Y H:i'),
                'description' => 'Scheduled Departure Origin',
            ];
        }

        foreach ($shipment->trackingEvents as $event) {
            if ($event->latitude && $event->longitude) {
                $mapPoints[] = [
                    'type' => $event->is_exception ? 'exception' : 'waypoint',
                    'name' => $event->location_name,
                    'lat' => (float) $event->latitude,
                    'lng' => (float) $event->longitude,
                    'status' => $event->status,
                    'time' => $event->event_time->format('M d, Y H:i'),
                    'description' => $event->description,
                ];
            }
        }

        if ($shipment->destination && $shipment->destination->latitude && $shipment->destination->longitude) {
            $mapPoints[] = [
                'type' => 'destination',
                'name' => $shipment->destination->name . ' (' . $shipment->destination->city . ')',
                'lat' => (float) $shipment->destination->latitude,
                'lng' => (float) $shipment->destination->longitude,
                'time' => $shipment->expected_arrival->format('M d, Y H:i'),
                'description' => 'Target Destination Port/Hub',
            ];
        }

        $latestEventWithCoords = $shipment->trackingEvents->whereNotNull('latitude')->last();
        $targetLat = $latestEventWithCoords?->latitude ?? $shipment->destination?->latitude ?? $shipment->origin?->latitude;
        $targetLng = $latestEventWithCoords?->longitude ?? $shipment->destination?->longitude ?? $shipment->origin?->longitude;
        $weatherLocationName = $latestEventWithCoords?->location_name ?? $shipment->destination?->name ?? 'Current Area';

        $weather = null;
        if ($targetLat && $targetLng) {
            $weather = $this->weatherService->getWeather((float) $targetLat, (float) $targetLng);
            $weather['location_name'] = $weatherLocationName;
        }

        $aiPrediction = $this->aiPredictor->predict($shipment, $weather);
        $allLocations = Location::orderBy('name')->get();

        $serviceType = $shipment->carrier?->service_type ?? 'OCEAN';
        $vehicleType = match ($serviceType) {
            'AIR' => 'PESAWAT',
            'GROUND' => 'TRUK',
            default => 'KAPAL',
        };
        $vehicleName = match ($serviceType) {
            'AIR' => 'Air Cargo ' . ($shipment->carrier?->code ?? 'FL') . '-' . substr($shipment->shipment_number, -3),
            'GROUND' => 'Express Truck ' . ($shipment->carrier?->code ?? 'TR') . '-' . substr($shipment->shipment_number, -3),
            default => 'MV ' . ($shipment->carrier?->name ?? 'Cargo') . ' Pioneer ' . substr($shipment->shipment_number, -3),
        };
        $liveSpeed = match ($serviceType) {
            'AIR' => '480 knots (890 km/j)',
            'GROUND' => '65 km/j',
            default => '18.4 knots (34 km/j)',
        };
        $latestGps = $shipment->gpsTelemetryLogs->first();

        $liveMapMeta = [
            'shipment_id' => $shipment->id,
            'shipment_number' => $shipment->shipment_number,
            'service_type' => $serviceType,
            'vehicle_type' => $vehicleType,
            'vehicle_name' => $vehicleName,
            'current_status' => $shipment->current_status,
            'origin_city' => $shipment->origin?->city ?? 'Asal',
            'dest_city' => $shipment->destination?->city ?? 'Tujuan',
            'speed' => $liveSpeed,
            'current_location_name' => $shipment->trackingEvents->last()?->location_name ?? $shipment->origin?->name ?? 'Dalam Rute',
            'latest_gps_lat' => $latestGps ? (float) $latestGps->latitude : null,
            'latest_gps_lng' => $latestGps ? (float) $latestGps->longitude : null,
            'live_poll_url' => route('api.fleet.live', ['shipment_id' => $shipment->id]),
        ];

        return view('shipments.show', compact('shipment', 'mapPoints', 'weather', 'aiPrediction', 'allLocations', 'liveMapMeta'));
    }

    public function edit(Shipment $shipment): View
    {
        Gate::authorize('update', $shipment);

        $carriers = Carrier::where('is_active', true)->orderBy('name')->get();
        $locations = Location::orderBy('country')->orderBy('name')->get();
        $customers = User::where('role', 'customer')->orderBy('name')->get();

        return view('shipments.edit', compact('shipment', 'carriers', 'locations', 'customers'));
    }

    public function update(Request $request, Shipment $shipment): RedirectResponse
    {
        Gate::authorize('update', $shipment);

        $validated = $request->validate([
            'customer_id' => ['sometimes', 'exists:users,id'],
            'carrier_id' => ['required', 'exists:carriers,id'],
            'origin_location_id' => ['sometimes', 'exists:locations,id'],
            'destination_location_id' => ['sometimes', 'exists:locations,id', 'different:origin_location_id'],
            'cargo_type' => ['required', 'string'],
            'scenario_group' => ['sometimes', 'in:A,B,C'],
            'total_weight_kg' => ['required', 'numeric', 'min:0.01'],
            'total_volume_cbm' => ['nullable', 'numeric', 'min:0'],
            'expected_departure' => ['required', 'date'],
            'expected_arrival' => ['required', 'date', 'after:expected_departure'],
            'estimated_arrival' => ['nullable', 'date'],
            'special_instructions' => ['nullable', 'string'],
        ]);

        $this->shipmentService->updateShipment($shipment, $validated, Auth::user());

        return redirect()->route('shipments.show', $shipment)
            ->with('success', 'Data pengiriman berhasil diperbarui.');
    }

    public function destroy(Shipment $shipment): RedirectResponse
    {
        Gate::authorize('delete', $shipment);

        $shipmentNumber = $shipment->shipment_number;
        $shipmentId = $shipment->id;
        $shipment->delete();

        AuditLog::record('DELETE', 'Shipment', $shipmentId, ['shipment_number' => $shipmentNumber], null, Auth::user());

        return redirect()->route('shipments.index')
            ->with('success', "Pengiriman {$shipmentNumber} berhasil dihapus.");
    }

    public function reopen(Request $request, Shipment $shipment): RedirectResponse
    {
        $user = Auth::user();
        if (! $user->isAdmin()) {
            abort(403, 'Only Administrators can perform the special reopen procedure.');
        }

        $validated = $request->validate([
            'reason' => ['required', 'string', 'min:10', 'max:500'],
        ]);

        $this->shipmentService->reopenTerminalShipment($shipment, $validated['reason'], $user);

        return redirect()->route('shipments.show', $shipment)
            ->with('success', "Prosedur khusus Admin: Pengiriman {$shipment->shipment_number} berhasil dibuka kembali ke status IN_TRANSIT.");
    }

    public function pingGps(Shipment $shipment): RedirectResponse
    {
        Gate::authorize('update', $shipment);

        $ping = $this->gpsTelemetryService->simulateNextPing($shipment);

        return redirect()->route('shipments.show', $shipment)
            ->with('success', "Simulasi GPS IoT ({$ping->device_id}) tercatat di koordinat {$ping->latitude}, {$ping->longitude}.");
    }
}
