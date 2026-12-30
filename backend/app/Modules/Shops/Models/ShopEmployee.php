<?php

namespace App\Modules\Shops\Models;

use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ShopEmployee extends Model
{
    protected $fillable = ['shop_id', 'user_id', 'position', 'permissions', 'status'];

    protected $casts = ['permissions' => 'array'];

    public function shop(): BelongsTo
    {
        return $this->belongsTo(Shop::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function can(string $permission): bool
    {
        return in_array($permission, $this->permissions ?? [], true);
    }
}
