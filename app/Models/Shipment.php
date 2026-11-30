<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\SoftDeletes;

class Shipment extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'shipment_number',
        'customer_id',
        'carrier_id',
        'origin_location_id',
        'destination_location_id',
        'cargo_type',
        'scenario_group',
        'total_weight_kg',
        'total_volume_cbm',
        'expected_departure',
        'expected_arrival',
        'estimated_arrival',
        'actual_departure',
        'actual_arrival',
        'current_status',
        'delay_status',
        'delay_duration_hours',
        'delay_severity',
        'delay_reason',
        'special_instructions',
    ];

    protected function casts(): array
    {
        return [
            'expected_departure' => 'datetime',
            'expected_arrival' => 'datetime',
            'estimated_arrival' => 'datetime',
            'actual_departure' => 'datetime',
            'actual_arrival' => 'datetime',
            'total_weight_kg' => 'float',
            'total_volume_cbm' => 'float',
            'delay_duration_hours' => 'float',
        ];
    }

    public function customer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'customer_id');
    }

    public function carrier(): BelongsTo
    {
        return $this->belongsTo(Carrier::class);
    }

    public function origin(): BelongsTo
    {
        return $this->belongsTo(Location::class, 'origin_location_id');
    }

    public function destination(): BelongsTo
    {
        return $this->belongsTo(Location::class, 'destination_location_id');
    }

    public function items(): HasMany
    {
        return $this->hasMany(ShipmentItem::class);
    }

    public function trackingEvents(): HasMany
    {
        return $this->hasMany(TrackingEvent::class)->orderBy('event_time', 'asc')->orderBy('id', 'asc');
    }

    public function latestTrackingEvent(): HasOne
    {
        return $this->hasOne(TrackingEvent::class)->latestOfMany('event_time');
    }

    public function exceptions(): HasMany
    {
        return $this->hasMany(ShipmentException::class)->latest('detected_at');
    }

    public function openExceptions(): HasMany
    {
        return $this->hasMany(ShipmentException::class)->whereIn('status', ['OPEN', 'INVESTIGATING']);
    }

    public function notifications(): HasMany
    {
        return $this->hasMany(Notification::class);
    }

    public function invoices(): HasMany
    {
        return $this->hasMany(Invoice::class)->latest();
    }

    public function integrationLogs(): HasMany
    {
        return $this->hasMany(IntegrationLog::class)->latest();
    }

    public function gpsTelemetryLogs(): HasMany
    {
        return $this->hasMany(GpsTelemetryLog::class)->latest('recorded_at');
    }

    public function isDelivered(): bool
    {
        return $this->current_status === 'DELIVERED';
    }

    public function isCancelled(): bool
    {
        return $this->current_status === 'CANCELLED';
    }

    public function isDelayed(): bool
    {
        return $this->delay_status === 'DELAYED';
    }

    public function scopeForUser(Builder $query, User $user): Builder
    {
        if ($user->isCustomer()) {
            return $query->where('customer_id', $user->id);
        }
        return $query;
    }

    public function scopeSearch(Builder $query, ?string $search): Builder
    {
        if (blank($search)) {
            return $query;
        }

        return $query->where(function ($q) use ($search) {
            $q->where('shipment_number', 'like', "%{$search}%")
                ->orWhereHas('customer', fn ($cq) => $cq->where('name', 'like', "%{$search}%")->orWhere('company_name', 'like', "%{$search}%"))
                ->orWhereHas('carrier', fn ($cq) => $cq->where('name', 'like', "%{$search}%")->orWhere('code', 'like', "%{$search}%"))
                ->orWhereHas('origin', fn ($lq) => $lq->where('name', 'like', "%{$search}%")->orWhere('city', 'like', "%{$search}%"))
                ->orWhereHas('destination', fn ($lq) => $lq->where('name', 'like', "%{$search}%")->orWhere('city', 'like', "%{$search}%"));
        });
    }

    public function scopeFilterStatus(Builder $query, ?string $status): Builder
    {
        if (blank($status) || $status === 'ALL') {
            return $query;
        }
        return $query->where('current_status', $status);
    }

    public function scopeFilterCarrier(Builder $query, ?int $carrierId): Builder
    {
        if (empty($carrierId)) {
            return $query;
        }
        return $query->where('carrier_id', $carrierId);
    }

    public function scopeFilterDelay(Builder $query, ?string $delayStatus): Builder
    {
        if (blank($delayStatus) || $delayStatus === 'ALL') {
            return $query;
        }
        return $query->where('delay_status', $delayStatus);
    }

    public function scopeFilterOrigin(Builder $query, ?int $originId): Builder
    {
        if (empty($originId)) {
            return $query;
        }
        return $query->where('origin_location_id', $originId);
    }

    public function scopeFilterDestination(Builder $query, ?int $destinationId): Builder
    {
        if (empty($destinationId)) {
            return $query;
        }
        return $query->where('destination_location_id', $destinationId);
    }

    public function scopeFilterScenarioGroup(Builder $query, ?string $group): Builder
    {
        if (blank($group) || $group === 'ALL') {
            return $query;
        }
        return $query->where('scenario_group', strtoupper($group));
    }

    public function scopeFilterDateRange(Builder $query, ?string $from, ?string $to): Builder
    {
        if (filled($from)) {
            $query->whereDate('expected_departure', '>=', $from);
        }
        if (filled($to)) {
            $query->whereDate('expected_departure', '<=', $to);
        }
        return $query;
    }

    public function scopeApplySort(Builder $query, ?string $sortBy, ?string $sortDir = 'desc'): Builder
    {
        $direction = strtolower((string) $sortDir) === 'asc' ? 'asc' : 'desc';
        $allowed = ['id', 'shipment_number', 'expected_departure', 'expected_arrival', 'delay_duration_hours', 'total_weight_kg', 'current_status'];

        if (in_array($sortBy, $allowed, true)) {
            return $query->orderBy($sortBy, $direction);
        }

        return $query->latest('id');
    }
}
