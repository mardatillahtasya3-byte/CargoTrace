<?php

namespace App\Services;

use App\Models\AuditLog;
use App\Models\Notification;
use App\Models\Shipment;
use App\Models\ShipmentException;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class ExceptionService
{
    public function __construct(
        protected EtaService $etaService,
        protected ShipmentService $shipmentService
    ) {}

    /**
     * Log a new exception on a shipment.
     */
    public function logException(Shipment $shipment, array $data, ?User $actor = null): ShipmentException
    {
        return DB::transaction(function () use ($shipment, $data, $actor) {
            $detectedAt = Carbon::parse($data['detected_at'] ?? now());

            $exception = $shipment->exceptions()->create([
                'exception_type' => $data['exception_type'],
                'severity' => $data['severity'] ?? 'MEDIUM',
                'status' => 'OPEN',
                'description' => $data['description'],
                'detected_at' => $detectedAt,
                'logged_by_user_id' => $actor?->id,
            ]);

            // If additional delay hours are reported due to this exception, adjust shipment ETA
            if (! empty($data['additional_delay_hours'])) {
                $currentEta = $shipment->estimated_arrival 
                    ? Carbon::parse($shipment->estimated_arrival) 
                    : Carbon::parse($shipment->expected_arrival);

                $newEta = $currentEta->copy()->addHours((float) $data['additional_delay_hours']);
                $this->etaService->applyEtaEvaluation($shipment, $newEta);
            }

            // Append tracking event reflecting exception
            $shipment->trackingEvents()->create([
                'event_type' => 'EXCEPTION',
                'status' => $shipment->current_status,
                'location_name' => $data['location_name'] ?? 'Operational Node',
                'latitude' => $data['latitude'] ?? null,
                'longitude' => $data['longitude'] ?? null,
                'event_time' => $detectedAt,
                'description' => "[EXCEPTION: {$exception->exception_type}] {$exception->description}",
                'is_exception' => true,
                'created_by_user_id' => $actor?->id,
            ]);

            // Notify customer (In-App + Email)
            Notification::create([
                'user_id' => $shipment->customer_id,
                'shipment_id' => $shipment->id,
                'title' => "Exception Alert: {$exception->exception_type}",
                'message' => "An operational issue ({$exception->exception_type}) was recorded for shipment {$shipment->shipment_number}: {$exception->description}",
                'type' => 'DANGER',
                'link' => "/shipments/{$shipment->id}",
            ]);

            $this->shipmentService->dispatchEmailAlert(
                $shipment,
                "Exception Alert: {$exception->exception_type}",
                "An operational issue ({$exception->exception_type}) was recorded for shipment {$shipment->shipment_number}: {$exception->description}",
                'DANGER'
            );

            // Audit log
            AuditLog::record(
                action: 'EXCEPTION_LOGGED',
                entityType: 'ShipmentException',
                entityId: $exception->id,
                oldValues: null,
                newValues: $exception->toArray(),
                actor: $actor
            );

            return $exception;
        });
    }

    /**
     * Resolve or update an existing exception.
     */
    public function resolveException(ShipmentException $exception, array $data, ?User $actor = null): ShipmentException
    {
        return DB::transaction(function () use ($exception, $data, $actor) {
            $oldValues = $exception->toArray();

            $status = $data['status'] ?? 'RESOLVED';
            $resolvedAt = $status === 'RESOLVED' ? ($data['resolved_at'] ?? now()) : null;

            $exception->update([
                'status' => $status,
                'resolution_notes' => $data['resolution_notes'] ?? $exception->resolution_notes,
                'resolved_at' => $resolvedAt,
                'resolved_by_user_id' => $actor?->id,
            ]);

            $shipment = $exception->shipment;

            // Notify customer of resolution
            if ($status === 'RESOLVED') {
                Notification::create([
                    'user_id' => $shipment->customer_id,
                    'shipment_id' => $shipment->id,
                    'title' => "Exception Resolved: {$exception->exception_type}",
                    'message' => "The issue ({$exception->exception_type}) on shipment {$shipment->shipment_number} has been resolved. Notes: {$exception->resolution_notes}",
                    'type' => 'SUCCESS',
                    'link' => "/shipments/{$shipment->id}",
                ]);

                $this->shipmentService->dispatchEmailAlert(
                    $shipment,
                    "Exception Resolved: {$exception->exception_type}",
                    "The issue ({$exception->exception_type}) on shipment {$shipment->shipment_number} has been resolved. Notes: {$exception->resolution_notes}",
                    'SUCCESS'
                );
            }

            // Audit log
            AuditLog::record(
                action: 'EXCEPTION_RESOLVED',
                entityType: 'ShipmentException',
                entityId: $exception->id,
                oldValues: $oldValues,
                newValues: $exception->fresh()->toArray(),
                actor: $actor
            );

            return $exception->fresh();
        });
    }
}
