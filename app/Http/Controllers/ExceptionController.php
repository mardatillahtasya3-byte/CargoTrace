<?php

namespace App\Http\Controllers;

use App\Models\Shipment;
use App\Models\ShipmentException;
use App\Services\ExceptionService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Gate;

class ExceptionController extends Controller
{
    public function __construct(
        protected ExceptionService $exceptionService
    ) {}

    public function store(Request $request, Shipment $shipment): RedirectResponse
    {
        Gate::authorize('manageExceptions', $shipment);

        $validated = $request->validate([
            'exception_type' => ['required', 'string', 'in:CUSTOMS_HOLD,WEATHER_DELAY,PORT_CONGESTION,DAMAGED,MISROUTED,DOCUMENTATION_ISSUE'],
            'severity' => ['required', 'string', 'in:LOW,MEDIUM,HIGH'],
            'description' => ['required', 'string'],
            'detected_at' => ['required', 'date'],
            'location_name' => ['nullable', 'string'],
            'latitude' => ['nullable', 'numeric'],
            'longitude' => ['nullable', 'numeric'],
            'additional_delay_hours' => ['nullable', 'numeric', 'min:0'],
        ]);

        $this->exceptionService->logException($shipment, $validated, Auth::user());

        return redirect()->route('shipments.show', $shipment)
            ->with('success', 'Operational exception logged successfully.');
    }

    public function update(Request $request, ShipmentException $exception): RedirectResponse
    {
        $user = Auth::user();
        if (! $user->isAdmin() && ! $user->isOperator()) {
            abort(403, 'Unauthorized.');
        }

        $validated = $request->validate([
            'status' => ['required', 'string', 'in:OPEN,INVESTIGATING,RESOLVED'],
            'resolution_notes' => ['nullable', 'string'],
            'resolved_at' => ['nullable', 'date'],
        ]);

        $this->exceptionService->resolveException($exception, $validated, $user);

        return redirect()->route('shipments.show', $exception->shipment_id)
            ->with('success', 'Exception status updated successfully.');
    }
}
