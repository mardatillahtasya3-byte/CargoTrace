<?php

namespace App\Services;

use App\Models\Shipment;
use Carbon\Carbon;

class AiEtaPredictionService
{
    public function __construct(
        protected GroupScenarioService $groupScenarioService
    ) {}

    /**
     * Compute a deterministic ML-inspired Delay Risk Score and Predicted ETA.
     */
    public function predict(Shipment $shipment, ?array $weather = null): array
    {
        $factors = [];
        $riskScore = 10; // Base operational variance

        // 1. Existing schedule deviation
        if ($shipment->delay_duration_hours > 0) {
            $devPoints = min(35, (int) round($shipment->delay_duration_hours * 1.4));
            $riskScore += $devPoints;
            $factors[] = "Current schedule lag (+{$shipment->delay_duration_hours}h): +{$devPoints} pts";
        }

        // 2. Open exceptions penalty
        $openExceptions = $shipment->openExceptions()->count();
        if ($openExceptions > 0) {
            $exPoints = min(30, $openExceptions * 18);
            $riskScore += $exPoints;
            $factors[] = "Active open/investigating exceptions ({$openExceptions}): +{$exPoints} pts";
        }

        // 3. Weather adversity factor (from Open-Meteo or fallback)
        if ($weather && ! empty($weather['is_adverse'])) {
            $riskScore += 18;
            $factors[] = "Adverse weather detected ({$weather['condition']}): +18 pts";
        } elseif ($weather) {
            $factors[] = "Weather favorable ({$weather['condition']}): +0 pts";
        }

        // 4. Cargo sensitivity factor
        if (in_array($shipment->cargo_type, ['PERISHABLE', 'PHARMA', 'HAZMAT'], true)) {
            $riskScore += 8;
            $factors[] = "Sensitive cargo inspection priority ({$shipment->cargo_type}): +8 pts";
        }

        // 5. Carrier service type reliability weighting
        $serviceType = $shipment->carrier?->service_type ?? 'OCEAN';
        if ($serviceType === 'OCEAN') {
            $riskScore += 7;
            $factors[] = 'Ocean transit port congestion exposure: +7 pts';
        } elseif ($serviceType === 'MULTIMODAL') {
            $riskScore += 10;
            $factors[] = 'Multimodal handoff complexity: +10 pts';
        }

        if ($shipment->isDelivered()) {
            $riskScore = 0;
            $factors = ['Shipment already DELIVERED — zero residual transit risk.'];
        }

        $riskScore = max(0, min(100, $riskScore));

        $riskLevel = match (true) {
            $riskScore >= 70 => 'CRITICAL',
            $riskScore >= 45 => 'HIGH',
            $riskScore >= 25 => 'MEDIUM',
            default => 'LOW',
        };

        $predictedAdditionalHours = $shipment->isDelivered()
            ? 0.0
            : round(($riskScore / 100) * 16 + ($openExceptions * 4), 1);

        $baseEta = $shipment->estimated_arrival
            ? Carbon::parse($shipment->estimated_arrival)
            : Carbon::parse($shipment->expected_arrival);

        $aiPredictedArrival = $baseEta->copy()->addMinutes((int) round($predictedAdditionalHours * 60));

        $activeThreshold = $this->groupScenarioService->getActiveDelayThresholdHours();
        $totalPredictedLag = round(
            max(0, Carbon::parse($shipment->expected_arrival)->floatDiffInHours($aiPredictedArrival, false)),
            1
        );

        $recommendation = match ($riskLevel) {
            'CRITICAL' => 'Escalate immediately to Control Tower lead, notify consignee, and prepare contingency routing.',
            'HIGH' => 'Monitor customs/weather clearance closely and pre-alert receiving warehouse.',
            'MEDIUM' => 'Standard proactive monitoring; verify next milestone check-in.',
            default => 'On-track within acceptable variance.',
        };

        return [
            'model' => 'CargoTrace-RiskNet v1.0 (Weighted Logistic Heuristic)',
            'risk_score' => $riskScore,
            'risk_level' => $riskLevel,
            'confidence_pct' => $weather && ($weather['success'] ?? false) ? 91.5 : 84.0,
            'predicted_additional_hours' => $predictedAdditionalHours,
            'total_predicted_delay_hours' => $totalPredictedLag,
            'exceeds_group_threshold' => $totalPredictedLag >= $activeThreshold,
            'active_threshold_hours' => $activeThreshold,
            'ai_predicted_arrival' => $aiPredictedArrival->toIso8601String(),
            'ai_predicted_arrival_human' => $aiPredictedArrival->format('d M Y, H:i'),
            'factors' => $factors,
            'recommendation' => $recommendation,
        ];
    }
}
