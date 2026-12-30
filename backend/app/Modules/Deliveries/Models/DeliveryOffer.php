<?php

namespace App\Modules\Deliveries\Models;

use App\Modules\Couriers\Models\Courier;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class DeliveryOffer extends Model
{
    protected $fillable = [
        'delivery_id', 'courier_id', 'round', 'score', 'status',
        'offered_at', 'expires_at', 'responded_at',
    ];

    protected $casts = [
        'score' => 'float',
        'offered_at' => 'datetime',
        'expires_at' => 'datetime',
        'responded_at' => 'datetime',
    ];

    public function delivery(): BelongsTo
    {
        return $this->belongsTo(Delivery::class);
    }

    public function courier(): BelongsTo
    {
        return $this->belongsTo(Courier::class);
    }

    public function isExpired(): bool
    {
        return $this->expires_at->isPast() && $this->status === 'offered';
    }
}
