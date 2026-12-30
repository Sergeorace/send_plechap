<?php

namespace App\Modules\Subscriptions\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class SubscriptionPlan extends Model
{
    protected $fillable = [
        'audience', 'name', 'slug', 'price_xof', 'billing_period',
        'commission_rate', 'trial_days', 'benefits', 'limits',
        'is_free_tier', 'is_active', 'position',
    ];

    protected $casts = [
        'price_xof' => 'integer',
        'commission_rate' => 'float',
        'benefits' => 'array',
        'limits' => 'array',
        'is_free_tier' => 'boolean',
        'is_active' => 'boolean',
    ];

    public function subscriptions(): HasMany
    {
        return $this->hasMany(Subscription::class, 'plan_id');
    }
}
