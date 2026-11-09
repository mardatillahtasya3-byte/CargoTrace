<?php

namespace Tests\Feature;

use App\Models\Carrier;
use App\Models\Location;
use App\Models\Shipment;
use App\Models\User;
use App\Services\EtaService;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class EtaDelayRuleTest extends TestCase
{
    use RefreshDatabase;

    protected Shipment $shipment;

    protected function setUp(): void
    {
        parent::setUp();

        $user = User::create([
            'name' => 'Test User',
            'email' => 'u@test.com',
            'role' => 'customer',
            'password' => bcrypt('secret'),
        ]);

        $carrier = Carrier::create(['code' => 'DHL', 'name' => 'DHL', 'service_type' => 'AIR']);
        $origin = Location::create(['code' => 'CGK', 'name' => 'CGK', 'type' => 'AIRPORT', 'city' => 'Jakarta', 'country' => 'ID', 'country_code' => 'ID', 'latitude' => -6.1, 'longitude' => 106.6]);
        $dest = Location::create(['code' => 'SIN', 'name' => 'SIN', 'type' => 'AIRPORT', 'city' => 'Singapore', 'country' => 'SG', 'country_code' => 'SG', 'latitude' => 1.3, 'longitude' => 103.9]);

        $this->shipment = Shipment::create([
            'shipment_number' => 'CT-TEST-001',
            'customer_id' => $user->id,
            'carrier_id' => $carrier->id,
            'origin_location_id' => $origin->id,
            'destination_location_id' => $dest->id,
            'total_weight_kg' => 1000,
            'expected_departure' => Carbon::parse('2026-11-10 08:00:00'),
            'expected_arrival' => Carbon::parse('2026-11-12 12:00:00'),
            'estimated_arrival' => Carbon::parse('2026-11-12 12:00:00'),
            'current_status' => 'IN_TRANSIT',
        ]);
    }

    public function test_on_time_shipment_evaluates_correctly(): void
    {
        $etaService = app(EtaService::class);
        $eval = $etaService->evaluateDelay($this->shipment, Carbon::parse('2026-11-12 12:00:00'));

        $this->assertEquals('ON_TIME', $eval['delay_status']);
        $this->assertEquals(0.0, $eval['delay_duration_hours']);
        $this->assertEquals('NONE', $eval['delay_severity']);
    }

    public function test_minor_delay_evaluates_as_low_severity(): void
    {
        $etaService = app(EtaService::class);

        // 4 hours past expected arrival (12:00 -> 16:00)
        $newEta = Carbon::parse('2026-11-12 16:00:00');
        $eval = $etaService->evaluateDelay($this->shipment, $newEta);

        $this->assertEquals('DELAYED', $eval['delay_status']);
        $this->assertEquals(4.0, $eval['delay_duration_hours']);
        $this->assertEquals('LOW', $eval['delay_severity']);
    }

    public function test_moderate_delay_evaluates_as_medium_severity(): void
    {
        $etaService = app(EtaService::class);

        // 14 hours delay (12:00 -> 02:00 next day)
        $newEta = Carbon::parse('2026-11-13 02:00:00');
        $eval = $etaService->evaluateDelay($this->shipment, $newEta);

        $this->assertEquals('DELAYED', $eval['delay_status']);
        $this->assertEquals(14.0, $eval['delay_duration_hours']);
        $this->assertEquals('MEDIUM', $eval['delay_severity']);
    }

    public function test_critical_delay_evaluates_as_high_severity(): void
    {
        $etaService = app(EtaService::class);

        // 30 hours delay
        $newEta = Carbon::parse('2026-11-13 18:00:00');
        $eval = $etaService->evaluateDelay($this->shipment, $newEta);

        $this->assertEquals('DELAYED', $eval['delay_status']);
        $this->assertEquals(30.0, $eval['delay_duration_hours']);
        $this->assertEquals('HIGH', $eval['delay_severity']);
    }

    public function test_configurable_threshold_exceeded_check(): void
    {
        $etaService = app(EtaService::class);

        config(['cargotrace.delay_threshold_hours.active' => 12]);

        $this->assertFalse($etaService->exceedsConfiguredThreshold(8.0));
        $this->assertTrue($etaService->exceedsConfiguredThreshold(14.0));
    }
}
