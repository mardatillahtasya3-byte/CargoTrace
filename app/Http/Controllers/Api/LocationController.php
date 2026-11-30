<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\Location;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class LocationController extends Controller
{
    public function index(): JsonResponse
    {
        $locations = Location::orderBy('country')->orderBy('name')->get();

        return response()->json([
            'data' => $locations,
        ]);
    }

    public function store(Request $request): JsonResponse
    {
        $user = $request->user();
        if (! $user->isAdmin()) {
            return response()->json(['message' => 'Unauthorized. Only admins can register locations.'], 403);
        }

        $validated = $request->validate([
            'code' => ['required', 'string', 'max:20', 'unique:locations,code'],
            'name' => ['required', 'string', 'max:255'],
            'type' => ['required', 'string', 'in:PORT,AIRPORT,WAREHOUSE,HUB,CUSTOMS'],
            'city' => ['required', 'string', 'max:100'],
            'country' => ['required', 'string', 'max:100'],
            'country_code' => ['required', 'string', 'max:3'],
            'latitude' => ['required', 'numeric', 'between:-90,90'],
            'longitude' => ['required', 'numeric', 'between:-180,180'],
            'timezone' => ['nullable', 'string', 'max:100'],
        ]);

        $location = Location::create($validated);

        AuditLog::record('CREATE', 'Location', $location->id, null, $location->toArray(), $user);

        return response()->json([
            'message' => 'Location created successfully.',
            'data' => $location,
        ], 201);
    }

    public function update(Request $request, Location $location): JsonResponse
    {
        $user = $request->user();
        if (! $user->isAdmin()) {
            return response()->json(['message' => 'Unauthorized.'], 403);
        }

        $validated = $request->validate([
            'name' => ['sometimes', 'string', 'max:255'],
            'type' => ['sometimes', 'string', 'in:PORT,AIRPORT,WAREHOUSE,HUB,CUSTOMS'],
            'city' => ['sometimes', 'string', 'max:100'],
            'country' => ['sometimes', 'string', 'max:100'],
            'country_code' => ['sometimes', 'string', 'max:3'],
            'latitude' => ['sometimes', 'numeric', 'between:-90,90'],
            'longitude' => ['sometimes', 'numeric', 'between:-180,180'],
            'timezone' => ['nullable', 'string', 'max:100'],
        ]);

        $location->update($validated);
        return response()->json(['message' => 'Location updated successfully.', 'data' => $location->fresh()]);
    }

    public function destroy(Request $request, Location $location): JsonResponse
    {
        $user = $request->user();
        if (! $user->isAdmin()) {
            return response()->json(['message' => 'Unauthorized.'], 403);
        }

        if ($location->outboundShipments()->exists() || $location->inboundShipments()->exists()) {
            return response()->json(['message' => 'Location in use by shipments.'], 422);
        }

        $location->delete();
        return response()->json(['message' => 'Location deleted successfully.']);
    }
}
