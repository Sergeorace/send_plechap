<?php

namespace Database\Seeders;

use App\Modules\Subscriptions\Models\SubscriptionPlan;
use Illuminate\Database\Seeder;

class SubscriptionPlansSeeder extends Seeder
{
    public function run(): void
    {
        $plans = [
            // Commerçants (RF-ABO-01/02)
            ['audience' => 'merchant', 'name' => 'Découverte', 'slug' => 'decouverte',
                'price_xof' => 0, 'commission_rate' => 12.00, 'trial_days' => 0,
                'is_free_tier' => true, 'position' => 1,
                'benefits' => ['Vitrine publique', 'Commandes illimitées'],
                'limits' => ['products' => 20, 'employees' => 1]],
            ['audience' => 'merchant', 'name' => 'Essentiel', 'slug' => 'essentiel',
                'price_xof' => 3000, 'commission_rate' => 8.00, 'trial_days' => 30,
                'is_free_tier' => false, 'position' => 2,
                'benefits' => ['Tout Découverte', 'Statistiques avancées', 'Codes promo'],
                'limits' => ['products' => 100, 'employees' => 3]],
            ['audience' => 'merchant', 'name' => 'Pro', 'slug' => 'pro',
                'price_xof' => 7500, 'commission_rate' => 5.00, 'trial_days' => 30,
                'is_free_tier' => false, 'position' => 3,
                'benefits' => ['Tout Essentiel', 'Multi-boutiques', 'Livreurs privés', 'Badge pro'],
                'limits' => ['products' => null, 'employees' => 10]],
            // Livreurs
            ['audience' => 'courier', 'name' => 'Standard', 'slug' => 'standard',
                'price_xof' => 0, 'commission_rate' => 15.00, 'trial_days' => 0,
                'is_free_tier' => true, 'position' => 1,
                'benefits' => ['Courses standard', 'Portefeuille'],
                'limits' => []],
            ['audience' => 'courier', 'name' => 'Pass', 'slug' => 'pass',
                'price_xof' => 2000, 'commission_rate' => 10.00, 'trial_days' => 30,
                'is_free_tier' => false, 'position' => 2,
                'benefits' => ['Priorité attribution', 'Courses express', 'Stats'],
                'limits' => []],
            ['audience' => 'courier', 'name' => 'Pro', 'slug' => 'pro',
                'price_xof' => 5000, 'commission_rate' => 7.00, 'trial_days' => 30,
                'is_free_tier' => false, 'position' => 3,
                'benefits' => ['Tout Pass', 'Primes', 'Multi-zones'],
                'limits' => []],
        ];

        foreach ($plans as $data) {
            SubscriptionPlan::updateOrCreate(
                ['audience' => $data['audience'], 'slug' => $data['slug']],
                $data
            );
        }
    }
}
