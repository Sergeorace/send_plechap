<?php

namespace App\Modules\Shops\Models;

use App\Models\User;
use App\Modules\Addresses\Models\City;
use App\Modules\Addresses\Models\Neighborhood;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class RelayPoint extends Model
{
    protected $fillable = [
        'name', 'address', 'city_id', 'neighborhood_id', 'latitude', 'longitude',
        'capacity', 'opening_hours', 'commission_xof', 'manager_id', 'status',
    ];

    protected $casts = ['opening_hours' => 'array'];

    public function city(): BelongsTo
    {
        return $this->belongsTo(City::class);
    }

    public function neighborhood(): BelongsTo
    {
        return $this->belongsTo(Neighborhood::class);
    }

    public function manager(): BelongsTo
    {
        return $this->belongsTo(User::class, 'manager_id');
    }
}
