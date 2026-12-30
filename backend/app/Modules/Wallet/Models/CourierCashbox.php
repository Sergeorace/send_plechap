<?php

namespace App\Modules\Wallet\Models;

use App\Modules\Couriers\Models\Courier;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CourierCashbox extends Model
{
    protected $fillable = ['courier_id', 'cash_held_xof', 'amount_to_remit_xof', 'ceiling_xof'];

    protected $casts = [
        'cash_held_xof' => 'integer',
        'amount_to_remit_xof' => 'integer',
        'ceiling_xof' => 'integer',
    ];

    public function courier(): BelongsTo
    {
        return $this->belongsTo(Courier::class);
    }

    /** Au-delà du plafond, le reversement est obligatoire avant nouvelle course (RF-PAI-05). */
    public function isAboveCeiling(): bool
    {
        return $this->cash_held_xof >= $this->ceiling_xof;
    }
}
