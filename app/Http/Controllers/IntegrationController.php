<?php

namespace App\Http\Controllers;

use App\Models\IntegrationLog;
use App\Models\Shipment;
use App\Services\ExternalIntegrationService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class IntegrationController extends Controller
{
    public function __construct(
        protected ExternalIntegrationService $integrationService
    ) {}

    public function index(): View
    {
        $logs = IntegrationLog::with(['shipment', 'triggeredBy'])->latest('id')->paginate(15);
        $shipments = Shipment::with(['origin', 'destination', 'carrier'])->latest('id')->get();

        return view('integrations.index', compact('logs', 'shipments'));
    }

    public function simulate(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'shipment_id' => ['required', 'exists:shipments,id'],
            'provider' => ['required', 'in:PORT_AUTHORITY,CUSTOMS_CEISA,CARRIER_API'],
            'event_code' => ['required', 'in:PORT_GATE_IN,VESSEL_DEPARTURE,CUSTOMS_CLEARED,CUSTOMS_INSPECTION_HOLD,CARRIER_AIS_SYNC'],
        ]);

        $shipment = Shipment::with(['origin', 'destination', 'carrier'])->findOrFail($validated['shipment_id']);
        $log = $this->integrationService->simulateIntegration(
            $shipment,
            $validated['provider'],
            $validated['event_code'],
            Auth::user()
        );

        return redirect()->route('integrations.index')
            ->with('success', "Simulasi EDI {$log->provider_name} ({$log->event_code}) berhasil dijalankan.");
    }
}
