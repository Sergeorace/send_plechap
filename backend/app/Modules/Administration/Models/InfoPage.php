<?php

namespace App\Modules\Administration\Models;

use Illuminate\Database\Eloquent\Model;

class InfoPage extends Model
{
    protected $fillable = ['slug', 'title', 'content', 'type', 'locale', 'audience', 'is_published'];

    protected $casts = ['is_published' => 'boolean'];
}
