<?php

namespace App\Services;

use App\Models\GpsTelemetryLog;
use App\Models\Shipment;

class GpsTelemetryService
{
    /**
     * Record an incoming GPS IoT device ping for a shipment.
     */
    public function recordPing(Shipment $shipment, array $data): GpsTelemetryLog
    {
        return GpsTelemetryLog::create([
            'shipment_id' => $shipment->id,
            'device_id' => $data['device_id'] ?? ('IOT-GPS-' . str_pad((string) $shipment->id, 5, '0', STR_PAD_LEFT)),
            'latitude' => (float) $data['latitude'],
            'longitude' => (float) $data['longitude'],
            'speed_knots' => (float) ($data['speed_knots'] ?? 16.5),
            'heading_deg' => (int) ($data['heading_deg'] ?? 90),
            'temperature_c' => isset($data['temperature_c']) ? (float) $data['temperature_c'] : null,
            'humidity_pct' => isset($data['humidity_pct']) ? (float) $data['humidity_pct'] : null,
            'battery_pct' => (int) ($data['battery_pct'] ?? 92),
            'signal_strength' => $data['signal_strength'] ?? 'STRONG',
            'recorded_at' => $data['recorded_at'] ?? now(),
        ]);
    }

    /**
     * Generate a realistic simulated IoT GPS telemetry ping along the shipment route.
     */
    public function simulateNextPing(Shipment $shipment, ?float $progressRatio = null): GpsTelemetryLog
    {
        $originLat = (float) ($shipment->origin?->latitude ?? -6.1018);
        $originLng = (float) ($shipment->origin?->longitude ?? 106.8833);
        $destLat = (float) ($shipment->destination?->latitude ?? 1.2644);
        $destLng = (float) ($shipment->destination?->longitude ?? 103.8400);

        $existingCount = $shipment->gpsTelemetryLogs()->count();
        $ratio = $progressRatio ?? min(0.95, 0.15 + ($existingCount * 0.12));

        $lat = round($originLat + (($destLat - $originLat) * $ratio), 6);
        $lng = round($originLng + (($destLng - $originLng) * $ratio), 6);

        $serviceType = $shipment->carrier?->service_type ?? 'OCEAN';
        $speed = match ($serviceType) {
            'AIR' => round(430 + (($existingCount * 13) % 45), 1),
            'GROUND' => round(35 + (($existingCount * 7) % 12), 1),
            default => round(16 + (($existingCount * 3) % 6), 1),
        };

        $heading = (int) round((rad2deg(atan2($destLng - $originLng, $destLat - $originLat)) + 360) % 360);
        $temp = in_array($shipment->cargo_type, ['PERISHABLE', 'PHARMA'], true) ? 4.2 : 23.5;

        return $this->recordPing($shipment, [
            'device_id' => 'IOT-GPS-' . str_pad((string) $shipment->id, 5, '0', STR_PAD_LEFT),
            'latitude' => $lat,
            'longitude' => $lng,
            'speed_knots' => $speed,
            'heading_deg' => $heading,
            'temperature_c' => $temp,
            'humidity_pct' => 58.0,
            'battery_pct' => max(25, 98 - ($existingCount * 3)),
            'signal_strength' => $ratio > 0.3 && $ratio < 0.7 ? 'SATELLITE_OK' : 'STRONG',
            'recorded_at' => now(),
        ]);
    }
}
