<?php

namespace App\Modules\Shops\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ShopSetting extends Model
{
    protected $fillable = [
        'shop_id', 'accepted_payments', 'delivery_fee_payer',
        'free_delivery_threshold_xof', 'return_policy', 'service_zones',
        'private_couriers', 'whatsapp_orders_enabled',
    ];

    protected $casts = [
        'accepted_payments' => 'array',
        'service_zones' => 'array',
        'private_couriers' => 'array',
        'whatsapp_orders_enabled' => 'boolean',
    ];

    public function shop(): BelongsTo
    {
        return $this->belongsTo(Shop::class);
    }
}
