<?php

namespace Tests\Feature;

use App\Models\Carrier;
use App\Models\Location;
use App\Models\Shipment;
use App\Models\User;
use App\Services\ExceptionService;
use App\Services\ExternalApiService;
use App\Services\TrackingService;
use Database\Seeders\CargoTraceSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Validation\ValidationException;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class UasChecklistCoverageTest extends TestCase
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
            'name' => 'Operator Checklist',
            'email' => 'op_check@test.com',
            'role' => 'operator',
            'password' => bcrypt('password'),
        ]);

        $this->customer = User::create([
            'name' => 'Customer Checklist',
            'email' => 'cust_check@test.com',
            'role' => 'customer',
            'password' => bcrypt('password'),
        ]);

        $this->carrier = Carrier::create(['code' => 'MSK', 'name' => 'Maersk', 'service_type' => 'OCEAN', 'is_active' => true]);
        $this->origin = Location::create(['code' => 'JKT', 'name' => 'Tanjung Priok', 'type' => 'PORT', 'city' => 'Jakarta', 'country' => 'Indonesia', 'country_code' => 'ID', 'latitude' => -6.1018, 'longitude' => 106.8833]);
        $this->destination = Location::create(['code' => 'RTM', 'name' => 'Port of Rotterdam', 'type' => 'PORT', 'city' => 'Rotterdam', 'country' => 'Netherlands', 'country_code' => 'NL', 'latitude' => 51.9054, 'longitude' => 4.4666]);
    }

    public function test_chronological_tracking_rejects_retro_dated_event(): void
    {
        $shipment = Shipment::create([
            'shipment_number' => 'CT-CHRONO-01',
            'customer_id' => $this->customer->id,
            'carrier_id' => $this->carrier->id,
            'origin_location_id' => $this->origin->id,
            'destination_location_id' => $this->destination->id,
            'total_weight_kg' => 1000,
            'expected_departure' => now()->subDays(2),
            'expected_arrival' => now()->addDays(5),
            'current_status' => 'BOOKED',
        ]);

        $trackingService = app(TrackingService::class);
        $trackingService->addTrackingEvent($shipment, [
            'status' => 'PICKED_UP',
            'location_name' => 'Tanjung Priok Gate',
            'event_time' => now()->subHour(),
            'description' => 'Picked up',
        ], $this->operator);

        $this->expectException(ValidationException::class);

        $trackingService->addTrackingEvent($shipment->fresh(), [
            'status' => 'IN_TRANSIT',
            'location_name' => 'Retro Location',
            'event_time' => now()->subHours(5),
            'description' => 'Invalid backward timestamp',
        ], $this->operator);
    }

    public function test_exception_has_type_severity_status_and_resolves(): void
    {
        $shipment = Shipment::create([
            'shipment_number' => 'CT-EXC-01',
            'customer_id' => $this->customer->id,
            'carrier_id' => $this->carrier->id,
            'origin_location_id' => $this->origin->id,
            'destination_location_id' => $this->destination->id,
            'total_weight_kg' => 2500,
            'expected_departure' => now()->subDay(),
            'expected_arrival' => now()->addDays(4),
            'current_status' => 'IN_TRANSIT',
        ]);

        $exceptionService = app(ExceptionService::class);
        $exception = $exceptionService->logException($shipment, [
            'exception_type' => 'CUSTOMS_HOLD',
            'severity' => 'HIGH',
            'description' => 'Customs inspection required',
            'additional_delay_hours' => 12,
        ], $this->operator);

        $this->assertEquals('CUSTOMS_HOLD', $exception->exception_type);
        $this->assertEquals('HIGH', $exception->severity);
        $this->assertEquals('OPEN', $exception->status);

        $resolved = $exceptionService->resolveException($exception, [
            'status' => 'RESOLVED',
            'resolution_notes' => 'Cleared after manifest verification',
        ], $this->operator);

        $this->assertEquals('RESOLVED', $resolved->status);
        $this->assertNotNull($resolved->resolved_at);
    }

    public function test_search_filter_and_pagination_work_on_shipments_web_and_api(): void
    {
        for ($i = 1; $i <= 12; $i++) {
            Shipment::create([
                'shipment_number' => sprintf('CT-PAG-%03d', $i),
                'customer_id' => $this->customer->id,
                'carrier_id' => $this->carrier->id,
                'origin_location_id' => $this->origin->id,
                'destination_location_id' => $this->destination->id,
                'total_weight_kg' => 1000 + $i,
                'expected_departure' => now()->subDays(1),
                'expected_arrival' => now()->addDays(5),
                'current_status' => $i === 1 ? 'IN_TRANSIT' : 'BOOKED',
            ]);
        }

        $webSearch = $this->actingAs($this->operator)->get('/shipments?search=CT-PAG-001&status=IN_TRANSIT');
        $webSearch->assertStatus(200)
            ->assertSee('CT-PAG-001')
            ->assertDontSee('CT-PAG-002');

        Sanctum::actingAs($this->operator);
        $apiPage = $this->getJson('/api/shipments?status=BOOKED');
        $apiPage->assertStatus(200)
            ->assertJsonPath('total', 11);
    }

    public function test_dashboard_uses_actual_database_records(): void
    {
        Shipment::create([
            'shipment_number' => 'CT-DASH-999',
            'customer_id' => $this->customer->id,
            'carrier_id' => $this->carrier->id,
            'origin_location_id' => $this->origin->id,
            'destination_location_id' => $this->destination->id,
            'total_weight_kg' => 3000,
            'expected_departure' => now()->subDay(),
            'expected_arrival' => now()->addDays(4),
            'current_status' => 'IN_TRANSIT',
        ]);

        $response = $this->actingAs($this->operator)->get('/dashboard');
        $response->assertStatus(200)
            ->assertSee('CT-DASH-999');
    }

    public function test_external_weather_and_geocoding_api_endpoints_return_structured_json(): void
    {
        Sanctum::actingAs($this->operator);

        $weatherRes = $this->getJson('/api/weather?latitude=-6.1018&longitude=106.8833');
        $weatherRes->assertStatus(200)
            ->assertJsonStructure(['temperature', 'humidity', 'wind_speed', 'condition', 'provider']);

        $geoRes = $this->getJson('/api/geocode?q=Jakarta');
        $geoRes->assertStatus(200)
            ->assertJsonPath('success', true)
            ->assertJsonStructure(['provider', 'results']);
    }

    public function test_cargotrace_seeder_populates_demo_accounts_and_shipments(): void
    {
        $this->seed(CargoTraceSeeder::class);

        $this->assertDatabaseHas('users', ['email' => 'admin@cargotrace.com', 'role' => 'admin']);
        $this->assertDatabaseHas('users', ['email' => 'operator@cargotrace.com', 'role' => 'operator']);
        $this->assertDatabaseHas('users', ['email' => 'customer@acme.com', 'role' => 'customer']);
        $this->assertDatabaseHas('shipments', ['shipment_number' => 'CT-2026-00101']);
    }

    public function test_authenticated_user_can_switch_demo_roles_via_navbar_switcher(): void
    {
        $this->seed(CargoTraceSeeder::class);
        $admin = User::where('email', 'admin@cargotrace.com')->firstOrFail();

        $this->actingAs($admin)
            ->get('/login/demo/operator')
            ->assertRedirect('/dashboard');
        $this->assertAuthenticatedAs(User::where('email', 'operator@cargotrace.com')->firstOrFail());

        $this->get('/login/demo/customer')
            ->assertRedirect('/dashboard');
        $this->assertAuthenticatedAs(User::where('email', 'customer@acme.com')->firstOrFail());

        $this->get('/login/demo/admin')
            ->assertRedirect('/dashboard');
        $this->assertAuthenticatedAs($admin);
    }

    public function test_shipment_detail_displays_current_location_and_exception_severity(): void
    {
        $shipment = Shipment::create([
            'shipment_number' => 'CT-UI-001',
            'customer_id' => $this->customer->id,
            'carrier_id' => $this->carrier->id,
            'origin_location_id' => $this->origin->id,
            'destination_location_id' => $this->destination->id,
            'total_weight_kg' => 1500,
            'expected_departure' => now()->subDays(2),
            'expected_arrival' => now()->addDays(5),
            'current_status' => 'PICKED_UP',
        ]);

        app(TrackingService::class)->addTrackingEvent($shipment, [
            'status' => 'IN_TRANSIT',
            'location_name' => 'Port of Singapore Hub',
            'latitude' => 1.2644,
            'longitude' => 103.8400,
            'event_time' => now()->subHour(),
            'description' => 'Transit milestone',
        ], $this->operator);

        app(ExceptionService::class)->logException($shipment->fresh(), [
            'exception_type' => 'CUSTOMS_HOLD',
            'severity' => 'HIGH',
            'description' => 'Container inspection pending',
            'additional_delay_hours' => 10,
        ], $this->operator);

        $response = $this->actingAs($this->operator)->get(route('shipments.show', $shipment));
        $response->assertStatus(200)
            ->assertSee('Lokasi Terkini:')
            ->assertSee('Port of Singapore Hub')
            ->assertSee('CUSTOMS_HOLD')
            ->assertSee('HIGH')
            ->assertSee('TERBUKA');
    }
}
