<?php

namespace App\Services;

use App\Models\AuditLog;
use App\Models\Notification;
use App\Models\Shipment;
use App\Models\TrackingEvent;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class TrackingService
{
    public function __construct(
        protected ShipmentService $shipmentService,
        protected EtaService $etaService
    ) {}

    /**
     * Add a historical tracking event and advance lifecycle status.
     */
    public function addTrackingEvent(Shipment $shipment, array $data, ?User $actor = null): TrackingEvent
    {
        return DB::transaction(function () use ($shipment, $data, $actor) {
            $eventTime = Carbon::parse($data['event_time'] ?? now());
            $targetStatus = $data['status'] ?? $shipment->current_status;

            // 1. Terminal status check
            if ($shipment->isDelivered()) {
                throw ValidationException::withMessages([
                    'status' => 'Shipment is already DELIVERED and terminal. No further status changes are permitted.',
                ]);
            }

            if ($shipment->isCancelled()) {
                throw ValidationException::withMessages([
                    'status' => 'Shipment is CANCELLED. No further events can be appended.',
                ]);
            }

            // 2. Chronological order check: event_time cannot precede latest existing event
            $latestEvent = $shipment->trackingEvents()->latest('event_time')->first();
            if ($latestEvent && $eventTime->lt(Carbon::parse($latestEvent->event_time))) {
                throw ValidationException::withMessages([
                    'event_time' => "Event time ({$eventTime->toDateTimeString()}) cannot be earlier than the most recent recorded event ({$latestEvent->event_time->toDateTimeString()}).",
                ]);
            }

            // 3. Status transition validation
            if ($targetStatus !== $shipment->current_status) {
                $this->shipmentService->validateStatusTransition($shipment->current_status, $targetStatus);
            }

            // 4. Create the immutable tracking event
            $trackingEvent = $shipment->trackingEvents()->create([
                'event_type' => $data['event_type'] ?? $targetStatus,
                'status' => $targetStatus,
                'location_id' => $data['location_id'] ?? null,
                'location_name' => $data['location_name'] ?? 'In Transit Location',
                'latitude' => $data['latitude'] ?? null,
                'longitude' => $data['longitude'] ?? null,
                'event_time' => $eventTime,
                'description' => $data['description'] ?? "Status updated to {$targetStatus}.",
                'is_exception' => $data['is_exception'] ?? false,
                'created_by_user_id' => $actor?->id,
            ]);

            // 5. Update shipment state
            $shipmentUpdates = [
                'current_status' => $targetStatus,
            ];

            if ($targetStatus === 'DELIVERED') {
                $shipmentUpdates['actual_arrival'] = $eventTime;
            }

            if (in_array($targetStatus, ['PICKED_UP', 'IN_TRANSIT']) && ! $shipment->actual_departure) {
                $shipmentUpdates['actual_departure'] = $eventTime;
            }

            // If an updated ETA is provided with the tracking event, recalculate delay
            if (isset($data['new_estimated_arrival'])) {
                $newEta = Carbon::parse($data['new_estimated_arrival']);
                $delayEval = $this->etaService->evaluateDelay($shipment, $newEta);
                $shipmentUpdates['estimated_arrival'] = $delayEval['estimated_arrival'];
                $shipmentUpdates['delay_status'] = $delayEval['delay_status'];
                $shipmentUpdates['delay_duration_hours'] = $delayEval['delay_duration_hours'];
                $shipmentUpdates['delay_severity'] = $delayEval['delay_severity'];
                $shipmentUpdates['delay_reason'] = $delayEval['delay_reason'];
            }

            $shipment->update($shipmentUpdates);

            // 6. Notify customer of progress (In-App + Email)
            Notification::create([
                'user_id' => $shipment->customer_id,
                'shipment_id' => $shipment->id,
                'title' => "Shipment Update: {$targetStatus}",
                'message' => "Shipment {$shipment->shipment_number} status is now {$targetStatus}. {$trackingEvent->description}",
                'type' => $trackingEvent->is_exception ? 'WARNING' : 'INFO',
                'link' => "/shipments/{$shipment->id}",
            ]);

            $this->shipmentService->dispatchEmailAlert(
                $shipment,
                "Shipment Update: {$targetStatus}",
                "Shipment {$shipment->shipment_number} status is now {$targetStatus}. {$trackingEvent->description}",
                $trackingEvent->is_exception ? 'WARNING' : 'INFO'
            );

            // 7. Audit log
            AuditLog::record(
                action: 'STATUS_TRANSITION',
                entityType: 'Shipment',
                entityId: $shipment->id,
                oldValues: ['status' => $shipment->getOriginal('current_status')],
                newValues: ['status' => $targetStatus, 'event_id' => $trackingEvent->id],
                actor: $actor
            );

            return $trackingEvent;
        });
    }
}
