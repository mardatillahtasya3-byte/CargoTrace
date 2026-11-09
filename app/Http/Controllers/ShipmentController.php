<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use App\Models\Carrier;
use App\Models\Location;
use App\Models\Shipment;
use App\Models\User;
use App\Services\ExternalApiService;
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
        protected ExternalApiService $weatherService
    ) {}

    public function index(Request $request): View
    {
        $user = Auth::user();

        $query = Shipment::query()
            ->with(['customer', 'carrier', 'origin', 'destination', 'latestTrackingEvent', 'openExceptions'])
            ->forUser($user)
            ->search($request->input('search'))
            ->filterStatus($request->input('status'))
            ->filterCarrier($request->input('carrier_id'))
            ->filterDelay($request->input('delay_status'))
            ->latest('id');

        $shipments = $query->paginate(10)->withQueryString();
        $carriers = Carrier::where('is_active', true)->orderBy('name')->get();

        return view('shipments.index', compact('shipments', 'carriers'));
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

        // Filter out empty items
        if (! empty($validated['items'])) {
            $validated['items'] = array_filter($validated['items'], fn ($i) => ! empty($i['item_description']));
        }

        $shipment = $this->shipmentService->createShipment($validated, Auth::user());

        return redirect()->route('shipments.show', $shipment)
            ->with('success', "Shipment {$shipment->shipment_number} created successfully.");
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
        ]);

        // Prepare coordinates for Leaflet map
        $mapPoints = [];

        // Origin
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

        // Tracking waypoints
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

        // Destination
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

        // Fetch live weather at current location or destination
        $latestEventWithCoords = $shipment->trackingEvents->whereNotNull('latitude')->last();
        $targetLat = $latestEventWithCoords?->latitude ?? $shipment->destination?->latitude ?? $shipment->origin?->latitude;
        $targetLng = $latestEventWithCoords?->longitude ?? $shipment->destination?->longitude ?? $shipment->origin?->longitude;
        $weatherLocationName = $latestEventWithCoords?->location_name ?? $shipment->destination?->name ?? 'Current Area';

        $weather = null;
        if ($targetLat && $targetLng) {
            $weather = $this->weatherService->getWeather((float) $targetLat, (float) $targetLng);
            $weather['location_name'] = $weatherLocationName;
        }

        $allLocations = Location::orderBy('name')->get();

        return view('shipments.show', compact('shipment', 'mapPoints', 'weather', 'allLocations'));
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
            'carrier_id' => ['required', 'exists:carriers,id'],
            'cargo_type' => ['required', 'string'],
            'total_weight_kg' => ['required', 'numeric', 'min:0.01'],
            'total_volume_cbm' => ['nullable', 'numeric', 'min:0'],
            'expected_departure' => ['required', 'date'],
            'expected_arrival' => ['required', 'date'],
            'estimated_arrival' => ['nullable', 'date'],
            'special_instructions' => ['nullable', 'string'],
        ]);

        $this->shipmentService->updateShipment($shipment, $validated, Auth::user());

        return redirect()->route('shipments.show', $shipment)
            ->with('success', 'Shipment updated successfully.');
    }

    public function destroy(Shipment $shipment): RedirectResponse
    {
        Gate::authorize('delete', $shipment);

        $num = $shipment->shipment_number;
        $shipment->delete();

        AuditLog::record('DELETE', 'Shipment', $shipment->id, ['shipment_number' => $num], null, Auth::user());

        return redirect()->route('shipments.index')
            ->with('success', "Shipment {$num} has been deleted.");
    }
}
