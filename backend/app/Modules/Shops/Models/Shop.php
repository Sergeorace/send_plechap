<?php

namespace App\Modules\Shops\Models;

use App\Models\User;
use App\Modules\Addresses\Models\City;
use App\Modules\Addresses\Models\Neighborhood;
use App\Modules\Orders\Models\Order;
use App\Modules\Products\Models\Category;
use App\Modules\Products\Models\Product;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\SoftDeletes;

class Shop extends Model
{
    use SoftDeletes;

    public const STATUS_PENDING = 'pending';

    public const STATUS_ACTIVE = 'active';

    public const STATUS_SUSPENDED = 'suspended';

    public const STATUS_TEMPORARILY_CLOSED = 'temporarily_closed';

    protected $fillable = [
        'owner_id', 'category_id', 'name', 'slug', 'logo_path', 'banner_path',
        'description', 'phone', 'whatsapp', 'pickup_address', 'pickup_landmark',
        'pickup_city_id', 'pickup_neighborhood_id', 'pickup_latitude',
        'pickup_longitude', 'status', 'is_verified', 'verified_at',
        'social_links', 'theme', 'welcome_message', 'visit_count',
    ];

    protected $casts = [
        'is_verified' => 'boolean',
        'verified_at' => 'datetime',
        'social_links' => 'array',
        'theme' => 'array',
    ];

    public function owner(): BelongsTo
    {
        return $this->belongsTo(User::class, 'owner_id');
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    public function pickupCity(): BelongsTo
    {
        return $this->belongsTo(City::class, 'pickup_city_id');
    }

    public function pickupNeighborhood(): BelongsTo
    {
        return $this->belongsTo(Neighborhood::class, 'pickup_neighborhood_id');
    }

    public function products(): HasMany
    {
        return $this->hasMany(Product::class);
    }

    public function employees(): HasMany
    {
        return $this->hasMany(ShopEmployee::class);
    }

    public function hours(): HasMany
    {
        return $this->hasMany(ShopHour::class);
    }

    public function settings(): HasOne
    {
        return $this->hasOne(ShopSetting::class);
    }

    public function orders(): HasMany
    {
        return $this->hasMany(Order::class);
    }

    public function isPubliclyVisible(): bool
    {
        return in_array($this->status, [self::STATUS_ACTIVE, self::STATUS_TEMPORARILY_CLOSED], true);
    }

    public function isOpenNow(): bool
    {
        if ($this->status === self::STATUS_SUSPENDED) {
            return false;
        }
        $day = now()->dayOfWeek; // 0 = dimanche … 6 = samedi
        $hour = $this->hours()->where('day_of_week', $day)->where('is_closed', false)->first();
        if (! $hour || ! $hour->opens_at || ! $hour->closes_at) {
            return true; // pas d'horaire défini = toujours ouvert
        }
        $now = now()->format('H:i:s');

        return $now >= $hour->opens_at->format('H:i:s') && $now <= $hour->closes_at->format('H:i:s');
    }
}
