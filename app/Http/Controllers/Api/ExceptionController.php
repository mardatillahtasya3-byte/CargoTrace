<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Shipment;
use App\Models\ShipmentException;
use App\Services\ExceptionService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

class ExceptionController extends Controller
{
    public function __construct(
        protected ExceptionService $exceptionService
    ) {}

    /**
     * Get all exceptions logged for a shipment.
     */
    public function index(Request $request, Shipment $shipment): JsonResponse
    {
        Gate::authorize('view', $shipment);

        $exceptions = $shipment->exceptions()
            ->with(['loggedBy:id,name,role', 'resolvedBy:id,name,role'])
            ->latest('detected_at')
            ->get();

        return response()->json([
            'shipment_number' => $shipment->shipment_number,
            'exceptions' => $exceptions,
        ]);
    }

    /**
     * Log a new operational exception.
     */
    public function store(Request $request, Shipment $shipment): JsonResponse
    {
        Gate::authorize('manageExceptions', $shipment);

        $validated = $request->validate([
            'exception_type' => ['required', 'string', 'in:CUSTOMS_HOLD,WEATHER_DELAY,PORT_CONGESTION,DAMAGED,MISROUTED,DOCUMENTATION_ISSUE'],
            'severity' => ['required', 'string', 'in:LOW,MEDIUM,HIGH'],
            'description' => ['required', 'string'],
            'detected_at' => ['nullable', 'date'],
            'location_name' => ['nullable', 'string'],
            'latitude' => ['nullable', 'numeric'],
            'longitude' => ['nullable', 'numeric'],
            'additional_delay_hours' => ['nullable', 'numeric', 'min:0'],
        ]);

        $exception = $this->exceptionService->logException($shipment, $validated, $request->user());

        return response()->json([
            'message' => 'Operational exception logged successfully.',
            'data' => $exception->load(['loggedBy:id,name,role']),
        ], 201);
    }

    /**
     * Resolve or update an exception status.
     */
    public function update(Request $request, ShipmentException $exception): JsonResponse
    {
        $user = $request->user();
        if (! $user->isAdmin() && ! $user->isOperator()) {
            return response()->json(['message' => 'Unauthorized.'], 403);
        }

        $validated = $request->validate([
            'status' => ['required', 'string', 'in:OPEN,INVESTIGATING,RESOLVED'],
            'resolution_notes' => ['nullable', 'string'],
            'resolved_at' => ['nullable', 'date'],
        ]);

        $updated = $this->exceptionService->resolveException($exception, $validated, $user);

        return response()->json([
            'message' => 'Exception updated successfully.',
            'data' => $updated->load(['loggedBy:id,name,role', 'resolvedBy:id,name,role']),
        ]);
    }
}
