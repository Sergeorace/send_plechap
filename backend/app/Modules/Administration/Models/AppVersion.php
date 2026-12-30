<?php

namespace App\Modules\Administration\Models;

use Illuminate\Database\Eloquent\Model;

class AppVersion extends Model
{
    protected $fillable = ['platform', 'min_version', 'latest_version', 'store_url', 'force_update'];

    protected $casts = ['force_update' => 'boolean'];
}
