<?php

namespace App\Modules\Products\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ProductVariant extends Model
{
    protected $fillable = ['product_id', 'name', 'attributes', 'price_xof', 'stock', 'photo_path', 'is_active'];

    protected $casts = [
        'attributes' => 'array',
        'is_active' => 'boolean',
        'price_xof' => 'integer',
        'stock' => 'integer',
    ];

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }

    public function effectivePriceXof(): int
    {
        return $this->price_xof ?? $this->product->effectivePriceXof();
    }
}
