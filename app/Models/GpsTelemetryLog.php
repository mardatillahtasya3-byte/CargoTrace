<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class GpsTelemetryLog extends Model
{
    use HasFactory;

    protected $fillable = [
        'shipment_id',
        'device_id',
        'latitude',
        'longitude',
        'speed_knots',
        'heading_deg',
        'temperature_c',
        'humidity_pct',
        'battery_pct',
        'signal_strength',
        'recorded_at',
    ];

    protected function casts(): array
    {
        return [
            'latitude' => 'float',
            'longitude' => 'float',
            'speed_knots' => 'float',
            'heading_deg' => 'integer',
            'temperature_c' => 'float',
            'humidity_pct' => 'float',
            'battery_pct' => 'integer',
            'recorded_at' => 'datetime',
        ];
    }

    public function shipment(): BelongsTo
    {
        return $this->belongsTo(Shipment::class);
    }
}
