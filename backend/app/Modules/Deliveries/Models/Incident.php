<?php

namespace App\Modules\Deliveries\Models;

use App\Models\User;
use App\Modules\Orders\Models\Order;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Incident extends Model
{
    public const TYPE_CLIENT_UNREACHABLE = 'client_unreachable';

    public const TYPE_ADDRESS_NOT_FOUND = 'address_not_found';

    public const TYPE_CLIENT_ABSENT = 'client_absent';

    public const TYPE_PARCEL_REFUSED = 'parcel_refused';

    public const TYPE_PARCEL_DAMAGED = 'parcel_damaged';

    public const TYPE_PAYMENT_REFUSED = 'payment_refused';

    public const TYPE_SECURITY = 'security_incident';

    public const TYPE_SOS = 'sos';

    public const TYPE_OTHER = 'other';

    protected $fillable = [
        'delivery_id', 'order_id', 'reported_by', 'type', 'description',
        'photos', 'contact_attempts', 'status', 'resolution',
        'resolved_by', 'resolved_at',
    ];

    protected $casts = [
        'photos' => 'array',
        'contact_attempts' => 'array',
        'resolved_at' => 'datetime',
    ];

    public function delivery(): BelongsTo
    {
        return $this->belongsTo(Delivery::class);
    }

    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }

    public function reporter(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reported_by');
    }

    public function resolver(): BelongsTo
    {
        return $this->belongsTo(User::class, 'resolved_by');
    }
}
