<?php

namespace App\Modules\Addresses\Models;

use App\Modules\Shops\Models\Shop;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class DeliveryTariff extends Model
{
    protected $fillable = [
        'zone_id', 'shop_id', 'method', 'fee_xof', 'free_delivery_threshold_xof',
        'fee_payer', 'is_active',
    ];

    protected $casts = ['is_active' => 'boolean'];

    public function zone(): BelongsTo
    {
        return $this->belongsTo(Zone::class);
    }

    public function shop(): BelongsTo
    {
        return $this->belongsTo(Shop::class);
    }
}
