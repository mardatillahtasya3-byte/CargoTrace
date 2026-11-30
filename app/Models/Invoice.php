<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Invoice extends Model
{
    use HasFactory;

    protected $fillable = [
        'invoice_number',
        'shipment_id',
        'customer_id',
        'freight_charge',
        'customs_fee',
        'insurance_fee',
        'total_amount',
        'currency',
        'status',
        'payment_method',
        'payment_reference',
        'due_date',
        'paid_at',
        'notes',
    ];

    protected function casts(): array
    {
        return [
            'freight_charge' => 'float',
            'customs_fee' => 'float',
            'insurance_fee' => 'float',
            'total_amount' => 'float',
            'due_date' => 'datetime',
            'paid_at' => 'datetime',
        ];
    }

    public function shipment(): BelongsTo
    {
        return $this->belongsTo(Shipment::class);
    }

    public function customer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'customer_id');
    }
}
