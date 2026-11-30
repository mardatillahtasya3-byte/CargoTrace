<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class IntegrationLog extends Model
{
    use HasFactory;

    protected $fillable = [
        'shipment_id',
        'provider',
        'provider_name',
        'direction',
        'event_code',
        'status',
        'payload',
        'response_data',
        'triggered_by_user_id',
    ];

    protected function casts(): array
    {
        return [
            'payload' => 'array',
            'response_data' => 'array',
        ];
    }

    public function shipment(): BelongsTo
    {
        return $this->belongsTo(Shipment::class);
    }

    public function triggeredBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'triggered_by_user_id');
    }
}
