<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('shipments', function (Blueprint $table) {
            $table->id();
            $table->string('shipment_number')->unique();
            $table->foreignId('customer_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('carrier_id')->constrained('carriers');
            $table->foreignId('origin_location_id')->constrained('locations');
            $table->foreignId('destination_location_id')->constrained('locations');
            $table->string('cargo_type')->default('GENERAL'); // GENERAL, PERISHABLE, ELECTRONICS, HAZMAT, PHARMA, AUTOMOTIVE
            $table->decimal('total_weight_kg', 10, 2)->default(0);
            $table->decimal('total_volume_cbm', 10, 2)->default(0);
            $table->dateTime('expected_departure');
            $table->dateTime('expected_arrival');
            $table->dateTime('estimated_arrival')->nullable(); // Current calculated ETA
            $table->dateTime('actual_departure')->nullable();
            $table->dateTime('actual_arrival')->nullable();
            $table->string('current_status')->default('CREATED')->index(); // CREATED, BOOKED, PICKED_UP, IN_TRANSIT, DELIVERED, CANCELLED
            $table->string('delay_status')->default('ON_TIME')->index(); // ON_TIME, DELAYED
            $table->decimal('delay_duration_hours', 8, 2)->default(0);
            $table->string('delay_severity')->default('NONE')->index(); // NONE, LOW, MEDIUM, HIGH
            $table->text('delay_reason')->nullable();
            $table->text('special_instructions')->nullable();
            $table->timestamps();
            $table->softDeletes();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('shipments');
    }
};
