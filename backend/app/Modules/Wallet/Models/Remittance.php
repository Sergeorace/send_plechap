<?php

namespace App\Modules\Wallet\Models;

use Illuminate\Database\Eloquent\Model;

class Remittance extends Model
{
    protected $fillable = [
        'reference', 'direction', 'payer_type', 'payer_id', 'payee_type',
        'payee_id', 'amount_xof', 'method', 'proof_path', 'status',
        'period', 'processed_at',
    ];

    protected $casts = [
        'amount_xof' => 'integer',
        'processed_at' => 'datetime',
    ];
}
