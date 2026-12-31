<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

// Offres de course : expiration et vagues d'attribution (LIV-05/06).
Schedule::command('deliveries:process-offers')->everyMinute()->withoutOverlapping();

// Abonnements : renouvellements, fins d'essai, grâce 7 j (ABO-04/06).
Schedule::command('subscriptions:process')->daily()->withoutOverlapping();
