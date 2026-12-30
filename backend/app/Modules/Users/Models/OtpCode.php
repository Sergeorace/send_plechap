<?php

namespace App\Modules\Users\Models;

use Illuminate\Database\Eloquent\Model;

class OtpCode extends Model
{
    protected $fillable = [
        'phone', 'purpose', 'code_hash', 'attempts', 'max_attempts',
        'expires_at', 'verified_at', 'ip_address',
    ];

    protected $casts = [
        'expires_at' => 'datetime',
        'verified_at' => 'datetime',
    ];

    public function isValid(): bool
    {
        return $this->verified_at === null
            && $this->expires_at->isFuture()
            && $this->attempts < $this->max_attempts;
    }

    public function isExpired(): bool
    {
        return $this->expires_at->isPast();
    }
}
