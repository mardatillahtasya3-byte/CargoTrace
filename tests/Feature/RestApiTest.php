<?php

namespace Tests\Feature;

use App\Models\Carrier;
use App\Models\Location;
use App\Models\Shipment;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class RestApiTest extends TestCase
{
    use RefreshDatabase;

    protected User $operator;
    protected User $customer;
    protected Carrier $carrier;
    protected Location $origin;
    protected Location $destination;

    protected function setUp(): void
    {
        parent::setUp();

        $this->operator = User::create([
            'name' => 'Operator Api',
            'email' => 'op_api@test.com',
            'role' => 'operator',
            'password' => bcrypt('password'),
        ]);

        $this->customer = User::create([
            'name' => 'Customer Api',
            'email' => 'cust_api@test.com',
            'role' => 'customer',
            'password' => bcrypt('password'),
        ]);

        $this->carrier = Carrier::create(['code' => 'FDX', 'name' => 'FedEx Express', 'service_type' => 'AIR', 'is_active' => true]);
        $this->origin = Location::create(['code' => 'SUB', 'name' => 'Surabaya', 'type' => 'PORT', 'city' => 'Surabaya', 'country' => 'ID', 'country_code' => 'ID', 'latitude' => -7.2, 'longitude' => 112.7]);
        $this->destination = Location::create(['code' => 'SYD', 'name' => 'Sydney Port', 'type' => 'PORT', 'city' => 'Sydney', 'country' => 'AU', 'country_code' => 'AU', 'latitude' => -33.9, 'longitude' => 151.2]);
    }

    public function test_api_shipments_listing_with_sanctum(): void
    {
        Sanctum::actingAs($this->operator);

        $response = $this->getJson('/api/shipments');

        $response->assertStatus(200)
            ->assertJsonStructure([
                'current_page',
                'data',
                'total',
                'per_page',
            ]);
    }

    public function test_api_shipment_creation(): void
    {
        Sanctum::actingAs($this->operator);

        $payload = [
            'shipment_number' => 'CT-API-2026-999',
            'customer_id' => $this->customer->id,
            'carrier_id' => $this->carrier->id,
            'origin_location_id' => $this->origin->id,
            'destination_location_id' => $this->destination->id,
            'cargo_type' => 'ELECTRONICS',
            'total_weight_kg' => 4500.50,
            'total_volume_cbm' => 14.2,
            'expected_departure' => now()->addDays(1)->toISOString(),
            'expected_arrival' => now()->addDays(5)->toISOString(),
            'items' => [
                [
                    'item_description' => 'Lithium Battery Packs',
                    'package_type' => 'PALLET',
                    'quantity' => 4,
                    'weight_kg' => 4500.50,
                    'hs_code' => '8507.60',
                    'is_hazardous' => true,
                ],
            ],
        ];

        $response = $this->postJson('/api/shipments', $payload);

        $response->assertStatus(201)
            ->assertJsonPath('data.shipment_number', 'CT-API-2026-999')
            ->assertJsonPath('data.current_status', 'CREATED');

        $this->assertDatabaseHas('shipments', ['shipment_number' => 'CT-API-2026-999']);
        $this->assertDatabaseHas('shipment_items', ['item_description' => 'Lithium Battery Packs']);
    }

    public function test_api_tracking_event_creation(): void
    {
        Sanctum::actingAs($this->operator);

        $shipment = Shipment::create([
            'shipment_number' => 'CT-TRACK-001',
            'customer_id' => $this->customer->id,
            'carrier_id' => $this->carrier->id,
            'origin_location_id' => $this->origin->id,
            'destination_location_id' => $this->destination->id,
            'total_weight_kg' => 1000,
            'expected_departure' => now(),
            'expected_arrival' => now()->addDays(3),
            'current_status' => 'CREATED',
        ]);

        $response = $this->postJson("/api/shipments/{$shipment->id}/tracking", [
            'status' => 'BOOKED',
            'location_name' => 'Terminal Station 1',
            'event_time' => now()->toISOString(),
            'description' => 'Freight confirmed with flight SQ201.',
        ]);

        $response->assertStatus(201)
            ->assertJsonPath('shipment_status', 'BOOKED');

        $this->assertEquals('BOOKED', $shipment->fresh()->current_status);
    }

    public function test_api_dashboard_stats_endpoint(): void
    {
        Sanctum::actingAs($this->operator);

        $response = $this->getJson('/api/dashboard/stats');

        $response->assertStatus(200)
            ->assertJsonStructure([
                'metrics' => [
                    'total_shipments',
                    'in_transit',
                    'delivered',
                    'delayed',
                    'open_exceptions',
                    'on_time_rate',
                    'average_delay_hours',
                ],
                'charts' => [
                    'by_status',
                    'by_carrier',
                    'exceptions_by_type',
                ],
            ]);
    }
}
