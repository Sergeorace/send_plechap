<?php

namespace App\Modules\Deliveries\Models;

use App\Modules\Couriers\Models\Courier;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class GpsPosition extends Model
{
    protected $fillable = [
        'courier_id', 'delivery_id', 'latitude', 'longitude',
        'accuracy_meters', 'speed_mps', 'heading', 'recorded_at',
    ];

    protected $casts = ['recorded_at' => 'datetime'];

    public function courier(): BelongsTo
    {
        return $this->belongsTo(Courier::class);
    }

    public function delivery(): BelongsTo
    {
        return $this->belongsTo(Delivery::class);
    }
}
