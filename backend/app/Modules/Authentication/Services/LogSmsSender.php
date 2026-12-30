<?php

namespace App\Modules\Authentication\Services;

use Illuminate\Support\Facades\Log;

/**
 * Expéditeur SMS de développement : écrit le message dans les logs.
 * Remplacer par un adaptateur opérateur (Togocom/Orange/Moov) en production.
 */
class LogSmsSender implements SmsSender
{
    public function send(string $phone, string $message): void
    {
        Log::channel('stack')->info('SMS', ['to' => $phone, 'body' => $message]);
    }
}
