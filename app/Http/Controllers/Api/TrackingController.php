<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Shipment;
use App\Services\TrackingService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

class TrackingController extends Controller
{
    public function __construct(
        protected TrackingService $trackingService
    ) {}

    /**
     * Get historical tracking timeline for a shipment.
     */
    public function index(Request $request, Shipment $shipment): JsonResponse
    {
        Gate::authorize('view', $shipment);

        $events = $shipment->trackingEvents()
            ->with(['location', 'creator:id,name,role'])
            ->orderBy('event_time', 'asc')
            ->orderBy('id', 'asc')
            ->get();

        return response()->json([
            'shipment_number' => $shipment->shipment_number,
            'current_status' => $shipment->current_status,
            'delay_status' => $shipment->delay_status,
            'events' => $events,
        ]);
    }

    /**
     * Append a new tracking event and trigger lifecycle advancement.
     */
    public function store(Request $request, Shipment $shipment): JsonResponse
    {
        Gate::authorize('addTracking', $shipment);

        $validated = $request->validate([
            'event_type' => ['nullable', 'string'],
            'status' => ['required', 'string', 'in:CREATED,BOOKED,PICKED_UP,IN_TRANSIT,DELIVERED,CANCELLED'],
            'location_id' => ['nullable', 'exists:locations,id'],
            'location_name' => ['nullable', 'string', 'max:255'],
            'latitude' => ['nullable', 'numeric', 'between:-90,90'],
            'longitude' => ['nullable', 'numeric', 'between:-180,180'],
            'event_time' => ['nullable', 'date'],
            'description' => ['required', 'string'],
            'is_exception' => ['nullable', 'boolean'],
            'new_estimated_arrival' => ['nullable', 'date'],
        ]);

        $event = $this->trackingService->addTrackingEvent($shipment, $validated, $request->user());

        return response()->json([
            'message' => 'Tracking event recorded successfully.',
            'event' => $event->load(['location', 'creator:id,name,role']),
            'shipment_status' => $shipment->fresh()->current_status,
            'delay_status' => $shipment->fresh()->delay_status,
        ], 201);
    }
}
