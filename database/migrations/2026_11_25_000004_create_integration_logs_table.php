<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('integration_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('shipment_id')->nullable()->constrained('shipments')->nullOnDelete();
            $table->string('provider', 40)->index(); // PORT_AUTHORITY, CUSTOMS_CEISA, CARRIER_API
            $table->string('provider_name');
            $table->string('direction', 20)->default('OUTBOUND'); // OUTBOUND, INBOUND
            $table->string('event_code', 60);
            $table->string('status', 20)->default('SUCCESS'); // SUCCESS, WARNING, FAILED
            $table->json('payload')->nullable();
            $table->json('response_data')->nullable();
            $table->foreignId('triggered_by_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('integration_logs');
    }
};
