<?php

namespace App\Modules\Deliveries\Models;

use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class DeliveryProof extends Model
{
    protected $fillable = [
        'delivery_id', 'type', 'file_path', 'handover_code', 'code_verified',
        'latitude', 'longitude', 'distance_to_target_meters',
        'geo_derogation', 'geo_derogation_reason', 'actor_id',
    ];

    protected $casts = [
        'code_verified' => 'boolean',
        'geo_derogation' => 'boolean',
    ];

    public function delivery(): BelongsTo
    {
        return $this->belongsTo(Delivery::class);
    }

    public function actor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'actor_id');
    }

    public function isWithinGeofence(): bool
    {
        return $this->distance_to_target_meters === null
            || $this->distance_to_target_meters <= 150;
    }
}
