<?php

namespace App\Services;

use App\Models\Shipment;
use App\Models\ShipmentException;
use App\Models\SystemSetting;
use App\Models\User;
use Illuminate\Support\Facades\Schema;

class GroupScenarioService
{
    /**
     * Get the active group scenario ('A', 'B', or 'C').
     */
    public function getActiveScenarioCode(): string
    {
        try {
            if (Schema::hasTable('system_settings')) {
                $dbScenario = SystemSetting::getValue('active_group_scenario');
                if ($dbScenario && in_array(strtoupper($dbScenario), ['A', 'B', 'C'], true)) {
                    return strtoupper($dbScenario);
                }
            }
        } catch (\Throwable) {
            // Fall back to config when DB isn't ready
        }

        return strtoupper((string) config('cargotrace.default_group_scenario', 'A'));
    }

    /**
     * Get the active delay threshold in hours.
     */
    public function getActiveDelayThresholdHours(): float
    {
        try {
            if (Schema::hasTable('system_settings')) {
                $dbThreshold = SystemSetting::getValue('delay_threshold_hours');
                if ($dbThreshold !== null && is_numeric($dbThreshold)) {
                    return (float) $dbThreshold;
                }
            }
        } catch (\Throwable) {
            // Fall back to config
        }

        $code = strtolower($this->getActiveScenarioCode());
        return (float) config("cargotrace.delay_threshold_hours.scenario_{$code}", config('cargotrace.delay_threshold_hours.active', 12));
    }

    /**
     * Switch the active group scenario (A, B, or C) and optionally apply its standard threshold.
     */
    public function switchScenario(string $groupCode, ?float $customThreshold = null): array
    {
        $code = strtoupper($groupCode);
        if (! in_array($code, ['A', 'B', 'C'], true)) {
            $code = 'A';
        }

        $scenarios = config('cargotrace.group_scenarios', []);
        $threshold = $customThreshold ?? (float) ($scenarios[$code]['delay_threshold_hours'] ?? 12);

        SystemSetting::setValue('active_group_scenario', $code, 'Active UAS Group Scenario (A, B, or C)');
        SystemSetting::setValue('delay_threshold_hours', (string) $threshold, 'Active delay threshold in hours');

        config([
            'cargotrace.default_group_scenario' => $code,
            'cargotrace.delay_threshold_hours.active' => $threshold,
        ]);

        return $this->getActiveScenarioInfo();
    }

    public function getActiveScenarioInfo(): array
    {
        $code = $this->getActiveScenarioCode();
        $scenarios = config('cargotrace.group_scenarios', []);
        $info = $scenarios[$code] ?? [
            'code' => 'A',
            'name' => 'Group A — Southeast Asia → Europe',
            'route' => 'Southeast Asia → Europe',
            'delay_threshold_hours' => 12,
            'primary_exception' => 'CUSTOMS_HOLD',
            'primary_kpi' => 'On-Time Delivery Rate (%)',
        ];

        $info['delay_threshold_hours'] = $this->getActiveDelayThresholdHours();
        return $info;
    }

    /**
     * Compute live database analytics for ALL three group scenarios (A, B, and C).
     */
    public function getAllGroupAnalytics(User $user): array
    {
        $scenarios = config('cargotrace.group_scenarios', []);
        $results = [];

        foreach (['A', 'B', 'C'] as $code) {
            $meta = $scenarios[$code] ?? [];
            $threshold = (float) ($meta['delay_threshold_hours'] ?? 12);

            $groupQuery = Shipment::query()->forUser($user)->where('scenario_group', $code);
            $total = (clone $groupQuery)->count();
            $delivered = (clone $groupQuery)->where('current_status', 'DELIVERED')->count();
            $inTransit = (clone $groupQuery)->where('current_status', 'IN_TRANSIT')->count();
            $delayed = (clone $groupQuery)->where('delay_status', 'DELAYED')->count();
            $exceedingThreshold = (clone $groupQuery)->where('delay_duration_hours', '>=', $threshold)->count();

            $onTimeRate = $total > 0 ? round((($total - $delayed) / $total) * 100, 1) : 100.0;
            $avgDelayHours = round((clone $groupQuery)->where('delay_status', 'DELAYED')->avg('delay_duration_hours') ?? 0, 1);

            $resolvedExceptions = ShipmentException::query()
                ->where('status', 'RESOLVED')
                ->whereNotNull('resolved_at')
                ->whereHas('shipment', fn ($q) => $q->forUser($user)->where('scenario_group', $code))
                ->get();

            $avgResolutionHours = 0.0;
            if ($resolvedExceptions->isNotEmpty()) {
                $totalHours = $resolvedExceptions->sum(fn ($e) => $e->detected_at->floatDiffInHours($e->resolved_at));
                $avgResolutionHours = round($totalHours / $resolvedExceptions->count(), 1);
            }

            $openExceptions = ShipmentException::query()
                ->whereIn('status', ['OPEN', 'INVESTIGATING'])
                ->whereHas('shipment', fn ($q) => $q->forUser($user)->where('scenario_group', $code))
                ->count();

            $results[$code] = [
                'code' => $code,
                'name' => $meta['name'] ?? "Group {$code}",
                'route' => $meta['route'] ?? '',
                'delay_threshold_hours' => $threshold,
                'primary_exception' => $meta['primary_exception'] ?? '',
                'primary_kpi' => $meta['primary_kpi'] ?? '',
                'total_shipments' => $total,
                'delivered' => $delivered,
                'in_transit' => $inTransit,
                'delayed' => $delayed,
                'exceeding_threshold' => $exceedingThreshold,
                'on_time_rate' => $onTimeRate,
                'avg_delay_hours' => $avgDelayHours,
                'avg_resolution_hours' => $avgResolutionHours,
                'open_exceptions' => $openExceptions,
            ];
        }

        return $results;
    }
}
