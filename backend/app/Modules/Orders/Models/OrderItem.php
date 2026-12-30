<?php

namespace App\Modules\Orders\Models;

use App\Modules\Products\Models\Product;
use App\Modules\Products\Models\ProductVariant;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class OrderItem extends Model
{
    protected $fillable = [
        'order_id', 'product_id', 'variant_id', 'title', 'variant_snapshot',
        'quantity', 'unit_price_xof', 'total_xof',
    ];

    protected $casts = [
        'variant_snapshot' => 'array',
        'quantity' => 'integer',
        'unit_price_xof' => 'integer',
        'total_xof' => 'integer',
    ];

    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }

    public function variant(): BelongsTo
    {
        return $this->belongsTo(ProductVariant::class, 'variant_id');
    }
}
