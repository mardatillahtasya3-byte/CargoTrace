<?php

namespace Tests\Feature;

use App\Models\Carrier;
use App\Models\Location;
use App\Models\Shipment;
use App\Models\User;
use App\Services\ShipmentService;
use App\Services\TrackingService;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class ShipmentLifecycleTest extends TestCase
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
            'name' => 'Operator Test',
            'email' => 'op@test.com',
            'role' => 'operator',
            'password' => bcrypt('password'),
        ]);

        $this->customer = User::create([
            'name' => 'Customer Test',
            'email' => 'cust@test.com',
            'role' => 'customer',
            'password' => bcrypt('password'),
        ]);

        $this->carrier = Carrier::create([
            'code' => 'MSK',
            'name' => 'Maersk Test',
            'service_type' => 'OCEAN',
            'is_active' => true,
        ]);

        $this->origin = Location::create([
            'code' => 'ID-JKT',
            'name' => 'Jakarta Port',
            'type' => 'PORT',
            'city' => 'Jakarta',
            'country' => 'Indonesia',
            'country_code' => 'ID',
            'latitude' => -6.10,
            'longitude' => 106.88,
        ]);

        $this->destination = Location::create([
            'code' => 'SG-SIN',
            'name' => 'Singapore Port',
            'type' => 'PORT',
            'city' => 'Singapore',
            'country' => 'Singapore',
            'country_code' => 'SG',
            'latitude' => 1.26,
            'longitude' => 103.84,
        ]);
    }

    public function test_shipment_is_created_with_created_status(): void
    {
        $shipmentService = app(ShipmentService::class);

        $shipment = $shipmentService->createShipment([
            'customer_id' => $this->customer->id,
            'carrier_id' => $this->carrier->id,
            'origin_location_id' => $this->origin->id,
            'destination_location_id' => $this->destination->id,
            'cargo_type' => 'GENERAL',
            'total_weight_kg' => 5000,
            'expected_departure' => now()->addDay(),
            'expected_arrival' => now()->addDays(5),
        ], $this->operator);

        $this->assertEquals('CREATED', $shipment->current_status);
        $this->assertCount(1, $shipment->trackingEvents);
        $this->assertEquals('CREATED', $shipment->trackingEvents->first()->event_type);
    }

    public function test_valid_lifecycle_status_transitions(): void
    {
        $shipmentService = app(ShipmentService::class);
        $trackingService = app(TrackingService::class);

        $shipment = $shipmentService->createShipment([
            'customer_id' => $this->customer->id,
            'carrier_id' => $this->carrier->id,
            'origin_location_id' => $this->origin->id,
            'destination_location_id' => $this->destination->id,
            'total_weight_kg' => 5000,
            'expected_departure' => now()->addDay(),
            'expected_arrival' => now()->addDays(5),
        ], $this->operator);

        // 1. Advance to BOOKED
        $trackingService->addTrackingEvent($shipment, [
            'status' => 'BOOKED',
            'event_time' => now()->addHours(1),
            'description' => 'Slot confirmed on vessel.',
        ], $this->operator);
        $this->assertEquals('BOOKED', $shipment->fresh()->current_status);

        // 2. Advance to PICKED_UP
        $trackingService->addTrackingEvent($shipment->fresh(), [
            'status' => 'PICKED_UP',
            'event_time' => now()->addHours(2),
            'description' => 'Cargo picked up from shipper.',
        ], $this->operator);
        $this->assertEquals('PICKED_UP', $shipment->fresh()->current_status);

        // 3. Advance to IN_TRANSIT
        $trackingService->addTrackingEvent($shipment->fresh(), [
            'status' => 'IN_TRANSIT',
            'event_time' => now()->addHours(3),
            'description' => 'Vessel departed berth.',
        ], $this->operator);
        $this->assertEquals('IN_TRANSIT', $shipment->fresh()->current_status);

        // 4. Advance to DELIVERED (Terminal)
        $trackingService->addTrackingEvent($shipment->fresh(), [
            'status' => 'DELIVERED',
            'event_time' => now()->addHours(4),
            'description' => 'Consignee received cargo.',
        ], $this->operator);
        $this->assertEquals('DELIVERED', $shipment->fresh()->current_status);
        $this->assertNotNull($shipment->fresh()->actual_arrival);
    }

    public function test_invalid_status_transition_is_rejected(): void
    {
        $shipmentService = app(ShipmentService::class);
        $trackingService = app(TrackingService::class);

        $shipment = $shipmentService->createShipment([
            'customer_id' => $this->customer->id,
            'carrier_id' => $this->carrier->id,
            'origin_location_id' => $this->origin->id,
            'destination_location_id' => $this->destination->id,
            'total_weight_kg' => 5000,
            'expected_departure' => now()->addDay(),
            'expected_arrival' => now()->addDays(5),
        ], $this->operator);

        $this->expectException(ValidationException::class);

        // Attempting to jump directly from CREATED to DELIVERED without passing intermediate states
        $trackingService->addTrackingEvent($shipment, [
            'status' => 'DELIVERED',
            'event_time' => now()->addHours(1),
            'description' => 'Jump to delivered illegally.',
        ], $this->operator);
    }

    public function test_terminal_delivered_status_cannot_be_overridden(): void
    {
        $shipmentService = app(ShipmentService::class);
        $trackingService = app(TrackingService::class);

        $shipment = $shipmentService->createShipment([
            'customer_id' => $this->customer->id,
            'carrier_id' => $this->carrier->id,
            'origin_location_id' => $this->origin->id,
            'destination_location_id' => $this->destination->id,
            'total_weight_kg' => 5000,
            'expected_departure' => now()->addDay(),
            'expected_arrival' => now()->addDays(5),
        ], $this->operator);

        // Directly set to DELIVERED
        $shipment->update(['current_status' => 'DELIVERED']);

        $this->expectException(ValidationException::class);

        // Trying to append new status to terminal DELIVERED shipment
        $trackingService->addTrackingEvent($shipment, [
            'status' => 'IN_TRANSIT',
            'event_time' => now()->addHours(1),
            'description' => 'Attempting to revive delivered shipment.',
        ], $this->operator);
    }
}
