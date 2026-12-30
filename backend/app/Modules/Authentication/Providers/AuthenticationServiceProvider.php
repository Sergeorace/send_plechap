<?php

namespace App\Modules\Authentication\Providers;

use App\Modules\Authentication\Services\LogSmsSender;
use App\Modules\Authentication\Services\SmsSender;
use Illuminate\Support\ServiceProvider;

class AuthenticationServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->bind(SmsSender::class, function () {
            return match (config('plechap.sms.driver', 'log')) {
                'log' => new LogSmsSender,
                default => new LogSmsSender, // TODO: adaptateurs opérateurs (Togocom/Orange/Moov)
            };
        });
    }

    public function boot(): void
    {
        $this->loadRoutesFrom(__DIR__.'/../Routes/api.php');
    }
}
