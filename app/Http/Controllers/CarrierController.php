<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use App\Models\Carrier;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class CarrierController extends Controller
{
    public function index(): View
    {
        $carriers = Carrier::withCount('shipments')->orderBy('name')->get();
        return view('carriers.index', compact('carriers'));
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'code' => ['required', 'string', 'max:10', 'unique:carriers,code'],
            'name' => ['required', 'string', 'max:255'],
            'service_type' => ['required', 'string', 'in:OCEAN,AIR,GROUND,MULTIMODAL'],
            'contact_email' => ['nullable', 'email'],
            'contact_phone' => ['nullable', 'string'],
        ]);

        $carrier = Carrier::create($validated);

        AuditLog::record('CREATE', 'Carrier', $carrier->id, null, $carrier->toArray(), Auth::user());

        return redirect()->route('carriers.index')->with('success', "Carrier {$carrier->name} created successfully.");
    }
}
