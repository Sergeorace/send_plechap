<?php

namespace App\Modules\Products\Models;

use App\Models\User;
use App\Modules\Shops\Models\Shop;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class StockMovement extends Model
{
    public const TYPE_ENTRY = 'entry';

    public const TYPE_SALE = 'sale';

    public const TYPE_CANCELLATION = 'cancellation';

    public const TYPE_CORRECTION = 'correction';

    public const TYPE_RETURN = 'return';

    protected $fillable = [
        'product_id', 'variant_id', 'shop_id', 'user_id', 'type',
        'quantity', 'stock_after', 'reason', 'reference_type', 'reference_id',
    ];

    protected $casts = ['quantity' => 'integer', 'stock_after' => 'integer'];

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }

    public function variant(): BelongsTo
    {
        return $this->belongsTo(ProductVariant::class, 'variant_id');
    }

    public function shop(): BelongsTo
    {
        return $this->belongsTo(Shop::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
