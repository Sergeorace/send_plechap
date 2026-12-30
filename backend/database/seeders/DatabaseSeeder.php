<?php

namespace Database\Seeders;

use App\Models\User;
use App\Modules\Products\Models\Category;
use App\Modules\Users\Models\Role;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $this->call([
            RolesAndPermissionsSeeder::class,
            GeoSeeder::class,
            SubscriptionPlansSeeder::class,
            LedgerAccountsSeeder::class,
            ContentSeeder::class,
        ]);

        // Compte admin de démonstration (à changer en production).
        $adminRole = Role::where('slug', 'admin')->first();
        $admin = User::updateOrCreate(
            ['phone' => '+22890000000'],
            [
                'name' => 'Administrateur',
                'password' => Hash::make('Admin@12345'),
                'status' => 'active',
            ]
        );
        $admin->roles()->syncWithoutDetaching([$adminRole->id]);

        // Catégories racines.
        $categories = ['Mode', 'Électronique', 'Maison & Cuisine', 'Alimentation',
            'Beauté & Santé', 'Sport & Loisirs', 'Auto & Moto', 'Autre'];
        foreach ($categories as $i => $name) {
            Category::updateOrCreate(
                ['slug' => Str::slug($name)],
                ['name' => $name, 'position' => $i + 1, 'is_active' => true]
            );
        }
    }
}
