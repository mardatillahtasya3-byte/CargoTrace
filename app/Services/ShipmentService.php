<?php

namespace App\Services;

use App\Mail\ShipmentNotificationMail;
use App\Models\AuditLog;
use App\Models\Notification;
use App\Models\Shipment;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Validation\ValidationException;

class ShipmentService
{
    public function __construct(
        protected EtaService $etaService
    ) {}

    /**
     * Validate if a status transition is allowed.
     */
    public function validateStatusTransition(string $currentStatus, string $newStatus): void
    {
        if ($currentStatus === $newStatus) {
            return;
        }

        $allowedTransitions = config('cargotrace.allowed_status_transitions', []);

        if (! isset($allowedTransitions[$currentStatus])) {
            throw ValidationException::withMessages([
                'status' => "Current status '{$currentStatus}' is invalid or cannot be modified.",
            ]);
        }

        if (! in_array($newStatus, $allowedTransitions[$currentStatus], true)) {
            $allowedList = implode(', ', $allowedTransitions[$currentStatus]) ?: 'None (Terminal state)';
            throw ValidationException::withMessages([
                'status' => "Invalid status transition from '{$currentStatus}' to '{$newStatus}'. Allowed transitions: {$allowedList}.",
            ]);
        }
    }

    /**
     * Create a new shipment with items, initial tracking event, and notifications.
     */
    public function createShipment(array $data, ?User $actor = null): Shipment
    {
        return DB::transaction(function () use ($data, $actor) {
            // Generate unique shipment number if not provided
            $shipmentNumber = $data['shipment_number'] ?? $this->generateShipmentNumber();

            // Evaluate ETA / Delay
            $expectedArrival = Carbon::parse($data['expected_arrival']);
            $estimatedArrival = isset($data['estimated_arrival']) 
                ? Carbon::parse($data['estimated_arrival']) 
                : $expectedArrival;

            $delayDurationHours = 0.0;
            $delayStatus = 'ON_TIME';
            $delaySeverity = 'NONE';
            $delayReason = null;

            if ($estimatedArrival->greaterThan($expectedArrival)) {
                $delayDurationHours = round($expectedArrival->floatDiffInHours($estimatedArrival), 2);
                $delayStatus = 'DELAYED';
                $lowMax = config('cargotrace.delay_severity_levels.low_max_hours', 6);
                $medMax = config('cargotrace.delay_severity_levels.medium_max_hours', 24);

                $delaySeverity = $delayDurationHours <= $lowMax ? 'LOW' : ($delayDurationHours <= $medMax ? 'MEDIUM' : 'HIGH');
                $delayReason = "Estimated arrival is {$delayDurationHours} hours past scheduled arrival.";
            }

            $shipment = Shipment::create([
                'shipment_number' => $shipmentNumber,
                'customer_id' => $data['customer_id'],
                'carrier_id' => $data['carrier_id'],
                'origin_location_id' => $data['origin_location_id'],
                'destination_location_id' => $data['destination_location_id'],
                'cargo_type' => $data['cargo_type'] ?? 'GENERAL',
                'scenario_group' => strtoupper($data['scenario_group'] ?? app(GroupScenarioService::class)->getActiveScenarioCode()),
                'total_weight_kg' => $data['total_weight_kg'] ?? 0,
                'total_volume_cbm' => $data['total_volume_cbm'] ?? 0,
                'expected_departure' => $data['expected_departure'],
                'expected_arrival' => $data['expected_arrival'],
                'estimated_arrival' => $estimatedArrival,
                'current_status' => 'CREATED',
                'delay_status' => $delayStatus,
                'delay_duration_hours' => $delayDurationHours,
                'delay_severity' => $delaySeverity,
                'delay_reason' => $delayReason,
                'special_instructions' => $data['special_instructions'] ?? null,
            ]);

            // Create items if provided
            if (! empty($data['items']) && is_array($data['items'])) {
                foreach ($data['items'] as $item) {
                    $shipment->items()->create([
                        'item_description' => $item['item_description'] ?? 'Cargo item',
                        'package_type' => $item['package_type'] ?? 'BOX',
                        'quantity' => $item['quantity'] ?? 1,
                        'weight_kg' => $item['weight_kg'] ?? 0,
                        'volume_cbm' => $item['volume_cbm'] ?? null,
                        'hs_code' => $item['hs_code'] ?? null,
                        'is_hazardous' => $item['is_hazardous'] ?? false,
                    ]);
                }
            }

            // Create initial tracking event
            $origin = $shipment->origin;
            $shipment->trackingEvents()->create([
                'event_type' => 'CREATED',
                'status' => 'CREATED',
                'location_id' => $origin?->id,
                'location_name' => $origin ? "{$origin->name}, {$origin->city}" : 'Origin Station',
                'latitude' => $origin?->latitude,
                'longitude' => $origin?->longitude,
                'event_time' => now(),
                'description' => 'Shipment booking created in system.',
                'created_by_user_id' => $actor?->id,
            ]);

            // Notify customer (In-App + Email)
            Notification::create([
                'user_id' => $shipment->customer_id,
                'shipment_id' => $shipment->id,
                'title' => 'Shipment Created',
                'message' => "Shipment {$shipment->shipment_number} has been created and registered in the system.",
                'type' => 'INFO',
                'link' => "/shipments/{$shipment->id}",
            ]);

            $this->dispatchEmailAlert(
                $shipment,
                'Shipment Created',
                "Shipment {$shipment->shipment_number} has been created and registered in the system.",
                'INFO'
            );

            // Audit log
            AuditLog::record(
                action: 'CREATE',
                entityType: 'Shipment',
                entityId: $shipment->id,
                oldValues: null,
                newValues: $shipment->toArray(),
                actor: $actor
            );

            return $shipment->load(['customer', 'carrier', 'origin', 'destination', 'items', 'trackingEvents']);
        });
    }

