<?php

namespace App\Modules\Reviews\Models;

use App\Models\User;
use App\Modules\Couriers\Models\Courier;
use App\Modules\Deliveries\Models\Delivery;
use App\Modules\Orders\Models\Order;
use App\Modules\Products\Models\Product;
use App\Modules\Shops\Models\Shop;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Review extends Model
{
    public const STATUS_PUBLISHED = 'published';

    public const STATUS_HIDDEN = 'hidden';

    public const STATUS_REPORTED = 'reported';

    protected $fillable = [
        'author_id', 'order_id', 'delivery_id', 'product_id', 'shop_id',
        'courier_id', 'rating', 'criteria', 'comment', 'merchant_reply',
        'merchant_replied_at', 'verified_purchase', 'status',
    ];

    protected $casts = [
        'criteria' => 'array',
        'merchant_replied_at' => 'datetime',
        'verified_purchase' => 'boolean',
    ];

    public function author(): BelongsTo
    {
        return $this->belongsTo(User::class, 'author_id');
    }

    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }

    public function delivery(): BelongsTo
    {
        return $this->belongsTo(Delivery::class);
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }

    public function shop(): BelongsTo
    {
        return $this->belongsTo(Shop::class);
    }

    public function courier(): BelongsTo
    {
        return $this->belongsTo(Courier::class);
    }
}
