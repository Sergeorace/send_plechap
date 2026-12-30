<?php

namespace App\Modules\Payments\Models;

use App\Modules\Orders\Models\Order;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Escrow extends Model
{
    public const STATUS_HELD = 'held';

    public const STATUS_RELEASED = 'released';

    public const STATUS_REFUNDED = 'refunded';

    public const STATUS_DISPUTED = 'disputed';

    protected $fillable = [
        'payment_id', 'order_id', 'amount_xof', 'status',
        'release_after', 'released_at', 'release_reason',
    ];

    protected $casts = [
        'amount_xof' => 'integer',
        'release_after' => 'datetime',
        'released_at' => 'datetime',
    ];

    public function payment(): BelongsTo
    {
        return $this->belongsTo(Payment::class);
    }

    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }
}
