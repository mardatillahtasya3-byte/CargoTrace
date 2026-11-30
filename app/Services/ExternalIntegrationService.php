<?php

namespace App\Services;

use App\Models\AuditLog;
use App\Models\IntegrationLog;
use App\Models\Shipment;
use App\Models\User;
use Illuminate\Support\Facades\DB;

class ExternalIntegrationService
{
    public function __construct(
        protected TrackingService $trackingService,
        protected ExceptionService $exceptionService
    ) {}

    /**
     * Simulate EDI / Webhook integration with Port Authority, Customs (CEISA), or Carrier API.
     */
    public function simulateIntegration(Shipment $shipment, string $provider, string $eventCode, ?User $actor = null): IntegrationLog
    {
        return DB::transaction(function () use ($shipment, $provider, $eventCode, $actor) {
            $providerMeta = match ($provider) {
                'PORT_AUTHORITY' => 'PortNet / Pelindo Terminal Gate EDI',
                'CUSTOMS_CEISA' => 'DJBC CEISA 4.0 Customs Clearance Gateway',
                default => ($shipment->carrier?->name ?? 'Carrier') . ' Ocean/Air EDI Webhook',
            };

            $payload = [
                'shipment_number' => $shipment->shipment_number,
                'origin' => $shipment->origin?->code,
                'destination' => $shipment->destination?->code,
                'event_code' => $eventCode,
                'timestamp' => now()->toIso8601String(),
                'simulation' => true,
            ];

            $responseStatus = 'SUCCESS';
            $message = "Simulated {$providerMeta} response acknowledged ({$eventCode}).";

            if ($eventCode === 'CUSTOMS_INSPECTION_HOLD' && ! $shipment->isDelivered() && ! $shipment->isCancelled()) {
                $responseStatus = 'WARNING';
                $message = 'Customs Red-Line physical inspection triggered via CEISA 4.0 simulation.';
                $this->exceptionService->logException($shipment, [
                    'exception_type' => 'CUSTOMS_HOLD',
                    'severity' => 'MEDIUM',
                    'description' => 'Automated CEISA 4.0 Red-Line customs inspection notification.',
                    'location_name' => $shipment->origin?->name ?? 'Customs Terminal',
                    'additional_delay_hours' => 6,
                ], $actor);
            } elseif ($eventCode === 'CUSTOMS_CLEARED' && ! $shipment->isDelivered() && ! $shipment->isCancelled()) {
                $message = 'SPPB Customs Clearance granted via CEISA 4.0 simulation.';
                $this->trackingService->addTrackingEvent($shipment, [
                    'status' => $shipment->current_status,
                    'event_type' => 'CUSTOMS_CLEARED',
                    'location_id' => $shipment->origin_location_id,
                    'location_name' => ($shipment->origin?->name ?? 'Customs') . ' — SPPB Cleared',
                    'latitude' => $shipment->origin?->latitude,
                    'longitude' => $shipment->origin?->longitude,
                    'event_time' => now(),
                    'description' => 'Simulated CEISA 4.0 Customs Clearance (SPPB) approved.',
                ], $actor);
            } elseif ($eventCode === 'PORT_GATE_IN' && $shipment->current_status === 'BOOKED') {
                $this->trackingService->addTrackingEvent($shipment, [
                    'status' => 'PICKED_UP',
                    'event_type' => 'PICKED_UP',
                    'location_id' => $shipment->origin_location_id,
                    'location_name' => ($shipment->origin?->name ?? 'Port Terminal') . ' — Gate-In EDI',
                    'latitude' => $shipment->origin?->latitude,
                    'longitude' => $shipment->origin?->longitude,
                    'event_time' => now(),
                    'description' => 'Automated Port Terminal Gate-In confirmation received.',
                ], $actor);
            } elseif ($eventCode === 'VESSEL_DEPARTURE' && $shipment->current_status === 'PICKED_UP') {
                $this->trackingService->addTrackingEvent($shipment, [
                    'status' => 'IN_TRANSIT',
                    'event_type' => 'IN_TRANSIT',
                    'location_id' => $shipment->origin_location_id,
                    'location_name' => ($shipment->origin?->name ?? 'Port') . ' — Departure Channel',
                    'latitude' => $shipment->origin?->latitude,
                    'longitude' => $shipment->origin?->longitude,
                    'event_time' => now(),
                    'description' => 'Carrier AIS/EDI reported vessel departure from berth.',
                ], $actor);
            }

            $log = IntegrationLog::create([
                'shipment_id' => $shipment->id,
                'provider' => $provider,
                'provider_name' => $providerMeta,
                'direction' => 'INBOUND',
                'event_code' => $eventCode,
                'status' => $responseStatus,
                'payload' => $payload,
                'response_data' => [
                    'ack' => true,
                    'code' => $responseStatus === 'WARNING' ? 202 : 200,
                    'message' => $message,
                    'reference_id' => 'EDI-' . strtoupper(substr(bin2hex(random_bytes(4)), 0, 8)),
                ],
                'triggered_by_user_id' => $actor?->id,
            ]);

            AuditLog::record('INTEGRATION_SIMULATED', 'IntegrationLog', $log->id, null, $log->toArray(), $actor);

            return $log->load(['shipment', 'triggeredBy']);
        });
    }
}
