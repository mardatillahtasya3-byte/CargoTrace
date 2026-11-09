<?php

namespace Database\Seeders;

use App\Models\AuditLog;
use App\Models\Carrier;
use App\Models\Location;
use App\Models\Notification;
use App\Models\Shipment;
use App\Models\ShipmentException;
use App\Models\ShipmentItem;
use App\Models\TrackingEvent;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class CargoTraceSeeder extends Seeder
{
    public function run(): void
    {
        // 1. Users
        $admin = User::firstOrCreate(['email' => 'admin@cargotrace.com'], [
            'name' => 'System Administrator',
            'role' => 'admin',
            'phone' => '+62 811 0001 001',
            'company_name' => 'CargoTrace Global HQ',
            'password' => Hash::make('password123'),
        ]);

        $operator = User::firstOrCreate(['email' => 'operator@cargotrace.com'], [
            'name' => 'Budi Pratama (Logistics Operator)',
            'role' => 'operator',
            'phone' => '+62 812 0002 002',
            'company_name' => 'CargoTrace Control Tower',
            'password' => Hash::make('password123'),
        ]);

        $customer1 = User::firstOrCreate(['email' => 'customer@acme.com'], [
            'name' => 'Sarah Wijaya (Acme Trading)',
            'role' => 'customer',
            'phone' => '+62 813 0003 003',
            'company_name' => 'Acme Global Trading Ltd',
            'password' => Hash::make('password123'),
        ]);

        $customer2 = User::firstOrCreate(['email' => 'customer@pacific.com'], [
            'name' => 'David Lee (Pacific Tech)',
            'role' => 'customer',
            'phone' => '+65 9123 4567',
            'company_name' => 'Pacific Electronics Corp',
            'password' => Hash::make('password123'),
        ]);

        // 2. Carriers
        $maersk = Carrier::firstOrCreate(['code' => 'MSK'], [
            'name' => 'Maersk Line',
            'service_type' => 'OCEAN',
            'contact_email' => 'operations@maersk.com',
            'contact_phone' => '+45 33 63 33 63',
            'is_active' => true,
        ]);

        $msc = Carrier::firstOrCreate(['code' => 'MSC'], [
            'name' => 'Mediterranean Shipping Company (MSC)',
            'service_type' => 'OCEAN',
            'contact_email' => 'info@msc.com',
            'contact_phone' => '+41 22 703 8888',
            'is_active' => true,
        ]);

        $sia = Carrier::firstOrCreate(['code' => 'SIA'], [
            'name' => 'Singapore Airlines Cargo',
            'service_type' => 'AIR',
            'contact_email' => 'cargo@singaporeair.com.sg',
            'contact_phone' => '+65 6542 5588',
            'is_active' => true,
        ]);

        $fedex = Carrier::firstOrCreate(['code' => 'FDX'], [
            'name' => 'FedEx Express',
            'service_type' => 'AIR',
            'contact_email' => 'support@fedex.com',
            'contact_phone' => '+1 800 463 3339',
            'is_active' => true,
        ]);

        $dhl = Carrier::firstOrCreate(['code' => 'DHL'], [
            'name' => 'DHL Global Forwarding',
            'service_type' => 'MULTIMODAL',
            'contact_email' => 'forwarding@dhl.com',
            'contact_phone' => '+49 228 182 0',
            'is_active' => true,
        ]);

        // 3. Locations
        $locJakarta = Location::firstOrCreate(['code' => 'ID-JKT-PORT'], [
            'name' => 'Port of Tanjung Priok',
            'type' => 'PORT',
            'city' => 'Jakarta',
            'country' => 'Indonesia',
            'country_code' => 'ID',
            'latitude' => -6.1018,
            'longitude' => 106.8833,
            'timezone' => 'Asia/Jakarta',
        ]);

        $locSurabaya = Location::firstOrCreate(['code' => 'ID-SUB-PORT'], [
            'name' => 'Port of Tanjung Perak',
            'type' => 'PORT',
            'city' => 'Surabaya',
            'country' => 'Indonesia',
            'country_code' => 'ID',
            'latitude' => -7.1993,
            'longitude' => 112.7303,
            'timezone' => 'Asia/Jakarta',
        ]);

        $locSingapore = Location::firstOrCreate(['code' => 'SG-SIN-PORT'], [
            'name' => 'Port of Singapore (PSA)',
            'type' => 'HUB',
            'city' => 'Singapore',
            'country' => 'Singapore',
            'country_code' => 'SG',
            'latitude' => 1.2644,
            'longitude' => 103.8400,
            'timezone' => 'Asia/Singapore',
        ]);

        $locRotterdam = Location::firstOrCreate(['code' => 'NL-RTM-PORT'], [
            'name' => 'Port of Rotterdam',
            'type' => 'PORT',
            'city' => 'Rotterdam',
            'country' => 'Netherlands',
            'country_code' => 'NL',
            'latitude' => 51.9054,
            'longitude' => 4.4666,
            'timezone' => 'Europe/Amsterdam',
        ]);

        $locHamburg = Location::firstOrCreate(['code' => 'DE-HAM-PORT'], [
            'name' => 'Port of Hamburg',
            'type' => 'PORT',
            'city' => 'Hamburg',
            'country' => 'Germany',
            'country_code' => 'DE',
            'latitude' => 53.5323,
            'longitude' => 9.9847,
            'timezone' => 'Europe/Berlin',
        ]);

        $locLosAngeles = Location::firstOrCreate(['code' => 'US-LAX-PORT'], [
            'name' => 'Port of Los Angeles',
            'type' => 'PORT',
            'city' => 'Los Angeles',
            'country' => 'United States',
            'country_code' => 'US',
            'latitude' => 33.7432,
            'longitude' => -118.2673,
            'timezone' => 'America/Los_Angeles',
        ]);

        $locSydney = Location::firstOrCreate(['code' => 'AU-SYD-PORT'], [
            'name' => 'Port Botany (Sydney)',
            'type' => 'PORT',
            'city' => 'Sydney',
            'country' => 'Australia',
            'country_code' => 'AU',
            'latitude' => -33.9744,
            'longitude' => 151.2183,
            'timezone' => 'Australia/Sydney',
        ]);

        // 4. Shipments Demonstration Data

        // Shipment 1: Group A Scenario (SE Asia -> Europe, Customs Hold, Delay 14h > 12h threshold)
        $s1 = Shipment::firstOrCreate(['shipment_number' => 'CT-2026-00101'], [
            'customer_id' => $customer1->id,
            'carrier_id' => $maersk->id,
            'origin_location_id' => $locJakarta->id,
            'destination_location_id' => $locRotterdam->id,
            'cargo_type' => 'GENERAL',
            'total_weight_kg' => 24500.00,
            'total_volume_cbm' => 68.50,
            'expected_departure' => Carbon::now()->subDays(6),
            'expected_arrival' => Carbon::now()->addDays(14),
            'estimated_arrival' => Carbon::now()->addDays(14)->addHours(14), // Delayed by 14 hours!
            'actual_departure' => Carbon::now()->subDays(6)->addHours(2),
            'current_status' => 'IN_TRANSIT',
            'delay_status' => 'DELAYED',
            'delay_duration_hours' => 14.00,
            'delay_severity' => 'MEDIUM',
            'delay_reason' => 'Estimated arrival delayed by 14 hours due to transshipment customs inspection hold.',
            'special_instructions' => 'Maintain dry storage. Group A Scenario demonstration.',
        ]);

        // Items for Shipment 1
        ShipmentItem::firstOrCreate(['shipment_id' => $s1->id, 'item_description' => 'Industrial Textile Fabrics'], [
            'package_type' => 'CONTAINER_40FT',
            'quantity' => 2,
            'weight_kg' => 24500.00,
            'volume_cbm' => 68.50,
            'hs_code' => '5208.11',
            'is_hazardous' => false,
        ]);

        // Events for Shipment 1
        TrackingEvent::firstOrCreate(['shipment_id' => $s1->id, 'event_type' => 'CREATED'], [
            'status' => 'CREATED',
            'location_id' => $locJakarta->id,
            'location_name' => 'Tanjung Priok CFS, Jakarta',
            'latitude' => -6.1018,
            'longitude' => 106.8833,
            'event_time' => Carbon::now()->subDays(7),
            'description' => 'Shipment booking created by operator.',
            'created_by_user_id' => $operator->id,
        ]);

        TrackingEvent::firstOrCreate(['shipment_id' => $s1->id, 'event_type' => 'BOOKED'], [
            'status' => 'BOOKED',
            'location_id' => $locJakarta->id,
            'location_name' => 'Maersk Regional Booking Office, Jakarta',
            'latitude' => -6.1018,
            'longitude' => 106.8833,
            'event_time' => Carbon::now()->subDays(6)->subHours(10),
            'description' => 'Vessel slot confirmed on MV Maersk Mc-Kinney Moller.',
            'created_by_user_id' => $operator->id,
        ]);

        TrackingEvent::firstOrCreate(['shipment_id' => $s1->id, 'event_type' => 'PICKED_UP'], [
            'status' => 'PICKED_UP',
            'location_id' => $locJakarta->id,
            'location_name' => 'Tanjung Priok Terminal 1 Gate-In',
            'latitude' => -6.1018,
            'longitude' => 106.8833,
            'event_time' => Carbon::now()->subDays(6)->subHours(2),
            'description' => 'Container sealed and loaded onto feeder vessel.',
            'created_by_user_id' => $operator->id,
        ]);

        TrackingEvent::firstOrCreate(['shipment_id' => $s1->id, 'event_type' => 'IN_TRANSIT'], [
            'status' => 'IN_TRANSIT',
            'location_id' => $locSingapore->id,
            'location_name' => 'Port of Singapore (PSA Pasir Panjang)',
            'latitude' => 1.2644,
            'longitude' => 103.8400,
            'event_time' => Carbon::now()->subDays(4),
            'description' => 'Discharged at Singapore transshipment hub for mainliner connection.',
            'created_by_user_id' => $operator->id,
        ]);

        // Exception for Shipment 1
        ShipmentException::firstOrCreate(['shipment_id' => $s1->id, 'exception_type' => 'CUSTOMS_HOLD'], [
            'severity' => 'MEDIUM',
            'status' => 'INVESTIGATING',
            'description' => 'Singapore Customs random container physical inspection hold.',
            'detected_at' => Carbon::now()->subDays(2),
            'logged_by_user_id' => $operator->id,
        ]);

        // Shipment 2: Group B Scenario (Asia -> North America, Weather Delay, Delay 20h > 18h threshold)
        $s2 = Shipment::firstOrCreate(['shipment_number' => 'CT-2026-00102'], [
            'customer_id' => $customer2->id,
            'carrier_id' => $msc->id,
            'origin_location_id' => $locSingapore->id,
            'destination_location_id' => $locLosAngeles->id,
            'cargo_type' => 'ELECTRONICS',
            'total_weight_kg' => 18200.00,
            'total_volume_cbm' => 54.00,
            'expected_departure' => Carbon::now()->subDays(8),
            'expected_arrival' => Carbon::now()->addDays(8),
            'estimated_arrival' => Carbon::now()->addDays(8)->addHours(20),
            'actual_departure' => Carbon::now()->subDays(8)->addHours(1),
            'current_status' => 'IN_TRANSIT',
            'delay_status' => 'DELAYED',
            'delay_duration_hours' => 20.00,
            'delay_severity' => 'MEDIUM',
            'delay_reason' => 'Vessel rerouted around Pacific tropical depression storm front.',
            'special_instructions' => 'High-value electronics. Group B Scenario demonstration.',
        ]);

        ShipmentItem::firstOrCreate(['shipment_id' => $s2->id, 'item_description' => 'Precision Semiconductor Chips'], [
            'package_type' => 'PALLET',
            'quantity' => 16,
            'weight_kg' => 18200.00,
            'volume_cbm' => 54.00,
            'hs_code' => '8542.31',
            'is_hazardous' => false,
        ]);

        TrackingEvent::firstOrCreate(['shipment_id' => $s2->id, 'event_type' => 'IN_TRANSIT'], [
            'status' => 'IN_TRANSIT',
            'location_id' => null,
            'location_name' => 'Mid-Pacific Coordinates (21.5 N, 160.2 W)',
            'latitude' => 21.5000,
            'longitude' => -160.2000,
            'event_time' => Carbon::now()->subDays(1),
            'description' => 'Vessel steaming eastward at reduced speed (14 knots) due to heavy swell.',
            'created_by_user_id' => $operator->id,
        ]);

        ShipmentException::firstOrCreate(['shipment_id' => $s2->id, 'exception_type' => 'WEATHER_DELAY'], [
            'severity' => 'MEDIUM',
            'status' => 'OPEN',
            'description' => 'Pacific tropical depression causing rough sea states and mandatory speed reduction.',
            'detected_at' => Carbon::now()->subDays(1)->subHours(5),
            'logged_by_user_id' => $operator->id,
        ]);

        // Shipment 3: Group C Scenario (SE Asia -> Australia, Documentation Issue, Resolved)
        $s3 = Shipment::firstOrCreate(['shipment_number' => 'CT-2026-00103'], [
            'customer_id' => $customer1->id,
            'carrier_id' => $dhl->id,
            'origin_location_id' => $locSurabaya->id,
            'destination_location_id' => $locSydney->id,
            'cargo_type' => 'PERISHABLE',
            'total_weight_kg' => 12000.00,
            'total_volume_cbm' => 32.00,
            'expected_departure' => Carbon::now()->subDays(4),
            'expected_arrival' => Carbon::now()->addDays(5),
            'estimated_arrival' => Carbon::now()->addDays(5)->addHours(4),
            'actual_departure' => Carbon::now()->subDays(4)->addHours(3),
            'current_status' => 'IN_TRANSIT',
            'delay_status' => 'DELAYED',
            'delay_duration_hours' => 4.00,
            'delay_severity' => 'LOW',
            'delay_reason' => 'Minor paperwork verification delay at Surabaya customs.',
            'special_instructions' => 'Reefer container set to +4C. Group C Scenario demonstration.',
        ]);

        ShipmentItem::firstOrCreate(['shipment_id' => $s3->id, 'item_description' => 'Fresh Agricultural Commodities'], [
            'package_type' => 'CONTAINER_20FT',
            'quantity' => 1,
            'weight_kg' => 12000.00,
            'volume_cbm' => 32.00,
            'hs_code' => '0804.50',
            'is_hazardous' => false,
        ]);

        TrackingEvent::firstOrCreate(['shipment_id' => $s3->id, 'event_type' => 'PICKED_UP'], [
            'status' => 'PICKED_UP',
            'location_id' => $locSurabaya->id,
            'location_name' => 'Tanjung Perak Container Yard, Surabaya',
            'latitude' => -7.1993,
            'longitude' => 112.7303,
            'event_time' => Carbon::now()->subDays(4),
            'description' => 'Reefer unit plugged in and operating at setpoint +4C.',
            'created_by_user_id' => $operator->id,
        ]);

        TrackingEvent::firstOrCreate(['shipment_id' => $s3->id, 'event_type' => 'IN_TRANSIT'], [
            'status' => 'IN_TRANSIT',
            'location_id' => null,
            'location_name' => 'Timor Sea Transit Passage',
            'latitude' => -11.5000,
            'longitude' => 126.2000,
            'event_time' => Carbon::now()->subHours(12),
            'description' => 'Vessel en route south towards Australian territorial waters.',
            'created_by_user_id' => $operator->id,
        ]);

        ShipmentException::firstOrCreate(['shipment_id' => $s3->id, 'exception_type' => 'DOCUMENTATION_ISSUE'], [
            'severity' => 'LOW',
            'status' => 'RESOLVED',
            'description' => 'Phytosanitary certificate discrepancy corrected with quarantine authority.',
            'detected_at' => Carbon::now()->subDays(4)->subHours(8),
            'resolved_at' => Carbon::now()->subDays(3),
            'resolution_notes' => 'Updated digital quarantine permit submitted and cleared.',
            'logged_by_user_id' => $operator->id,
            'resolved_by_user_id' => $operator->id,
        ]);

        // Shipment 4: Completed & Delivered (Terminal status demonstration)
        $s4 = Shipment::firstOrCreate(['shipment_number' => 'CT-2026-00104'], [
            'customer_id' => $customer1->id,
            'carrier_id' => $sia->id,
            'origin_location_id' => $locJakarta->id,
            'destination_location_id' => $locSingapore->id,
            'cargo_type' => 'PHARMA',
            'total_weight_kg' => 850.00,
            'total_volume_cbm' => 4.20,
            'expected_departure' => Carbon::now()->subDays(3),
            'expected_arrival' => Carbon::now()->subDays(2),
            'estimated_arrival' => Carbon::now()->subDays(2),
            'actual_departure' => Carbon::now()->subDays(3),
            'actual_arrival' => Carbon::now()->subDays(2),
            'current_status' => 'DELIVERED',
            'delay_status' => 'ON_TIME',
            'delay_duration_hours' => 0.00,
            'delay_severity' => 'NONE',
            'delay_reason' => null,
            'special_instructions' => 'Temperature-controlled vaccine kits. Delivered successfully.',
        ]);

        TrackingEvent::firstOrCreate(['shipment_id' => $s4->id, 'event_type' => 'DELIVERED'], [
            'status' => 'DELIVERED',
            'location_id' => $locSingapore->id,
            'location_name' => 'Changi Airfreight Cargo Facility, Singapore',
            'latitude' => 1.3644,
            'longitude' => 103.9915,
            'event_time' => Carbon::now()->subDays(2),
            'description' => 'Consignee received goods in good order. Terminal state reached.',
            'created_by_user_id' => $operator->id,
        ]);

        // Shipment 5: Booked (Upcoming)
        Shipment::firstOrCreate(['shipment_number' => 'CT-2026-00105'], [
            'customer_id' => $customer2->id,
            'carrier_id' => $fedex->id,
            'origin_location_id' => $locSingapore->id,
            'destination_location_id' => $locHamburg->id,
            'cargo_type' => 'ELECTRONICS',
            'total_weight_kg' => 3400.00,
            'total_volume_cbm' => 11.50,
            'expected_departure' => Carbon::now()->addDays(1),
            'expected_arrival' => Carbon::now()->addDays(5),
            'estimated_arrival' => Carbon::now()->addDays(5),
            'current_status' => 'BOOKED',
            'delay_status' => 'ON_TIME',
            'delay_duration_hours' => 0.00,
            'delay_severity' => 'NONE',
            'special_instructions' => 'Lithium ion packaging compliant UN3481.',
        ]);

        // Notifications
        Notification::firstOrCreate(['title' => 'Shipment Exception: CUSTOMS_HOLD'], [
            'user_id' => $customer1->id,
            'shipment_id' => $s1->id,
            'message' => "Shipment {$s1->shipment_number} encountered a customs hold in Singapore. Operator is investigating.",
            'type' => 'WARNING',
            'link' => "/shipments/{$s1->id}",
            'is_read' => false,
        ]);

        Notification::firstOrCreate(['title' => 'Shipment Delivered: CT-2026-00104'], [
            'user_id' => $customer1->id,
            'shipment_id' => $s4->id,
            'message' => 'Shipment CT-2026-00104 has been safely delivered to consignee in Singapore.',
            'type' => 'SUCCESS',
            'link' => "/shipments/{$s4->id}",
            'is_read' => true,
            'read_at' => Carbon::now()->subDays(1),
        ]);

        // Audit Logs
        AuditLog::record(
            action: 'CREATE',
            entityType: 'Shipment',
            entityId: $s1->id,
            oldValues: null,
            newValues: ['shipment_number' => 'CT-2026-00101', 'status' => 'CREATED'],
            actor: $operator
        );

        AuditLog::record(
            action: 'EXCEPTION_LOGGED',
            entityType: 'ShipmentException',
            entityId: 1,
            oldValues: null,
            newValues: ['type' => 'CUSTOMS_HOLD', 'severity' => 'MEDIUM'],
            actor: $operator
        );
    }
}
