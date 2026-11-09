<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use App\Models\Location;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class LocationController extends Controller
{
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

        $loc = Location::create($validated);

        AuditLog::record('CREATE', 'Location', $loc->id, null, $loc->toArray(), Auth::user());

        return redirect()->route('locations.index')->with('success', "Location {$loc->name} added successfully.");
    }
}
