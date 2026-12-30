<?php

namespace App\Modules\Shops\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ShopHour extends Model
{
    protected $fillable = ['shop_id', 'day_of_week', 'opens_at', 'closes_at', 'is_closed'];

    protected $casts = [
        'is_closed' => 'boolean',
        'opens_at' => 'datetime:H:i',
        'closes_at' => 'datetime:H:i',
    ];

    public function shop(): BelongsTo
    {
        return $this->belongsTo(Shop::class);
    }
}
