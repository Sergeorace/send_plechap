<?php

namespace Database\Seeders;

use App\Modules\Subscriptions\Models\SubscriptionPlan;
use Illuminate\Database\Seeder;

class SubscriptionPlansSeeder extends Seeder
{
    public function run(): void
    {
        $plans = [
            // Commerçants — commission croissante avec l'offre (ABO-01/02).
            ['audience' => 'merchant', 'name' => 'Gratuit', 'slug' => 'free', 'price_xof' => 0,
                'commission_rate' => 12, 'trial_days' => 0, 'is_free_tier' => true, 'position' => 0,
                'benefits' => ['Boutique en ligne', '5 articles'],
                'limits' => ['max_products' => 5, 'max_employees' => 0, 'max_shops' => 1]],
            ['audience' => 'merchant', 'name' => 'Découverte', 'slug' => 'decouverte', 'price_xof' => 1500,
                'commission_rate' => 8, 'trial_days' => 30, 'position' => 1,
                'benefits' => ['20 articles', 'Statistiques de base'],
                'limits' => ['max_products' => 20, 'max_employees' => 1, 'max_shops' => 1]],
            ['audience' => 'merchant', 'name' => 'Essentiel', 'slug' => 'essentiel', 'price_xof' => 3500,
                'commission_rate' => 5, 'trial_days' => 30, 'position' => 2,
                'benefits' => ['100 articles', '2 employés', 'Statistiques avancées'],
                'limits' => ['max_products' => 100, 'max_employees' => 2, 'max_shops' => 1]],
            ['audience' => 'merchant', 'name' => 'Pro', 'slug' => 'pro', 'price_xof' => 8000,
                'commission_rate' => 3, 'trial_days' => 30, 'position' => 3,
                'benefits' => ['Articles illimités', '5 employés', 'Multi-boutiques', 'Support prioritaire'],
                'limits' => ['max_products' => 10000, 'max_employees' => 5, 'max_shops' => 5]],

            // Livreurs — accès libre sans abonnement, commission majorée (ABO-02).
            ['audience' => 'courier', 'name' => 'Accès libre', 'slug' => 'free', 'price_xof' => 0,
                'commission_rate' => 15, 'trial_days' => 0, 'is_free_tier' => true, 'position' => 0,
                'benefits' => ['Courses standard', 'Commission 15 %'], 'limits' => null],
            ['audience' => 'courier', 'name' => 'Standard', 'slug' => 'standard', 'price_xof' => 2000,
                'commission_rate' => 10, 'trial_days' => 30, 'position' => 1,
                'benefits' => ['Courses prioritaires', 'Commission 10 %'], 'limits' => null],
            ['audience' => 'courier', 'name' => 'Pass', 'slug' => 'pass', 'price_xof' => 4000,
                'commission_rate' => 7, 'trial_days' => 30, 'position' => 2,
                'benefits' => ['Courses express en priorité', 'Commission 7 %', 'Caisse augmentée'], 'limits' => null],
            ['audience' => 'courier', 'name' => 'Pro', 'slug' => 'pro', 'price_xof' => 7000,
                'commission_rate' => 5, 'trial_days' => 30, 'position' => 3,
                'benefits' => ['Toutes les courses', 'Commission 5 %', 'Bonus de performance'], 'limits' => null],
        ];

        foreach ($plans as $plan) {
            SubscriptionPlan::updateOrCreate(
                ['audience' => $plan['audience'], 'slug' => $plan['slug']],
                $plan + ['is_active' => true]
            );
        }
    }
}