    /**
     * Update shipment details.
     */
    public function updateShipment(Shipment $shipment, array $data, ?User $actor = null): Shipment
    {
        return DB::transaction(function () use ($shipment, $data, $actor) {
            $oldValues = $shipment->toArray();

            // If status is being directly modified, validate transition
            if (isset($data['current_status']) && $data['current_status'] !== $shipment->current_status) {
                $this->validateStatusTransition($shipment->current_status, $data['current_status']);
            }

            // Re-evaluate ETA if expected or estimated arrival changed
            if (isset($data['expected_arrival']) || isset($data['estimated_arrival'])) {
                $expected = Carbon::parse($data['expected_arrival'] ?? $shipment->expected_arrival);
                $estimated = Carbon::parse($data['estimated_arrival'] ?? ($shipment->estimated_arrival ?? $expected));

                $shipment->expected_arrival = $expected;
                $delayEvaluation = $this->etaService->evaluateDelay($shipment, $estimated);
                $data['delay_status'] = $delayEvaluation['delay_status'];
                $data['delay_duration_hours'] = $delayEvaluation['delay_duration_hours'];
                $data['delay_severity'] = $delayEvaluation['delay_severity'];
                $data['delay_reason'] = $delayEvaluation['delay_reason'] ?? $shipment->delay_reason;
            }

            $shipment->update($data);

            // Audit log
            AuditLog::record(
                action: 'UPDATE',
                entityType: 'Shipment',
                entityId: $shipment->id,
                oldValues: $oldValues,
                newValues: $shipment->fresh()->toArray(),
                actor: $actor
            );

            return $shipment->fresh();
        });
    }

    /**
     * Special Admin-only procedure to reopen a terminal (DELIVERED/CANCELLED) shipment with mandatory justification.
     */
    public function reopenTerminalShipment(Shipment $shipment, string $reason, User $actor): Shipment
    {
        if (! $actor->isAdmin()) {
            throw ValidationException::withMessages([
                'authorization' => 'Only Administrators are authorized to execute the terminal shipment reopen procedure.',
            ]);
        }

        if (! $shipment->isDelivered() && ! $shipment->isCancelled()) {
            throw ValidationException::withMessages([
                'status' => 'Only terminal shipments (DELIVERED or CANCELLED) require the special reopen procedure.',
            ]);
        }

        return DB::transaction(function () use ($shipment, $reason, $actor) {
            $oldStatus = $shipment->current_status;
            $targetStatus = 'IN_TRANSIT';

            $shipment->update([
                'current_status' => $targetStatus,
                'actual_arrival' => null,
            ]);

            $shipment->trackingEvents()->create([
                'event_type' => 'SPECIAL_REOPEN',
                'status' => $targetStatus,
                'location_name' => 'Control Tower Admin Override',
                'event_time' => now(),
                'description' => "[SPECIAL REOPEN FROM {$oldStatus}] Reason: {$reason}",
                'is_exception' => true,
                'created_by_user_id' => $actor->id,
            ]);

            Notification::create([
                'user_id' => $shipment->customer_id,
                'shipment_id' => $shipment->id,
                'title' => 'Shipment Reopened (Admin Procedure)',
                'message' => "Shipment {$shipment->shipment_number} was reopened from {$oldStatus} to {$targetStatus}. Reason: {$reason}",
                'type' => 'WARNING',
                'link' => "/shipments/{$shipment->id}",
            ]);

            AuditLog::record(
                action: 'SPECIAL_REOPEN',
                entityType: 'Shipment',
                entityId: $shipment->id,
                oldValues: ['current_status' => $oldStatus],
                newValues: ['current_status' => $targetStatus, 'reason' => $reason],
                actor: $actor
            );

            return $shipment->fresh();
        });
    }

    /**
     * Dispatch email notification safely without blocking transactions if mail transport is unavailable.
     */
    public function dispatchEmailAlert(Shipment $shipment, string $title, string $message, string $type = 'INFO'): void
    {
        try {
            $customer = $shipment->customer;
            if ($customer && $customer->email) {
                Mail::to($customer->email)->send(new ShipmentNotificationMail($shipment, $title, $message, $type));
            }
        } catch (\Throwable $e) {
            Log::info("Email alert skipped/logged ({$title}): {$e->getMessage()}");
        }
    }

    /**
     * Generate unique reference shipment number: CT-YYYY-XXXXX
     */
    protected function generateShipmentNumber(): string
    {
        $year = date('Y');
        $random = strtoupper(substr(bin2hex(random_bytes(3)), 0, 5));
        $number = "CT-{$year}-{$random}";

        while (Shipment::where('shipment_number', $number)->exists()) {
            $random = strtoupper(substr(bin2hex(random_bytes(3)), 0, 5));
            $number = "CT-{$year}-{$random}";
        }

        return $number;
    }
}
