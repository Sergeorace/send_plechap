<?php

namespace App\Providers;

use App\Models\User;
use App\Modules\Deliveries\Models\Delivery;
use App\Modules\Products\Models\Product;
use App\Modules\Reviews\Models\Review;
use App\Modules\Shops\Models\Shop;
use Illuminate\Database\Eloquent\Relations\Relation;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        Relation::morphMap([
            'user' => User::class,
            'shop' => Shop::class,
            'product' => Product::class,
            'review' => Review::class,
            'delivery' => Delivery::class,
        ]);

        // Charge automatiquement les routes de chaque module
        // (app/Modules/<Module>/Routes/api.php).
        foreach (glob(app_path('Modules/*/Routes/api.php')) ?: [] as $routeFile) {
            $this->loadRoutesFrom($routeFile);
        }
    }
}
