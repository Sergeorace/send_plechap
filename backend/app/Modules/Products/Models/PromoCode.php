<?php

namespace App\Modules\Products\Models;

use App\Modules\Shops\Models\Shop;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PromoCode extends Model
{
    protected $fillable = [
        'code', 'shop_id', 'discount_type', 'discount_value', 'min_order_xof',
        'max_uses', 'used_count', 'starts_at', 'ends_at', 'is_active',
    ];

    protected $casts = [
        'is_active' => 'boolean',
        'starts_at' => 'datetime',
        'ends_at' => 'datetime',
    ];

    public function shop(): BelongsTo
    {
        return $this->belongsTo(Shop::class);
    }

    public function isUsable(): bool
    {
        if (! $this->is_active) {
            return false;
        }
        $now = now();
        if ($this->starts_at && $this->starts_at->gt($now)) {
            return false;
        }
        if ($this->ends_at && $this->ends_at->lt($now)) {
            return false;
        }
        if ($this->max_uses !== null && $this->used_count >= $this->max_uses) {
            return false;
        }

        return true;
    }

    public function discountFor(int $subtotalXof): int
    {
        if ($this->discount_type === 'percent') {
            return (int) round($subtotalXof * $this->discount_value / 100);
        }

        return min($this->discount_value, $subtotalXof);
    }
}
