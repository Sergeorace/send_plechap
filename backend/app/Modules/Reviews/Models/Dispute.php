<?php

namespace App\Modules\Reviews\Models;

use App\Models\User;
use App\Modules\Deliveries\Models\Delivery;
use App\Modules\Orders\Models\Order;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Dispute extends Model
{
    protected $fillable = [
        'reference', 'order_id', 'delivery_id', 'opened_by', 'opened_by_type',
        'reason', 'description', 'status', 'resolution', 'refund_amount_xof',
        'compensation_xof', 'decision', 'arbitrator_id', 'decided_at', 'sla_due_at',
    ];

    protected $casts = [
        'refund_amount_xof' => 'integer',
        'compensation_xof' => 'integer',
        'decided_at' => 'datetime',
        'sla_due_at' => 'datetime',
    ];

    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }

    public function delivery(): BelongsTo
    {
        return $this->belongsTo(Delivery::class);
    }

    public function opener(): BelongsTo
    {
        return $this->belongsTo(User::class, 'opened_by');
    }

    public function arbitrator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'arbitrator_id');
    }

    public function evidences(): HasMany
    {
        return $this->hasMany(DisputeEvidence::class);
    }
}
