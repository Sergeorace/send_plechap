<?php

namespace App\Modules\Couriers\Models;

use App\Models\User;
use App\Modules\Deliveries\Models\DeliveryOffer;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Courier extends Model
{
    public const STATUS_PENDING = 'pending';

    public const STATUS_ACTIVE = 'active';

    public const STATUS_SUSPENDED = 'suspended';

    protected $fillable = [
        'user_id', 'status', 'vehicle_type', 'plate_number', 'brand_model',
        'rating_average', 'rating_count', 'acceptance_rate',
        'completed_deliveries', 'preferred_zones', 'service_zones',
        'public_listing_consent', 'data_saver_mode', 'reliability_score',
        'validated_at', 'validated_by',
    ];

    protected $casts = [
        'rating_average' => 'float',
        'acceptance_rate' => 'float',
        'preferred_zones' => 'array',
        'service_zones' => 'array',
        'public_listing_consent' => 'boolean',
        'data_saver_mode' => 'boolean',
        'reliability_score' => 'array',
        'validated_at' => 'datetime',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function documents(): HasMany
    {
        return $this->hasMany(CourierDocument::class);
    }

    public function availability(): HasOne
    {
        return $this->hasOne(CourierAvailability::class);
    }

    public function offers(): HasMany
    {
        return $this->hasMany(DeliveryOffer::class);
    }

    public function isActive(): bool
    {
        return $this->status === self::STATUS_ACTIVE;
    }

    /** Éligible à recevoir des offres de course. */
    public function isEligibleForOffers(): bool
    {
        return $this->isActive()
            && $this->availability?->status === 'online';
    }
}
