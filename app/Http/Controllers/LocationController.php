<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use App\Models\Location;
use App\Services\ExternalApiService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class LocationController extends Controller
{
    public function __construct(
        protected ExternalApiService $externalApiService
    ) {}

    public function index(): View
    {
        $locations = Location::withCount(['outboundShipments', 'inboundShipments'])
            ->orderBy('country')
            ->orderBy('name')
            ->get();

        return view('locations.index', compact('locations'));
    }

    public function store(Request $request): RedirectResponse
    {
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

        $validated['code'] = strtoupper($validated['code']);
        $validated['country_code'] = strtoupper($validated['country_code']);

        $loc = Location::create($validated);

        AuditLog::record('CREATE', 'Location', $loc->id, null, $loc->toArray(), Auth::user());

        return redirect()->route('locations.index')->with('success', "Lokasi {$loc->name} berhasil ditambahkan.");
    }

    public function update(Request $request, Location $location): RedirectResponse
    {
        $validated = $request->validate([
            'code' => ['required', 'string', 'max:20', Rule::unique('locations', 'code')->ignore($location->id)],
            'name' => ['required', 'string', 'max:255'],
            'type' => ['required', 'string', 'in:PORT,AIRPORT,WAREHOUSE,HUB,CUSTOMS'],
            'city' => ['required', 'string', 'max:100'],
            'country' => ['required', 'string', 'max:100'],
            'country_code' => ['required', 'string', 'max:3'],
            'latitude' => ['required', 'numeric', 'between:-90,90'],
            'longitude' => ['required', 'numeric', 'between:-180,180'],
            'timezone' => ['nullable', 'string', 'max:100'],
        ]);

        $old = $location->toArray();
        $validated['code'] = strtoupper($validated['code']);
        $validated['country_code'] = strtoupper($validated['country_code']);

        $location->update($validated);

        AuditLog::record('UPDATE', 'Location', $location->id, $old, $location->fresh()->toArray(), Auth::user());

        return redirect()->route('locations.index')->with('success', "Lokasi {$location->name} berhasil diperbarui.");
    }

    public function destroy(Location $location): RedirectResponse
    {
        if ($location->outboundShipments()->exists() || $location->inboundShipments()->exists()) {
            return redirect()->route('locations.index')
                ->with('error', "Lokasi {$location->name} tidak dapat dihapus karena masih digunakan oleh data pengiriman.");
        }

        $old = $location->toArray();
        $location->delete();

        AuditLog::record('DELETE', 'Location', $old['id'], $old, null, Auth::user());

        return redirect()->route('locations.index')->with('success', "Lokasi {$old['name']} berhasil dihapus.");
    }

    public function geocode(Request $request): JsonResponse
    {
        $query = (string) $request->query('q', '');
        return response()->json($this->externalApiService->geocodeLocation($query));
    }
}
