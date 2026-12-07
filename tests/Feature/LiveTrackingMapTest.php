<?php

namespace Tests\Feature;

use App\Models\Carrier;
use App\Models\Location;
use App\Models\Shipment;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class LiveTrackingMapTest extends TestCase
{
    use RefreshDatabase;

    protected User $operator;
    protected User $customer;
    protected Shipment $oceanShipment;
    protected Shipment $airShipment;

    protected function setUp(): void
    {
        parent::setUp();

        $this->operator = User::create([
            'name' => 'Operator Live',
            'email' => 'op_live@test.com',
            'role' => 'operator',
            'password' => bcrypt('password'),
        ]);

        $this->customer = User::create([
            'name' => 'Customer Live',
            'email' => 'cust_live@test.com',
            'role' => 'customer',
            'password' => bcrypt('password'),
        ]);

        $oceanCarrier = Carrier::create(['code' => 'MSK', 'name' => 'Maersk Line', 'service_type' => 'OCEAN', 'is_active' => true]);
        $airCarrier = Carrier::create(['code' => 'FDX', 'name' => 'FedEx Cargo', 'service_type' => 'AIR', 'is_active' => true]);

        $origin = Location::create(['code' => 'JP-TYO', 'name' => 'Port of Tokyo', 'type' => 'PORT', 'city' => 'Tokyo', 'country' => 'Japan', 'country_code' => 'JP', 'latitude' => 35.6192, 'longitude' => 139.7797]);
        $dest = Location::create(['code' => 'US-LAX', 'name' => 'Port of Los Angeles', 'type' => 'PORT', 'city' => 'Los Angeles', 'country' => 'USA', 'country_code' => 'US', 'latitude' => 33.7432, 'longitude' => -118.2673]);

        $this->oceanShipment = Shipment::create([
            'shipment_number' => 'CT-LIVE-001',
            'customer_id' => $this->customer->id,
            'carrier_id' => $oceanCarrier->id,
            'origin_location_id' => $origin->id,
            'destination_location_id' => $dest->id,
            'total_weight_kg' => 5000,
            'expected_departure' => now()->subDays(2),
            'expected_arrival' => now()->addDays(5),
            'current_status' => 'IN_TRANSIT',
        ]);

        $this->airShipment = Shipment::create([
            'shipment_number' => 'CT-LIVE-002',
            'customer_id' => $this->customer->id,
            'carrier_id' => $airCarrier->id,
            'origin_location_id' => $origin->id,
            'destination_location_id' => $dest->id,
            'total_weight_kg' => 1200,
            'expected_departure' => now()->subDays(3),
            'expected_arrival' => now()->subDay(),
            'current_status' => 'DELIVERED',
        ]);
    }

    public function test_shipment_detail_page_renders_live_moving_map_and_telemetry(): void
    {
        $response = $this->actingAs($this->customer)->get("/shipments/{$this->oceanShipment->id}");

        $response->assertStatus(200)
            ->assertSee('LIVE BERGERAK', false)
            ->assertSee('stepShipmentLive', false)
            ->assertSee('liveProgressPct', false)
            ->assertSee('Fokus Armada', false);
    }

    public function test_fleet_map_page_auto_starts_live_route_movement_without_group_presets(): void
    {
        $response = $this->actingAs($this->operator)->get('/peta-transportasi');

        $response->assertStatus(200)
            ->assertSee('setSimulationState(true)', false)
            ->assertSee('stepFleetSimulation', false)
            ->assertDontSee('Grup A')
            ->assertDontSee('Grup B')
            ->assertDontSee('Grup C');
    }

    public function test_api_fleet_live_positions_supports_shipment_filter_and_enriched_fields(): void
    {
        Sanctum::actingAs($this->customer);

        $response = $this->getJson("/api/fleet/live-positions?shipment_id={$this->airShipment->id}");

        $response->assertStatus(200)
            ->assertJsonPath('total_active', 1)
            ->assertJsonPath('fleet.0.id', $this->airShipment->id)
            ->assertJsonPath('fleet.0.vehicle_type', 'PESAWAT')
            ->assertJsonPath('fleet.0.origin_city', 'Tokyo')
            ->assertJsonPath('fleet.0.dest_city', 'Los Angeles');
    }
}
