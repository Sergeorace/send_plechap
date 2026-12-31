<?php

namespace App\Modules\Subscriptions\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\MorphTo;

class Subscription extends Model
{
    public const STATUS_TRIALING = 'trialing';

    public const STATUS_ACTIVE = 'active';

    public const STATUS_PAST_DUE = 'past_due';

    public const STATUS_GRACE_PERIOD = 'grace_period';

    public const STATUS_CANCELLED = 'cancelled';

    public const STATUS_EXPIRED = 'expired';

    protected $fillable = [
        'subscriber_type', 'subscriber_id', 'plan_id', 'pending_plan_id', 'status', 'started_at',
        'trial_ends_at', 'current_period_ends_at', 'grace_ends_at',
        'cancel_at_period_end', 'auto_renew', 'wallet_debit_consent',
        'launch_code',
    ];

    protected $casts = [
        'started_at' => 'datetime',
        'trial_ends_at' => 'datetime',
        'current_period_ends_at' => 'datetime',
        'grace_ends_at' => 'datetime',
        'auto_renew' => 'boolean',
        'wallet_debit_consent' => 'boolean',
    ];

    public function plan(): BelongsTo
    {
        return $this->belongsTo(SubscriptionPlan::class, 'plan_id');
    }

    public function subscriber(): MorphTo
    {
        return $this->morphTo();
    }

    public function invoices(): HasMany
    {
        return $this->hasMany(SubscriptionInvoice::class);
    }

    public function isActive(): bool
    {
        return in_array($this->status, [
            self::STATUS_TRIALING, self::STATUS_ACTIVE, self::STATUS_PAST_DUE, self::STATUS_GRACE_PERIOD,
        ], true);
    }

    public function effectiveCommissionRate(): float
    {
        return (float) ($this->plan?->commission_rate ?? 0);
    }
}
