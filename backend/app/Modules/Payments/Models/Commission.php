<?php

namespace App\Modules\Payments\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\MorphTo;

class Commission extends Model
{
    protected $fillable = [
        'commissionable_type', 'commissionable_id', 'beneficiary_type',
        'beneficiary_id', 'base_xof', 'rate_percent', 'amount_xof', 'status',
    ];

    protected $casts = [
        'base_xof' => 'integer',
        'amount_xof' => 'integer',
        'rate_percent' => 'float',
    ];

    public function commissionable(): MorphTo
    {
        return $this->morphTo();
    }
}
