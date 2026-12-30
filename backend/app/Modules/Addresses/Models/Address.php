<?php

namespace App\Modules\Addresses\Models;

use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Address extends Model
{
    protected $fillable = [
        'user_id', 'label', 'city_id', 'neighborhood_id', 'landmark', 'details',
        'latitude', 'longitude', 'place_code', 'position_confirmed',
        'voice_note_path', 'facade_photo_path', 'is_default',
    ];

    protected $casts = [
        'position_confirmed' => 'boolean',
        'is_default' => 'boolean',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function city(): BelongsTo
    {
        return $this->belongsTo(City::class);
    }

    public function neighborhood(): BelongsTo
    {
        return $this->belongsTo(Neighborhood::class);
    }

    public function isComplete(): bool
    {
        return $this->city_id !== null
            && $this->neighborhood_id !== null
            && $this->position_confirmed
            && $this->latitude !== null;
    }
}
