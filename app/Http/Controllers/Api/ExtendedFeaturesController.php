<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\Invoice;
use App\Models\Shipment;
use App\Models\User;
use App\Services\AiEtaPredictionService;
use App\Services\BillingService;
use App\Services\ExternalApiService;
use App\Services\ExternalIntegrationService;
use App\Services\GpsTelemetryService;
use App\Services\GroupScenarioService;
use App\Services\MicroserviceHealthService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;

class ExtendedFeaturesController extends Controller
{
    public function usersIndex(Request $request): JsonResponse
    {
        $actor = $request->user();
        if (! $actor->isAdmin() && ! $actor->isOperator()) {
            return response()->json(['message' => 'Unauthorized.'], 403);
        }

        $query = User::query()->withCount('shipments');
        if ($actor->isOperator()) {
            $query->where('role', 'customer');
        } elseif ($request->filled('role') && $request->input('role') !== 'ALL') {
            $query->where('role', $request->input('role'));
        }

        if ($request->filled('search')) {
            $s = $request->input('search');
            $query->where(fn ($q) => $q->where('name', 'like', "%{$s}%")->orWhere('email', 'like', "%{$s}%")->orWhere('company_name', 'like', "%{$s}%"));
        }

        return response()->json($query->latest('id')->paginate(15));
    }

