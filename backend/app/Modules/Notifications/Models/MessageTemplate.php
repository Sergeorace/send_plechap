<?php

namespace App\Modules\Notifications\Models;

use Illuminate\Database\Eloquent\Model;

class MessageTemplate extends Model
{
    protected $fillable = ['key', 'channel', 'locale', 'subject', 'body', 'is_active'];

    protected $casts = ['is_active' => 'boolean'];

    public function render(array $vars): string
    {
        $body = $this->body;
        foreach ($vars as $key => $value) {
            $body = str_replace('{'.$key.'}', (string) $value, $body);
        }

        return $body;
    }
}
