<?php

namespace App\Modules\Subscriptions\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SubscriptionInvoice extends Model
{
    protected $fillable = [
        'subscription_id', 'reference', 'amount_xof', 'currency', 'status',
        'period_start', 'period_end', 'pdf_path', 'paid_at',
    ];

    protected $casts = [
        'amount_xof' => 'integer',
        'paid_at' => 'datetime',
    ];

    public function subscription(): BelongsTo
    {
        return $this->belongsTo(Subscription::class);
    }
}
