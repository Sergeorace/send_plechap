<?php

namespace App\Modules\Deliveries\Models;

use App\Models\User;
use App\Modules\Couriers\Models\Courier;
use App\Modules\Orders\Models\Order;
use App\Modules\Shops\Models\RelayPoint;
use App\Modules\Shops\Models\Shop;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Delivery extends Model
{
    // pending → offered → assigned → picked_up → in_transit → arrived → delivered
    // échecs : failed, cancelled, returned
    public const STATUS_PENDING = 'pending';

    public const STATUS_OFFERED = 'offered';

    public const STATUS_ASSIGNED = 'assigned';

    public const STATUS_PICKED_UP = 'picked_up';

    public const STATUS_IN_TRANSIT = 'in_transit';

    public const STATUS_ARRIVED = 'arrived';

    public const STATUS_DELIVERED = 'delivered';

    public const STATUS_FAILED = 'failed';

    public const STATUS_CANCELLED = 'cancelled';

    public const STATUS_RETURNED = 'returned';

    protected $fillable = [
        'tracking_number', 'short_code', 'order_id', 'shop_id', 'client_id',
        'type', 'status', 'assignment_mode', 'courier_id',
        'pickup_address', 'pickup_landmark', 'pickup_latitude', 'pickup_longitude',
        'dropoff_address', 'dropoff_landmark', 'dropoff_details',
        'dropoff_latitude', 'dropoff_longitude', 'dropoff_place_code',
        'delivery_slot', 'delivery_method', 'fee_xof', 'fee_payer',
        'cod_method', 'cod_amount_xof', 'collected_amount_xof', 'collected_method',
        'cod_collected_at', 'instructions', 'recipient_name',
        'recipient_phone', 'relay_point_id', 'scheduled_at',
        'picked_up_at', 'delivered_at', 'attempt_no',
    ];

    protected $casts = [
        'fee_xof' => 'integer',
        'cod_amount_xof' => 'integer',
        'collected_amount_xof' => 'integer',
        'cod_collected_at' => 'datetime',
        'scheduled_at' => 'datetime',
        'picked_up_at' => 'datetime',
        'delivered_at' => 'datetime',
        'attempt_no' => 'integer',
    ];

    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }

    public function shop(): BelongsTo
    {
        return $this->belongsTo(Shop::class);
    }

    public function client(): BelongsTo
    {
        return $this->belongsTo(User::class, 'client_id');
    }

    public function courier(): BelongsTo
    {
        return $this->belongsTo(Courier::class);
    }

    public function relayPoint(): BelongsTo
    {
        return $this->belongsTo(RelayPoint::class);
    }

    public function statusHistories(): HasMany
    {
        return $this->hasMany(DeliveryStatusHistory::class)->latest();
    }

    public function offers(): HasMany
    {
        return $this->hasMany(DeliveryOffer::class);
    }

    public function proofs(): HasMany
    {
        return $this->hasMany(DeliveryProof::class);
    }

    public function incidents(): HasMany
    {
        return $this->hasMany(Incident::class);
    }

    public function gpsPositions(): HasMany
    {
        return $this->hasMany(GpsPosition::class);
    }

    public function isActive(): bool
    {
        return ! in_array($this->status, [
            self::STATUS_DELIVERED, self::STATUS_FAILED, self::STATUS_CANCELLED, self::STATUS_RETURNED,
        ], true);
    }
}
