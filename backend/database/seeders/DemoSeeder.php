<?php

namespace Database\Seeders;

use App\Modules\Couriers\Models\Courier;
use App\Modules\Couriers\Models\CourierAvailability;
use App\Modules\Administration\Models\Banner;
use App\Modules\Products\Models\Product;
use App\Modules\Shops\Models\Shop;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class DemoSeeder extends Seeder
{
    public function run(): void
    {
        if (Shop::where('slug', 'boutique-moda')->exists()) {
            return;
        }

        $merchantRole = \App\Modules\Users\Models\Role::where('slug', 'merchant')->value('id');

        $shops = [
            ['name' => 'Moda Togola', 'category' => 1, 'city' => 1, 'description' => 'Vêtements, chaussures et accessoires pour la journée.'],
            ['name' => 'Tech Lomé', 'category' => 2, 'city' => 1, 'description' => 'Électronique, accessoires et recharge.'],
            ['name' => 'Cuisine & Maison', 'category' => 3, 'city' => 2, 'description' => 'Ustensiles, déco et produits de cuisine.'],
        ];

        $ids = [];

        foreach ($shops as $index => $data) {
            $owner = User::factory()->create();
            if ($merchantRole) {
                $owner->roles()->attach((int) $merchantRole);
            }

            $shop = Shop::create([
                'owner_id' => $owner->id,
                'category_id' => $data['category'],
                'name' => $data['name'],
                'slug' => 'boutique-'.Str::slug($data['name']),
                'phone' => '+228900000'.($index + 1),
                'description' => $data['description'],
                'pickup_address' => 'Centre-ville, Lomé',
                'pickup_city_id' => $data['city'],
                'status' => Shop::STATUS_ACTIVE,
                'is_verified' => true,
                'verified_at' => now(),
                'visit_count' => 120 + $index * 37,
            ]);
            $ids[] = $shop->id;
        }

        $products = [
            ['shop' => 0, 'category' => 1, 'title' => 'T-shirt coton prestige', 'price' => 15000, 'stock' => 24, 'featured' => true],
            ['shop' => 0, 'category' => 1, 'title' => 'Sneakers sport', 'price' => 35000, 'stock' => 12, 'featured' => true],
            ['shop' => 1, 'category' => 2, 'title' => 'Écouteur Bluetooth', 'price' => 45000, 'stock' => 8, 'featured' => true],
            ['shop' => 1, 'category' => 2, 'title' => 'Chargeur rapide 65 W', 'price' => 25000, 'stock' => 18, 'featured' => false],
            ['shop' => 2, 'category' => 3, 'title' => 'Couteau de chef', 'price' => 20000, 'stock' => 15, 'featured' => true],
            ['shop' => 2, 'category' => 3, 'title' => 'Bol en céramique', 'price' => 8000, 'stock' => 30, 'featured' => false],
        ];

        foreach ($products as $index => $data) {
            Product::create([
                'shop_id' => $ids[$data['shop']],
                'category_id' => $data['category'],
                'title' => $data['title'],
                'description' => 'Article disponible chez notre boutique.',
                'price_xof' => $data['price'],
                'condition' => 'new',
                'package_size' => 'small',
                'status' => Product::STATUS_PUBLISHED,
                'is_featured' => $data['featured'],
                'stock' => $data['stock'],
                'stock_alert_threshold' => 5,
                'view_count' => 80 + $index * 23,
                'sold_count' => 12 + $index,
            ]);
        }

        Banner::create([
            'title' => 'La vente locale, livrée en confiance',
            'image_path' => null,
            'link' => '/catalogue',
            'position' => 'home_hero',
            'audience' => 'public',
            'is_active' => true,
            'position_order' => 1,
        ]);

        Banner::create([
            'title' => 'Livraison à Lomé et dans les zones périphériques',
            'image_path' => null,
            'link' => '/livreurs',
            'position' => 'home_hero',
            'audience' => 'public',
            'is_active' => true,
            'position_order' => 2,
        ]);

        $courierNames = ['Yao', 'Kofi', 'Awa'];
        foreach ($courierNames as $index => $name) {
            $user = User::factory()->create(['name' => $name]);
            $courier = Courier::create([
                'user_id' => $user->id,
                'status' => Courier::STATUS_ACTIVE,
                'vehicle_type' => 'moto',
                'plate_number' => 'TM-'.rand(1000, 9999),
                'rating_average' => 4.5 + $index * 0.1,
                'public_listing_consent' => true,
            ]);
            CourierAvailability::updateOrCreate(
                ['courier_id' => $courier->id],
                ['status' => 'online', 'latitude' => 6.13 + $index * 0.01, 'longitude' => 1.22, 'last_seen_at' => now()]
            );
        }
    }
}