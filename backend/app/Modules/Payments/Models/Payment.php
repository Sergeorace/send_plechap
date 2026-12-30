<?php

namespace App\Modules\Payments\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\Relations\MorphTo;

class Payment extends Model
{
    public const STATUS_PENDING = 'pending';

    public const STATUS_PROCESSING = 'processing';

    public const STATUS_SUCCEEDED = 'succeeded';

    public const STATUS_FAILED = 'failed';

    public const STATUS_EXPIRED = 'expired';

    public const STATUS_REFUNDED = 'refunded';

    protected $fillable = [
        'reference', 'provider', 'provider_reference', 'payable_type',
        'payable_id', 'amount_xof', 'currency', 'status', 'idempotency_key',
        'payload', 'initiated_at', 'confirmed_at',
    ];

    protected $casts = [
        'payload' => 'array',
        'amount_xof' => 'integer',
        'initiated_at' => 'datetime',
        'confirmed_at' => 'datetime',
    ];

    public function payable(): MorphTo
    {
        return $this->morphTo();
    }

    public function escrow(): HasOne
    {
        return $this->hasOne(Escrow::class);
    }
}
