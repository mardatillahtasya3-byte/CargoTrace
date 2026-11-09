<?php

namespace App\Http\Controllers;

use App\Models\Shipment;
use App\Services\TrackingService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Gate;

class TrackingEventController extends Controller
{
    public function __construct(
        protected TrackingService $trackingService
    ) {}

    public function store(Request $request, Shipment $shipment): RedirectResponse
    {
        Gate::authorize('addTracking', $shipment);

        $validated = $request->validate([
            'event_type' => ['nullable', 'string'],
            'status' => ['required', 'string', 'in:CREATED,BOOKED,PICKED_UP,IN_TRANSIT,DELIVERED,CANCELLED'],
            'location_id' => ['nullable', 'exists:locations,id'],
            'location_name' => ['nullable', 'string', 'max:255'],
            'latitude' => ['nullable', 'numeric'],
            'longitude' => ['nullable', 'numeric'],
            'event_time' => ['required', 'date'],
            'description' => ['required', 'string'],
            'new_estimated_arrival' => ['nullable', 'date'],
        ]);

        $this->trackingService->addTrackingEvent($shipment, $validated, Auth::user());

        return redirect()->route('shipments.show', $shipment)
            ->with('success', 'New tracking event successfully recorded.');
    }
}
