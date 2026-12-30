<?php

namespace App\Modules\Couriers\Models;

use App\Modules\Addresses\Models\Zone;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CourierAvailability extends Model
{
    protected $fillable = ['courier_id', 'status', 'latitude', 'longitude', 'zone_id', 'last_seen_at'];

    protected $casts = ['last_seen_at' => 'datetime'];

    public function courier(): BelongsTo
    {
        return $this->belongsTo(Courier::class);
    }

    public function zone(): BelongsTo
    {
        return $this->belongsTo(Zone::class);
    }
}
