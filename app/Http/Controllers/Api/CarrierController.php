<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\Carrier;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class CarrierController extends Controller
{
    public function index(): JsonResponse
    {
        $carriers = Carrier::where('is_active', true)->orderBy('name')->get();

        return response()->json([
            'data' => $carriers,
        ]);
    }

    public function store(Request $request): JsonResponse
    {
        $user = $request->user();
        if (! $user->isAdmin()) {
            return response()->json(['message' => 'Unauthorized. Only admins can register carriers.'], 403);
        }

        $validated = $request->validate([
            'code' => ['required', 'string', 'max:10', 'unique:carriers,code'],
            'name' => ['required', 'string', 'max:255'],
            'service_type' => ['required', 'string', 'in:OCEAN,AIR,GROUND,MULTIMODAL'],
            'contact_email' => ['nullable', 'email'],
            'contact_phone' => ['nullable', 'string'],
            'tracking_url_template' => ['nullable', 'string'],
        ]);

        $carrier = Carrier::create($validated);

        AuditLog::record('CREATE', 'Carrier', $carrier->id, null, $carrier->toArray(), $user);

        return response()->json([
            'message' => 'Carrier created successfully.',
            'data' => $carrier,
        ], 201);
    }

    public function update(Request $request, Carrier $carrier): JsonResponse
    {
        $user = $request->user();
        if (! $user->isAdmin()) {
            return response()->json(['message' => 'Unauthorized.'], 403);
        }

        $validated = $request->validate([
            'name' => ['sometimes', 'string', 'max:255'],
            'service_type' => ['sometimes', 'string', 'in:OCEAN,AIR,GROUND,MULTIMODAL'],
            'contact_email' => ['nullable', 'email'],
            'contact_phone' => ['nullable', 'string'],
            'is_active' => ['sometimes', 'boolean'],
        ]);

        $carrier->update($validated);
        return response()->json(['message' => 'Carrier updated successfully.', 'data' => $carrier->fresh()]);
    }

    public function destroy(Request $request, Carrier $carrier): JsonResponse
    {
        $user = $request->user();
        if (! $user->isAdmin()) {
            return response()->json(['message' => 'Unauthorized.'], 403);
        }

        if ($carrier->shipments()->exists()) {
            $carrier->update(['is_active' => false]);
            return response()->json(['message' => 'Carrier deactivated because it has shipments.']);
        }

        $carrier->delete();
        return response()->json(['message' => 'Carrier deleted successfully.']);
    }
}
