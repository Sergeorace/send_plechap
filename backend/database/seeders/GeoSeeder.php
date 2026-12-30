<?php

namespace Database\Seeders;

use App\Modules\Addresses\Models\City;
use App\Modules\Addresses\Models\DeliveryTariff;
use App\Modules\Addresses\Models\Landmark;
use App\Modules\Addresses\Models\Neighborhood;
use App\Modules\Addresses\Models\Zone;
use Illuminate\Database\Seeder;

class GeoSeeder extends Seeder
{
    public function run(): void
    {
        // Villes du Togo (liste administrable — ne pas limiter à Lomé).
        $citiesData = [
            ['name' => 'Lomé', 'slug' => 'lome', 'region' => 'Maritime', 'latitude' => 6.12557, 'longitude' => 1.22532, 'position' => 1],
            ['name' => 'Kara', 'slug' => 'kara', 'region' => 'Kara', 'latitude' => 9.5517, 'longitude' => 1.1856, 'position' => 2],
            ['name' => 'Sokodé', 'slug' => 'sokode', 'region' => 'Centrale', 'latitude' => 8.9887, 'longitude' => 1.1133, 'position' => 3],
            ['name' => 'Atakpamé', 'slug' => 'atakpame', 'region' => 'Plateaux', 'latitude' => 7.5333, 'longitude' => 1.1333, 'position' => 4],
            ['name' => 'Dapaong', 'slug' => 'dapaong', 'region' => 'Savanes', 'latitude' => 10.3000, 'longitude' => 0.1500, 'position' => 5],
            ['name' => 'Kpagouda', 'slug' => 'kpagouda', 'region' => 'Plateaux', 'latitude' => 6.9917, 'longitude' => 1.1333, 'position' => 6],
        ];

        $cities = [];
        foreach ($citiesData as $data) {
            $cities[$data['slug']] = City::updateOrCreate(['slug' => $data['slug']], $data);
        }

        // Quartiers de Lomé (et environs).
        $lome = $cities['lome'];
        $neighborhoods = [
            ['name' => 'Tokoin', 'slug' => 'tokoin', 'latitude' => 6.1478, 'longitude' => 1.2260],
            ['name' => 'Bè', 'slug' => 'be', 'latitude' => 6.1410, 'longitude' => 1.2340],
            ['name' => 'Adidogomé', 'slug' => 'adidogome', 'latitude' => 6.2400, 'longitude' => 1.2700],
            ['name' => 'Cacavéli', 'slug' => 'cacaveli', 'latitude' => 6.1100, 'longitude' => 1.2100],
            ['name' => 'Grand Marché', 'slug' => 'grand-marche', 'latitude' => 6.1325, 'longitude' => 1.2250],
            ['name' => 'Bè-Kpota', 'slug' => 'be-kpota', 'latitude' => 6.3600, 'longitude' => 1.2900],
            ['name' => 'Agoè', 'slug' => 'agoe', 'latitude' => 6.2900, 'longitude' => 1.2600],
            ['name' => 'Sokou', 'slug' => 'sokou', 'latitude' => 6.0800, 'longitude' => 1.1900],
            ['name' => 'Avenue du 24 Janvier', 'slug' => 'avenue-du-24-janvier', 'latitude' => 6.1500, 'longitude' => 1.2400],
            ['name' => 'Dadjè', 'slug' => 'dadje', 'latitude' => 6.1700, 'longitude' => 1.2500],
            ['name' => 'Ouaggadjè', 'slug' => 'ouaggadje', 'latitude' => 6.2000, 'longitude' => 1.2550],
            ['name' => 'Hanoukopé', 'slug' => 'hanoukope', 'latitude' => 6.3300, 'longitude' => 1.3000],
        ];
        foreach ($neighborhoods as $i => $data) {
            Neighborhood::updateOrCreate(
                ['city_id' => $lome->id, 'slug' => $data['slug']],
                $data + ['city_id' => $lome->id, 'position' => $i + 1]
            );
        }

        // Repères connus de Lomé.
        $landmarks = [
            ['name' => 'Grand Marché de Lomé', 'type' => 'market', 'latitude' => 6.1325, 'longitude' => 1.2250],
            ['name' => 'Avenue du 24 Janvier', 'type' => 'street', 'latitude' => 6.1500, 'longitude' => 1.2400],
            ['name' => 'Palais des Congrès', 'type' => 'landmark', 'latitude' => 6.1720, 'longitude' => 1.2310],
            ['name' => 'Hôpital Campus', 'type' => 'hospital', 'latitude' => 6.1630, 'longitude' => 1.2350],
            ['name' => 'Gare Routière de Lomé', 'type' => 'station', 'latitude' => 6.1860, 'longitude' => 1.2280],
            ['name' => 'Église Sacré-Cœur', 'type' => 'church', 'latitude' => 6.1580, 'longitude' => 1.2100],
            ['name' => 'Plage de Lomé (Boulevard du Mono)', 'type' => 'landmark', 'latitude' => 6.1050, 'longitude' => 1.2200],
            ['name' => 'Marché de Bè', 'type' => 'market', 'latitude' => 6.1410, 'longitude' => 1.2340],
        ];
        foreach ($landmarks as $lm) {
            Landmark::firstOrCreate(
                ['name' => $lm['name']],
                $lm + ['city_id' => $lome->id]
            );
        }

        // Zones de livraison de Lomé + tarifs.
        $zones = [
            ['name' => 'Centre-ville', 'slug' => 'centre-ville', 'center_latitude' => 6.1400, 'center_longitude' => 1.2300, 'radius_meters' => 2500],
            ['name' => 'Bè et environs', 'slug' => 'be-envions', 'center_latitude' => 6.2000, 'center_longitude' => 1.2600, 'radius_meters' => 4000],
            ['name' => 'Adidogomé', 'slug' => 'adidogome', 'center_latitude' => 6.2400, 'center_longitude' => 1.2700, 'radius_meters' => 3000],
            ['name' => 'Sokou et ouest', 'slug' => 'sokou-ouest', 'center_latitude' => 6.0800, 'center_longitude' => 1.1900, 'radius_meters' => 3500],
            ['name' => 'Kpagouda et nord', 'slug' => 'kpagouda-nord', 'center_latitude' => 7.1000, 'center_longitude' => 1.1500, 'radius_meters' => 5000],
        ];
        $tariffs = [
            'centre-ville' => [500, 800],
            'be-envions' => [700, 1000],
            'adidogome' => [800, 1200],
            'sokou-ouest' => [900, 1300],
            'kpagouda-nord' => [1500, 2000],
        ];
        foreach ($zones as $z) {
            $zone = Zone::updateOrCreate(['slug' => $z['slug']], $z + ['city_id' => $lome->id]);
            [$standard, $express] = $tariffs[$z['slug']] ?? [1000, 1500];
            DeliveryTariff::updateOrCreate(
                ['zone_id' => $zone->id, 'shop_id' => null, 'method' => 'standard'],
                ['fee_xof' => $standard, 'fee_payer' => 'customer', 'is_active' => true]
            );
            DeliveryTariff::updateOrCreate(
                ['zone_id' => $zone->id, 'shop_id' => null, 'method' => 'express'],
                ['fee_xof' => $express, 'fee_payer' => 'customer', 'is_active' => true]
            );
        }
    }
}