    public function usersStore(Request $request): JsonResponse
    {
        $actor = $request->user();
        if (! $actor->isAdmin() && ! $actor->isOperator()) {
            return response()->json(['message' => 'Unauthorized.'], 403);
        }

        $allowedRoles = $actor->isAdmin() ? ['admin', 'operator', 'customer'] : ['customer'];

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', 'unique:users,email'],
            'role' => ['required', Rule::in($allowedRoles)],
            'company_name' => ['nullable', 'string', 'max:255'],
            'phone' => ['nullable', 'string', 'max:50'],
            'password' => ['required', 'string', 'min:8'],
        ]);

        $user = User::create([
            'name' => $validated['name'],
            'email' => $validated['email'],
            'role' => $actor->isAdmin() ? $validated['role'] : 'customer',
            'company_name' => $validated['company_name'] ?? null,
            'phone' => $validated['phone'] ?? null,
            'password' => Hash::make($validated['password']),
        ]);

        AuditLog::record('CREATE', 'User', $user->id, null, ['email' => $user->email, 'role' => $user->role], $actor);

        return response()->json(['message' => 'User created successfully.', 'data' => $user], 201);
    }

    public function usersUpdate(Request $request, User $user): JsonResponse
    {
        $actor = $request->user();
        if (! $actor->isAdmin() && ! ($actor->isOperator() && $user->isCustomer())) {
            return response()->json(['message' => 'Unauthorized.'], 403);
        }

        $allowedRoles = $actor->isAdmin() ? ['admin', 'operator', 'customer'] : ['customer'];

        $validated = $request->validate([
            'name' => ['sometimes', 'string', 'max:255'],
            'email' => ['sometimes', 'email', 'max:255', Rule::unique('users', 'email')->ignore($user->id)],
            'role' => ['sometimes', Rule::in($allowedRoles)],
            'company_name' => ['nullable', 'string', 'max:255'],
            'phone' => ['nullable', 'string', 'max:50'],
        ]);

        if (! $actor->isAdmin()) {
            unset($validated['role']);
        }

        $user->update($validated);
        return response()->json(['message' => 'User updated successfully.', 'data' => $user->fresh()]);
    }

    public function usersDestroy(Request $request, User $user): JsonResponse
    {
        $actor = $request->user();
        if (! $actor->isAdmin() && ! ($actor->isOperator() && $user->isCustomer())) {
            return response()->json(['message' => 'Unauthorized.'], 403);
        }

        if ($user->id === $actor->id || $user->shipments()->exists()) {
            return response()->json(['message' => 'Cannot delete active self or user with shipments.'], 422);
        }

        $user->delete();
        return response()->json(['message' => 'User deleted successfully.']);
    }

    public function geocode(Request $request, ExternalApiService $externalApi): JsonResponse
    {
        $query = (string) $request->query('q', '');
        return response()->json($externalApi->geocodeLocation($query));
    }

    public function invoicesIndex(Request $request): JsonResponse
    {
        $user = $request->user();
        $invoices = Invoice::with(['shipment:id,shipment_number', 'customer:id,name,email,company_name'])
            ->when($user->isCustomer(), fn ($q) => $q->where('customer_id', $user->id))
            ->latest('id')
            ->paginate(15);

        return response()->json($invoices);
    }

    public function invoicesStore(Request $request, BillingService $billingService): JsonResponse
    {
        $user = $request->user();
        if (! $user->isAdmin() && ! $user->isOperator()) {
            return response()->json(['message' => 'Unauthorized.'], 403);
        }

        $validated = $request->validate([
            'shipment_id' => ['required', 'exists:shipments,id'],
            'freight_charge' => ['nullable', 'numeric', 'min:0'],
            'customs_fee' => ['nullable', 'numeric', 'min:0'],
            'insurance_fee' => ['nullable', 'numeric', 'min:0'],
            'currency' => ['nullable', 'in:USD,IDR'],
            'notes' => ['nullable', 'string'],
        ]);

        $shipment = Shipment::findOrFail($validated['shipment_id']);
        $invoice = $billingService->createInvoiceForShipment($shipment, $validated, $user);

        return response()->json(['message' => 'Invoice created successfully.', 'data' => $invoice], 201);
    }

    public function invoicesPay(Request $request, Invoice $invoice, BillingService $billingService): JsonResponse
    {
        $user = $request->user();
        if ($user->isCustomer() && $invoice->customer_id !== $user->id) {
            return response()->json(['message' => 'Unauthorized to pay another customer invoice.'], 403);
        }

        $validated = $request->validate([
            'payment_method' => ['required', 'in:VIRTUAL_ACCOUNT,QRIS,WIRE_TRANSFER,CREDIT_CARD'],
        ]);

        $paid = $billingService->payInvoice($invoice, $validated['payment_method'], $user);

        return response()->json(['message' => 'Invoice paid successfully.', 'data' => $paid]);
    }

    public function simulateIntegration(Request $request, ExternalIntegrationService $integrationService): JsonResponse
    {
        $user = $request->user();
        if (! $user->isAdmin() && ! $user->isOperator()) {
            return response()->json(['message' => 'Unauthorized.'], 403);
        }

        $validated = $request->validate([
            'shipment_id' => ['required', 'exists:shipments,id'],
            'provider' => ['required', 'in:PORT_AUTHORITY,CUSTOMS_CEISA,CARRIER_API'],
            'event_code' => ['required', 'in:PORT_GATE_IN,VESSEL_DEPARTURE,CUSTOMS_CLEARED,CUSTOMS_INSPECTION_HOLD,CARRIER_AIS_SYNC'],
        ]);

        $shipment = Shipment::with(['origin', 'destination', 'carrier'])->findOrFail($validated['shipment_id']);
        $log = $integrationService->simulateIntegration($shipment, $validated['provider'], $validated['event_code'], $user);

        return response()->json(['message' => 'EDI integration simulated successfully.', 'data' => $log], 201);
    }

    public function telemetryPing(Request $request, GpsTelemetryService $gpsService): JsonResponse
    {
        $user = $request->user();
        if (! $user->isAdmin() && ! $user->isOperator()) {
            return response()->json(['message' => 'Unauthorized.'], 403);
        }

        $validated = $request->validate([
            'shipment_id' => ['required', 'exists:shipments,id'],
            'latitude' => ['nullable', 'numeric', 'between:-90,90'],
            'longitude' => ['nullable', 'numeric', 'between:-180,180'],
            'speed_knots' => ['nullable', 'numeric', 'min:0'],
            'heading_deg' => ['nullable', 'integer', 'between:0,360'],
            'temperature_c' => ['nullable', 'numeric'],
            'humidity_pct' => ['nullable', 'numeric'],
            'battery_pct' => ['nullable', 'integer', 'between:0,100'],
        ]);

        $shipment = Shipment::with(['origin', 'destination', 'carrier'])->findOrFail($validated['shipment_id']);

        $ping = isset($validated['latitude'], $validated['longitude'])
            ? $gpsService->recordPing($shipment, $validated)
            : $gpsService->simulateNextPing($shipment);

        return response()->json(['message' => 'GPS telemetry ping recorded.', 'data' => $ping], 201);
    }

    public function shipmentTelemetry(Shipment $shipment): JsonResponse
    {
        Gate::authorize('view', $shipment);

        return response()->json([
            'data' => $shipment->gpsTelemetryLogs()->take(25)->get(),
        ]);
    }

    public function aiPrediction(Shipment $shipment, AiEtaPredictionService $aiService, ExternalApiService $weatherService): JsonResponse
    {
        Gate::authorize('view', $shipment);

        $weather = null;
        if ($shipment->destination?->latitude && $shipment->destination?->longitude) {
            $weather = $weatherService->getWeather((float) $shipment->destination->latitude, (float) $shipment->destination->longitude);
        }

        return response()->json([
            'shipment_number' => $shipment->shipment_number,
            'prediction' => $aiService->predict($shipment, $weather),
        ]);
    }

    public function systemHealth(MicroserviceHealthService $healthService): JsonResponse
    {
        return response()->json($healthService->getMeshStatus());
    }

    public function switchScenario(Request $request, GroupScenarioService $scenarioService): JsonResponse
    {
        $user = $request->user();
        if (! $user->isAdmin() && ! $user->isOperator()) {
            return response()->json(['message' => 'Unauthorized.'], 403);
        }

        $validated = $request->validate([
            'group' => ['required', 'in:A,B,C'],
            'delay_threshold_hours' => ['nullable', 'numeric', 'min:1', 'max:240'],
        ]);

        $info = $scenarioService->switchScenario(
            $validated['group'],
            isset($validated['delay_threshold_hours']) ? (float) $validated['delay_threshold_hours'] : null
        );

        return response()->json([
            'message' => 'Active scenario updated.',
            'data' => $info,
        ]);
    }
}
