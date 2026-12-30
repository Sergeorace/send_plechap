<?php

namespace App\Modules\Orders\Models;

use App\Models\User;
use App\Modules\Addresses\Models\Address;
use App\Modules\Deliveries\Models\Delivery;
use App\Modules\Shops\Models\Shop;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Order extends Model
{
    // Machine à états — les transitions sont validées côté serveur.
    public const STATUS_PENDING_MERCHANT = 'pending_merchant';

    public const STATUS_CONFIRMED = 'confirmed';

    public const STATUS_REJECTED = 'rejected';

    public const STATUS_PREPARING = 'preparing';

    public const STATUS_READY = 'ready';

    public const STATUS_PICKED_UP = 'picked_up';

    public const STATUS_IN_TRANSIT = 'in_transit';

    public const STATUS_DELIVERED = 'delivered';

    public const STATUS_CANCELLED = 'cancelled';

    public const STATUS_FAILED = 'failed';

    public const STATUS_RETURNED = 'returned';

    protected $fillable = [
        'order_number', 'user_id', 'guest_phone', 'shop_id', 'address_id',
        'delivery_address_snapshot', 'delivery_id', 'status', 'payment_method',
        'payment_status', 'subtotal_xof', 'delivery_fee_xof', 'discount_xof',
        'total_xof', 'currency', 'delivery_slot', 'delivery_method',
        'delivery_fee_payer', 'promo_code', 'notes', 'source',
        'idempotency_key', 'merchant_confirm_deadline', 'confirmed_by', 'confirmed_at',
    ];

    protected $casts = [
        'delivery_address_snapshot' => 'array',
        'subtotal_xof' => 'integer',
        'delivery_fee_xof' => 'integer',
        'discount_xof' => 'integer',
        'total_xof' => 'integer',
        'merchant_confirm_deadline' => 'datetime',
        'confirmed_at' => 'datetime',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function shop(): BelongsTo
    {
        return $this->belongsTo(Shop::class);
    }

    public function address(): BelongsTo
    {
        return $this->belongsTo(Address::class);
    }

    public function delivery(): BelongsTo
    {
        return $this->belongsTo(Delivery::class);
    }

    public function items(): HasMany
    {
        return $this->hasMany(OrderItem::class);
    }

    public function statusHistories(): HasMany
    {
        return $this->hasMany(OrderStatusHistory::class)->latest();
    }

    public function isCancellableByClient(): bool
    {
        return in_array($this->status, [
            self::STATUS_PENDING_MERCHANT, self::STATUS_CONFIRMED, self::STATUS_PREPARING,
        ], true);
    }
}
