<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('carriers', function (Blueprint $table) {
            $table->id();
            $table->string('code')->unique(); // e.g. 'MSK', 'DHL', 'FDX'
            $table->string('name');
            $table->string('service_type')->default('OCEAN'); // OCEAN, AIR, GROUND, MULTIMODAL
            $table->string('contact_email')->nullable();
            $table->string('contact_phone')->nullable();
            $table->string('tracking_url_template')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('carriers');
    }
};
