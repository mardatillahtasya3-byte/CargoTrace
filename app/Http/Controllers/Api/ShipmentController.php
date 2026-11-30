<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\Shipment;
use App\Services\ShipmentService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

class ShipmentController extends Controller
{
    public function __construct(
        protected ShipmentService $shipmentService
    ) {}

    /**
     * List shipments with server-side filtering, searching, and pagination.
     */
    public function index(Request $request): JsonResponse
    {
        $user = $request->user();

        $query = Shipment::query()
            ->with(['customer:id,name,email,company_name', 'carrier:id,name,code', 'origin:id,name,city,country_code', 'destination:id,name,city,country_code'])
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

        $perPage = (int) $request->input('per_page', 15);
        $shipments = $query->paginate($perPage);

        return response()->json($shipments);
    }

    /**
     * Store a newly created shipment.
     */
    public function store(Request $request): JsonResponse
    {
        $user = $request->user();
        Gate::authorize('create', Shipment::class);

        $validated = $request->validate([
            'shipment_number' => ['nullable', 'string', 'unique:shipments,shipment_number'],
            'customer_id' => ['required', 'exists:users,id'],
            'carrier_id' => ['required', 'exists:carriers,id'],
            'origin_location_id' => ['required', 'exists:locations,id'],
            'destination_location_id' => ['required', 'exists:locations,id', 'different:origin_location_id'],
            'cargo_type' => ['nullable', 'string'],
            'scenario_group' => ['nullable', 'in:A,B,C'],
            'total_weight_kg' => ['required', 'numeric', 'min:0.01'],
            'total_volume_cbm' => ['nullable', 'numeric', 'min:0'],
            'expected_departure' => ['required', 'date'],
            'expected_arrival' => ['required', 'date', 'after:expected_departure'],
            'estimated_arrival' => ['nullable', 'date'],
            'special_instructions' => ['nullable', 'string'],
            'items' => ['nullable', 'array'],
            'items.*.item_description' => ['required_with:items', 'string'],
            'items.*.package_type' => ['nullable', 'string'],
            'items.*.quantity' => ['required_with:items', 'integer', 'min:1'],
            'items.*.weight_kg' => ['required_with:items', 'numeric', 'min:0'],
            'items.*.volume_cbm' => ['nullable', 'numeric', 'min:0'],
            'items.*.hs_code' => ['nullable', 'string'],
            'items.*.is_hazardous' => ['nullable', 'boolean'],
        ]);

        $shipment = $this->shipmentService->createShipment($validated, $user);

        return response()->json([
            'message' => 'Shipment created successfully.',
            'data' => $shipment,
        ], 201);
    }

    /**
     * Display shipment details including timeline and exceptions.
     */
    public function show(Request $request, Shipment $shipment): JsonResponse
    {
        Gate::authorize('view', $shipment);

        $shipment->load([
            'customer',
            'carrier',
            'origin',
            'destination',
            'items',
            'trackingEvents.location',
            'trackingEvents.creator:id,name,role',
            'exceptions.loggedBy:id,name,role',
            'exceptions.resolvedBy:id,name,role',
        ]);

        return response()->json([
            'data' => $shipment,
        ]);
    }

    /**
     * Update existing shipment.
     */
    public function update(Request $request, Shipment $shipment): JsonResponse
    {
        Gate::authorize('update', $shipment);

        $validated = $request->validate([
            'carrier_id' => ['sometimes', 'exists:carriers,id'],
            'origin_location_id' => ['sometimes', 'exists:locations,id'],
            'destination_location_id' => ['sometimes', 'exists:locations,id'],
            'cargo_type' => ['sometimes', 'string'],
            'total_weight_kg' => ['sometimes', 'numeric', 'min:0'],
            'total_volume_cbm' => ['sometimes', 'numeric', 'min:0'],
            'expected_departure' => ['sometimes', 'date'],
            'expected_arrival' => ['sometimes', 'date'],
            'estimated_arrival' => ['sometimes', 'date'],
            'current_status' => ['sometimes', 'string', 'in:CREATED,BOOKED,PICKED_UP,IN_TRANSIT,DELIVERED,CANCELLED'],
            'special_instructions' => ['nullable', 'string'],
        ]);

        $updated = $this->shipmentService->updateShipment($shipment, $validated, $request->user());

        return response()->json([
            'message' => 'Shipment updated successfully.',
            'data' => $updated,
        ]);
    }

    /**
     * Soft delete shipment.
     */
    public function destroy(Request $request, Shipment $shipment): JsonResponse
    {
        Gate::authorize('delete', $shipment);

        $shipmentId = $shipment->id;
        $shipmentNumber = $shipment->shipment_number;
        $shipment->delete();

        AuditLog::record('DELETE', 'Shipment', $shipmentId, ['shipment_number' => $shipmentNumber], null, $request->user());

        return response()->json([
            'message' => "Shipment {$shipmentNumber} deleted successfully.",
        ]);
    }
}
