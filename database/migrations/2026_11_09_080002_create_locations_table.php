<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('locations', function (Blueprint $table) {
            $table->id();
            $table->string('code')->unique(); // e.g. 'ID-JKT', 'SG-SIN', 'NL-RTM'
            $table->string('name');
            $table->string('type')->default('PORT'); // PORT, AIRPORT, WAREHOUSE, HUB, CUSTOMS
            $table->string('city');
            $table->string('country');
            $table->string('country_code', 3);
            $table->decimal('latitude', 10, 7);
            $table->decimal('longitude', 10, 7);
            $table->string('timezone')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('locations');
    }
};
