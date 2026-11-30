<?php

namespace Database\Seeders;

use App\Models\AuditLog;
use App\Models\Carrier;
use App\Models\GpsTelemetryLog;
use App\Models\IntegrationLog;
use App\Models\Invoice;
use App\Models\Location;
use App\Models\Notification;
use App\Models\Shipment;
use App\Models\ShipmentException;
use App\Models\ShipmentItem;
use App\Models\SystemSetting;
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

        $additionalCustomers = [
            ['email' => 'andi.kusuma@nusantara-agro.co.id', 'name' => 'Andi Kusuma', 'phone' => '+62 811 2345 601', 'company_name' => 'PT Nusantara Agro Ekspor'],
            ['email' => 'rina.hartono@samudralogistik.id', 'name' => 'Rina Hartono', 'phone' => '+62 812 3456 702', 'company_name' => 'PT Samudra Logistik Mandiri'],
            ['email' => 'hendra@maritimjaya.co.id', 'name' => 'Hendra Saputra', 'phone' => '+62 813 4567 803', 'company_name' => 'CV Maritim Jaya Abadi'],
            ['email' => 'dewi.lestari@indofarma-global.com', 'name' => 'Dewi Lestari', 'phone' => '+62 815 5678 904', 'company_name' => 'PT Indo Farma Global'],
            ['email' => 'kenji.t@nipponprecision.jp', 'name' => 'Kenji Takahashi', 'phone' => '+81 3 5555 0105', 'company_name' => 'Nippon Precision Motors'],
            ['email' => 'siti.r@tekstilprima.co.id', 'name' => 'Siti Rahmawati', 'phone' => '+62 817 6789 006', 'company_name' => 'PT Tekstil Prima Sentosa'],
            ['email' => 'm.weber@eurochem.de', 'name' => 'Marcus Weber', 'phone' => '+49 40 5550 107', 'company_name' => 'EuroChem Industrial GmbH'],
            ['email' => 'fajar@sinarpangan.co.id', 'name' => 'Fajar Nugroho', 'phone' => '+62 818 7890 108', 'company_name' => 'PT Sinar Pangan Sejahtera'],
        ];

        foreach ($additionalCustomers as $cust) {
            User::firstOrCreate(['email' => $cust['email']], [
                'name' => $cust['name'],
                'role' => 'customer',
                'phone' => $cust['phone'],
                'company_name' => $cust['company_name'],
                'password' => Hash::make('password123'),
            ]);
        }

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

        $locTokyo = Location::firstOrCreate(['code' => 'JP-TYO-PORT'], [
            'name' => 'Port of Tokyo (Ohi Terminal)',
            'type' => 'PORT',
            'city' => 'Tokyo',
            'country' => 'Japan',
            'country_code' => 'JP',
            'latitude' => 35.6192,
            'longitude' => 139.7797,
            'timezone' => 'Asia/Tokyo',
        ]);

        $locMelbourne = Location::firstOrCreate(['code' => 'AU-MEL-PORT'], [
            'name' => 'Port of Melbourne',
            'type' => 'PORT',
            'city' => 'Melbourne',
            'country' => 'Australia',
            'country_code' => 'AU',
            'latitude' => -37.8396,
            'longitude' => 144.9136,
            'timezone' => 'Australia/Melbourne',
        ]);

        // System Settings Defaults
        SystemSetting::firstOrCreate(['key' => 'active_group_scenario'], [
            'value' => config('cargotrace.default_group_scenario', 'A'),
            'description' => 'Active UAS Group Scenario (A, B, or C)',
        ]);
        SystemSetting::firstOrCreate(['key' => 'delay_threshold_hours'], [
            'value' => (string) config('cargotrace.delay_threshold_hours.active', 12),
            'description' => 'Active delay threshold in hours',
        ]);

        // 4. Shipments Demonstration Data

        // Shipment 1: Group A Scenario (SE Asia -> Europe, Customs Hold, Delay 14h > 12h threshold)
        $s1 = Shipment::firstOrCreate(['shipment_number' => 'CT-2026-00101'], [
            'customer_id' => $customer1->id,
            'carrier_id' => $maersk->id,
            'origin_location_id' => $locJakarta->id,
            'destination_location_id' => $locRotterdam->id,
            'cargo_type' => 'GENERAL',
            'scenario_group' => 'A',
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
            'scenario_group' => 'B',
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
            'scenario_group' => 'C',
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
            'scenario_group' => 'A',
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

        // Shipment 5: Booked (Upcoming Group A)
        $s5 = Shipment::firstOrCreate(['shipment_number' => 'CT-2026-00105'], [
            'customer_id' => $customer2->id,
            'carrier_id' => $fedex->id,
            'origin_location_id' => $locSingapore->id,
            'destination_location_id' => $locHamburg->id,
            'cargo_type' => 'ELECTRONICS',
            'scenario_group' => 'A',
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

        // Shipment 6: Group B On-Time Delivered (Asia -> North America)
        $s6 = Shipment::firstOrCreate(['shipment_number' => 'CT-2026-00106'], [
            'customer_id' => $customer2->id,
            'carrier_id' => $fedex->id,
            'origin_location_id' => $locTokyo->id,
            'destination_location_id' => $locLosAngeles->id,
            'cargo_type' => 'AUTOMOTIVE',
            'scenario_group' => 'B',
            'total_weight_kg' => 5600.00,
            'total_volume_cbm' => 22.00,
            'expected_departure' => Carbon::now()->subDays(5),
            'expected_arrival' => Carbon::now()->subDays(2),
            'estimated_arrival' => Carbon::now()->subDays(2),
            'actual_departure' => Carbon::now()->subDays(5),
            'actual_arrival' => Carbon::now()->subDays(2),
            'current_status' => 'DELIVERED',
            'delay_status' => 'ON_TIME',
            'delay_duration_hours' => 0.00,
            'delay_severity' => 'NONE',
            'special_instructions' => 'Precision EV drivetrain modules. Group B on-time benchmark.',
        ]);

        TrackingEvent::firstOrCreate(['shipment_id' => $s6->id, 'event_type' => 'DELIVERED'], [
            'status' => 'DELIVERED',
            'location_id' => $locLosAngeles->id,
            'location_name' => 'Los Angeles Air Cargo Hub',
            'latitude' => 33.7432,
            'longitude' => -118.2673,
            'event_time' => Carbon::now()->subDays(2),
            'description' => 'Cleared US CBP and delivered on schedule.',
            'created_by_user_id' => $operator->id,
        ]);

        // Shipment 7: Group C Severe Delay > 24h (SE Asia -> Australia)
        $s7 = Shipment::firstOrCreate(['shipment_number' => 'CT-2026-00107'], [
            'customer_id' => $customer1->id,
            'carrier_id' => $maersk->id,
            'origin_location_id' => $locJakarta->id,
            'destination_location_id' => $locMelbourne->id,
            'cargo_type' => 'HAZMAT',
            'scenario_group' => 'C',
            'total_weight_kg' => 16400.00,
            'total_volume_cbm' => 42.00,
            'expected_departure' => Carbon::now()->subDays(6),
            'expected_arrival' => Carbon::now()->addDays(4),
            'estimated_arrival' => Carbon::now()->addDays(4)->addHours(28),
            'actual_departure' => Carbon::now()->subDays(6)->addHours(4),
            'current_status' => 'IN_TRANSIT',
            'delay_status' => 'DELAYED',
            'delay_duration_hours' => 28.00,
            'delay_severity' => 'HIGH',
            'delay_reason' => 'Estimated arrival delayed by 28 hours due to hazardous cargo manifest & port congestion.',
            'special_instructions' => 'DG Class 3 compliant. Group C >24h delay & documentation case.',
        ]);

        TrackingEvent::firstOrCreate(['shipment_id' => $s7->id, 'event_type' => 'IN_TRANSIT'], [
            'status' => 'IN_TRANSIT',
            'location_id' => null,
            'location_name' => 'Indian Ocean Approaches (WA)',
            'latitude' => -22.5000,
            'longitude' => 112.4000,
            'event_time' => Carbon::now()->subHours(8),
            'description' => 'Awaiting berth allocation window at Port of Melbourne.',
            'created_by_user_id' => $operator->id,
        ]);

        ShipmentException::firstOrCreate(['shipment_id' => $s7->id, 'exception_type' => 'PORT_CONGESTION'], [
            'severity' => 'HIGH',
            'status' => 'OPEN',
            'description' => 'Berth queue congestion + DG documentation re-validation requested.',
            'detected_at' => Carbon::now()->subHours(10),
            'logged_by_user_id' => $operator->id,
        ]);

        // Ensure pre-existing seeded shipments keep their Group tags
        $s1->update(['scenario_group' => 'A']);
        $s2->update(['scenario_group' => 'B']);
        $s3->update(['scenario_group' => 'C']);
        $s4->update(['scenario_group' => 'A']);
        $s5->update(['scenario_group' => 'A']);

        // Out-of-Scope Seed Data: Invoices, Integration EDI Logs, IoT GPS Telemetry
        Invoice::firstOrCreate(['invoice_number' => 'INV-2026-00101'], [
            'shipment_id' => $s1->id,
            'customer_id' => $customer1->id,
            'freight_charge' => 5348.00,
            'customs_fee' => 641.76,
            'insurance_fee' => 267.40,
            'total_amount' => 6257.16,
            'currency' => 'USD',
            'status' => 'UNPAID',
            'due_date' => Carbon::now()->addDays(10),
            'notes' => 'Ocean freight + Rotterdam customs clearance fee.',
        ]);

        Invoice::firstOrCreate(['invoice_number' => 'INV-2026-00104'], [
            'shipment_id' => $s4->id,
            'customer_id' => $customer1->id,
            'freight_charge' => 1120.00,
            'customs_fee' => 134.40,
            'insurance_fee' => 56.00,
            'total_amount' => 1310.40,
            'currency' => 'USD',
            'status' => 'PAID',
            'payment_method' => 'VIRTUAL_ACCOUNT',
            'payment_reference' => 'PAY-9A84F21C',
            'due_date' => Carbon::now()->subDays(1),
            'paid_at' => Carbon::now()->subDays(2),
            'notes' => 'Cold-chain air freight settlement.',
        ]);

        Invoice::firstOrCreate(['invoice_number' => 'INV-2026-00102'], [
            'shipment_id' => $s2->id,
            'customer_id' => $customer2->id,
            'freight_charge' => 4060.00,
            'customs_fee' => 487.20,
            'insurance_fee' => 203.00,
            'total_amount' => 4750.20,
            'currency' => 'USD',
            'status' => 'UNPAID',
            'due_date' => Carbon::now()->addDays(7),
            'notes' => 'Trans-Pacific semiconductor container billing.',
        ]);

        GpsTelemetryLog::firstOrCreate(['shipment_id' => $s1->id, 'device_id' => 'IOT-GPS-00101'], [
            'latitude' => 1.2644,
            'longitude' => 103.8400,
            'speed_knots' => 18.4,
            'heading_deg' => 295,
            'temperature_c' => 22.8,
            'humidity_pct' => 61.0,
            'battery_pct' => 94,
            'signal_strength' => 'STRONG',
            'recorded_at' => Carbon::now()->subMinutes(15),
        ]);

        GpsTelemetryLog::firstOrCreate(['shipment_id' => $s2->id, 'device_id' => 'IOT-GPS-00102'], [
            'latitude' => 21.5000,
            'longitude' => -160.2000,
            'speed_knots' => 14.2,
            'heading_deg' => 68,
            'temperature_c' => 19.5,
            'humidity_pct' => 55.0,
            'battery_pct' => 88,
            'signal_strength' => 'SATELLITE_OK',
            'recorded_at' => Carbon::now()->subMinutes(10),
        ]);

        GpsTelemetryLog::firstOrCreate(['shipment_id' => $s3->id, 'device_id' => 'IOT-GPS-00103'], [
            'latitude' => -11.5000,
            'longitude' => 126.2000,
            'speed_knots' => 17.6,
            'heading_deg' => 135,
            'temperature_c' => 4.1,
            'humidity_pct' => 72.0,
            'battery_pct' => 91,
            'signal_strength' => 'STRONG',
            'recorded_at' => Carbon::now()->subMinutes(8),
        ]);

        IntegrationLog::firstOrCreate(['shipment_id' => $s1->id, 'event_code' => 'CUSTOMS_INSPECTION_HOLD'], [
            'provider' => 'CUSTOMS_CEISA',
            'provider_name' => 'DJBC CEISA 4.0 Customs Clearance Gateway',
            'direction' => 'INBOUND',
            'status' => 'WARNING',
            'payload' => ['shipment_number' => 'CT-2026-00101', 'lane' => 'RED_LINE'],
            'response_data' => ['ack' => true, 'code' => 202, 'message' => 'Physical container check scheduled at PSA.'],
            'triggered_by_user_id' => $operator->id,
        ]);

        IntegrationLog::firstOrCreate(['shipment_id' => $s3->id, 'event_code' => 'CUSTOMS_CLEARED'], [
            'provider' => 'CUSTOMS_CEISA',
            'provider_name' => 'DJBC CEISA 4.0 Customs Clearance Gateway',
            'direction' => 'INBOUND',
            'status' => 'SUCCESS',
            'payload' => ['shipment_number' => 'CT-2026-00103', 'doc' => 'SPPB-2026-8841'],
            'response_data' => ['ack' => true, 'code' => 200, 'message' => 'Quarantine & export permit cleared.'],
            'triggered_by_user_id' => $operator->id,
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
        if (AuditLog::count() === 0) {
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
}
