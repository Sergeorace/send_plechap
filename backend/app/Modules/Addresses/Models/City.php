<?php

namespace App\Modules\Addresses\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class City extends Model
{
    protected $fillable = ['name', 'slug', 'region', 'latitude', 'longitude', 'is_active', 'position'];

    protected $casts = ['is_active' => 'boolean', 'position' => 'integer'];

    public function neighborhoods(): HasMany
    {
        return $this->hasMany(Neighborhood::class);
    }

    public function zones(): HasMany
    {
        return $this->hasMany(Zone::class);
    }
}
