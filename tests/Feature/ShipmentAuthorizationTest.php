<?php

namespace Tests\Feature;

use App\Models\Carrier;
use App\Models\Location;
use App\Models\Shipment;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ShipmentAuthorizationTest extends TestCase
{
    use RefreshDatabase;

    protected User $customerA;
    protected User $customerB;
    protected User $operator;
    protected User $admin;
    protected Shipment $shipmentA;

    protected function setUp(): void
    {
        parent::setUp();

        $this->customerA = User::create([
            'name' => 'Acme Trading',
            'email' => 'acme@test.com',
            'role' => 'customer',
            'password' => bcrypt('password'),
        ]);

        $this->customerB = User::create([
            'name' => 'Pacific Tech',
            'email' => 'pacific@test.com',
            'role' => 'customer',
            'password' => bcrypt('password'),
        ]);

        $this->operator = User::create([
            'name' => 'Operator',
            'email' => 'op@test.com',
            'role' => 'operator',
            'password' => bcrypt('password'),
        ]);

        $this->admin = User::create([
            'name' => 'Admin',
            'email' => 'adm@test.com',
            'role' => 'admin',
            'password' => bcrypt('password'),
        ]);

        $carrier = Carrier::create(['code' => 'MSK', 'name' => 'Maersk', 'service_type' => 'OCEAN']);
        $origin = Location::create(['code' => 'LOC1', 'name' => 'Loc 1', 'type' => 'PORT', 'city' => 'Jakarta', 'country' => 'ID', 'country_code' => 'ID', 'latitude' => -6.1, 'longitude' => 106.8]);
        $dest = Location::create(['code' => 'LOC2', 'name' => 'Loc 2', 'type' => 'PORT', 'city' => 'Rotterdam', 'country' => 'NL', 'country_code' => 'NL', 'latitude' => 51.9, 'longitude' => 4.4]);

        $this->shipmentA = Shipment::create([
            'shipment_number' => 'CT-A-100',
            'customer_id' => $this->customerA->id,
            'carrier_id' => $carrier->id,
            'origin_location_id' => $origin->id,
            'destination_location_id' => $dest->id,
            'total_weight_kg' => 2000,
            'expected_departure' => now(),
            'expected_arrival' => now()->addDays(10),
            'current_status' => 'IN_TRANSIT',
        ]);
    }

    public function test_customer_can_view_own_shipment(): void
    {
        $response = $this->actingAs($this->customerA)->get("/shipments/{$this->shipmentA->id}");
        $response->assertStatus(200);
        $response->assertSee('CT-A-100');
    }

    public function test_customer_cannot_view_another_customers_shipment(): void
    {
        // Customer B tries to view Customer A's shipment
        $response = $this->actingAs($this->customerB)->get("/shipments/{$this->shipmentA->id}");
        $response->assertStatus(403);
    }

    public function test_customer_cannot_access_shipment_creation(): void
    {
        $response = $this->actingAs($this->customerA)->get('/shipments/create');
        $response->assertStatus(403);
    }

    public function test_operator_and_admin_can_view_any_shipment(): void
    {
        $opResponse = $this->actingAs($this->operator)->get("/shipments/{$this->shipmentA->id}");
        $opResponse->assertStatus(200);

        $adminResponse = $this->actingAs($this->admin)->get("/shipments/{$this->shipmentA->id}");
        $adminResponse->assertStatus(200);
    }
}
