<?php

namespace App\Modules\Wallet\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class WalletTransaction extends Model
{
    // Journal immuable : aucune modification/suppression (RF-PAI-10).
    protected $fillable = [
        'wallet_id', 'type', 'category', 'amount_xof', 'balance_after_xof',
        'reference_type', 'reference_id', 'description', 'idempotency_key',
    ];

    protected $casts = [
        'amount_xof' => 'integer',
        'balance_after_xof' => 'integer',
    ];

    public function wallet(): BelongsTo
    {
        return $this->belongsTo(Wallet::class);
    }
}
