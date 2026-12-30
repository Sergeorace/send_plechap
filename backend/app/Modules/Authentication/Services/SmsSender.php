<?php

namespace App\Modules\Authentication\Services;

interface SmsSender
{
    /** Envoie un SMS texte à un numéro (format international, ex. +228...). */
    public function send(string $phone, string $message): void;
}
