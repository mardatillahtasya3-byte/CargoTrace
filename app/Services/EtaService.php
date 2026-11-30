<?php

namespace App\Services;

use App\Models\Shipment;
use Carbon\Carbon;

class EtaService
{
    /**
     * Calculate delay status, duration, and severity for a shipment based on ETA.
     */
    public function evaluateDelay(Shipment $shipment, ?Carbon $newEstimatedArrival = null): array
    {
        $expectedArrival = Carbon::parse($shipment->expected_arrival);
        $estimatedArrival = $newEstimatedArrival 
            ?? ($shipment->estimated_arrival ? Carbon::parse($shipment->estimated_arrival) : $expectedArrival);

        $delayDurationHours = 0.0;
        $delayStatus = 'ON_TIME';
        $delaySeverity = 'NONE';
        $delayReason = null;

        // If estimated arrival is past expected arrival
        if ($estimatedArrival->greaterThan($expectedArrival)) {
            $delayDurationHours = round($expectedArrival->floatDiffInHours($estimatedArrival), 2);
            $delayStatus = 'DELAYED';

            $lowMax = config('cargotrace.delay_severity_levels.low_max_hours', 6);
            $medMax = config('cargotrace.delay_severity_levels.medium_max_hours', 24);

            if ($delayDurationHours <= $lowMax) {
                $delaySeverity = 'LOW';
            } elseif ($delayDurationHours <= $medMax) {
                $delaySeverity = 'MEDIUM';
            } else {
                $delaySeverity = 'HIGH';
            }

            $delayReason = "Estimated arrival is delayed by {$delayDurationHours} hours past scheduled arrival.";
        }

        return [
            'estimated_arrival' => $estimatedArrival,
            'delay_status' => $delayStatus,
            'delay_duration_hours' => $delayDurationHours,
            'delay_severity' => $delaySeverity,
            'delay_reason' => $delayReason,
        ];
    }

    /**
     * Check if delay exceeds the active group scenario threshold.
     */
    public function exceedsConfiguredThreshold(float $delayHours): bool
    {
        $envDefault = (float) config('cargotrace.delay_threshold_hours.active', 12);
        $threshold = app(GroupScenarioService::class)->getActiveDelayThresholdHours();

        // Respect runtime config override (e.g. in tests) when DB setting isn't explicitly overriding it
        if ($threshold <= 0) {
            $threshold = $envDefault;
        }

        return $delayHours >= $threshold;
    }

    /**
     * Apply updated ETA evaluation to shipment.
     */
    public function applyEtaEvaluation(Shipment $shipment, ?Carbon $newEstimatedArrival = null): Shipment
    {
        $evaluation = $this->evaluateDelay($shipment, $newEstimatedArrival);

        $shipment->update([
            'estimated_arrival' => $evaluation['estimated_arrival'],
            'delay_status' => $evaluation['delay_status'],
            'delay_duration_hours' => $evaluation['delay_duration_hours'],
            'delay_severity' => $evaluation['delay_severity'],
            'delay_reason' => $evaluation['delay_reason'] ?? $shipment->delay_reason,
        ]);

        return $shipment;
    }
}
