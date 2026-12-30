<?php

namespace App\Modules\Products\Models;

use App\Modules\Shops\Models\Shop;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Product extends Model
{
    use SoftDeletes;

    public const STATUS_DRAFT = 'draft';

    public const STATUS_PUBLISHED = 'published';

    public const STATUS_HIDDEN = 'hidden';

    public const STATUS_SOLD_OUT = 'sold_out';

    public const STATUS_ARCHIVED = 'archived';

    protected $fillable = [
        'shop_id', 'category_id', 'title', 'description', 'price_xof',
        'promo_price_xof', 'promo_starts_at', 'promo_ends_at', 'condition',
        'package_size', 'status', 'is_featured', 'stock',
        'stock_alert_threshold', 'view_count', 'sold_count',
    ];

    protected $casts = [
        'promo_starts_at' => 'datetime',
        'promo_ends_at' => 'datetime',
        'is_featured' => 'boolean',
        'price_xof' => 'integer',
        'promo_price_xof' => 'integer',
        'stock' => 'integer',
    ];

    public function shop(): BelongsTo
    {
        return $this->belongsTo(Shop::class);
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    public function photos(): HasMany
    {
        return $this->hasMany(ProductPhoto::class)->orderBy('position');
    }

    public function variants(): HasMany
    {
        return $this->hasMany(ProductVariant::class);
    }

    public function tags(): BelongsToMany
    {
        return $this->belongsToMany(Tag::class, 'product_tag');
    }

    public function stockMovements(): HasMany
    {
        return $this->hasMany(StockMovement::class);
    }

    public function primaryPhoto(): ?ProductPhoto
    {
        return $this->photos->firstWhere('is_primary', true) ?? $this->photos->first();
    }

    /** Prix effectif : promo si active, sinon prix normal. */
    public function effectivePriceXof(): int
    {
        if ($this->promo_price_xof && $this->isPromoActive()) {
            return $this->promo_price_xof;
        }

        return $this->price_xof;
    }

    public function isPromoActive(): bool
    {
        if (! $this->promo_price_xof) {
            return false;
        }
        $now = now();

        return (! $this->promo_starts_at || $this->promo_starts_at->lte($now))
            && (! $this->promo_ends_at || $this->promo_ends_at->gte($now));
    }

    public function hasVariants(): bool
    {
        return $this->variants->isNotEmpty();
    }

    public function availableStock(): int
    {
        if ($this->hasVariants()) {
            return (int) $this->variants->where('is_active', true)->sum('stock');
        }

        return (int) $this->stock;
    }

    public function isPurchasable(): bool
    {
        return $this->status === self::STATUS_PUBLISHED && $this->availableStock() > 0;
    }
}
