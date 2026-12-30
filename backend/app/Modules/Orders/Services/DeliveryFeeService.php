<?php

namespace App\Modules\Orders\Services;

use App\Modules\Addresses\Models\Address;
use App\Modules\Addresses\Models\DeliveryTariff;
use App\Modules\Addresses\Models\Zone;
use App\Modules\Shops\Models\Shop;
use Illuminate\Database\Eloquent\Builder;

/**
 * Calcul des frais de livraison (CMD-04, ADR-05).
 * Zone résolue par distance centre/rayon, tarif boutique prioritaire sur tarif global.
 */
class DeliveryFeeService
{
    /**
     * @return array{zone: ?Zone, tariff: ?DeliveryTariff, fee_xof: int, fee_payer: string, free_threshold_xof: ?int}
     */
    public function quote(Address $address, Shop $shop, string $method = 'standard', int $subtotalXof = 0): array
    {
        $zone = $this->resolveZone($address);
        $tariff = $this->resolveTariff($zone, $shop, $method);

        $feePayer = $tariff?->fee_payer
            ?? $shop->settings?->delivery_fee_payer
            ?? 'customer';

        $threshold = $tariff?->free_delivery_threshold_xof
            ?? $shop->settings?->free_delivery_threshold_xof;

        $fee = 0;
        if ($feePayer !== 'merchant') {
            $fee = ($threshold !== null && $subtotalXof >= $threshold)
                ? 0
                : (int) ($tariff?->fee_xof ?? config('plechap.delivery.default_fee_xof', 1000));
        }

        return [
            'zone' => $zone,
            'tariff' => $tariff,
            'fee_xof' => $fee,
            'fee_payer' => $feePayer,
            'free_threshold_xof' => $threshold,
        ];
    }

    /** Zone dont le centre est le plus proche et dans le rayon ; sinon zone la plus proche de la ville. */
    public function resolveZone(Address $address): ?Zone
    {
        $zones = Zone::where('is_active', true)
            ->when($address->city_id, fn (Builder $q) => $q->where('city_id', $address->city_id))
            ->whereNotNull('center_latitude')
            ->get();

        if ($zones->isEmpty()) {
            return null;
        }

        if ($address->latitude !== null && $address->longitude !== null) {
            $best = null;
            $bestDistance = PHP_FLOAT_MAX;
            foreach ($zones as $zone) {
                $distance = $this->haversineMeters(
                    (float) $address->latitude, (float) $address->longitude,
                    (float) $zone->center_latitude, (float) $zone->center_longitude
                );
                $inRadius = $zone->radius_meters === null || $distance <= $zone->radius_meters;
                if ($inRadius && $distance < $bestDistance) {
                    $best = $zone;
                    $bestDistance = $distance;
                }
            }
            if ($best) {
                return $best;
            }

            // Hors de toute zone : zone la plus proche quand même (tarif le plus proche).
            foreach ($zones as $zone) {
                $distance = $this->haversineMeters(
                    (float) $address->latitude, (float) $address->longitude,
                    (float) $zone->center_latitude, (float) $zone->center_longitude
                );
                if ($distance < $bestDistance) {
                    $best = $zone;
                    $bestDistance = $distance;
                }
            }

            return $best;
        }

        // Pas de coordonnées : première zone active de la ville.
        return $zones->sortBy('id')->first();
    }

    private function resolveTariff(?Zone $zone, Shop $shop, string $method): ?DeliveryTariff
    {
        $base = DeliveryTariff::where('is_active', true)->where('method', $method);

        // 1. Tarif spécifique boutique + zone
        if ($zone) {
            $tariff = (clone $base)->where('zone_id', $zone->id)
                ->where('shop_id', $shop->id)->first()
                ?? (clone $base)->where('zone_id', $zone->id)
                    ->whereNull('shop_id')->first();
            if ($tariff) {
                return $tariff;
            }
        }

        // 2. Tarif boutique sans contrainte de zone, puis global.
        return (clone $base)->where('shop_id', $shop->id)->first()
            ?? (clone $base)->whereNull('shop_id')->first();
    }

    private function haversineMeters(float $lat1, float $lng1, float $lat2, float $lng2): float
    {
        $earthRadius = 6371000;
        $dLat = deg2rad($lat2 - $lat1);
        $dLng = deg2rad($lng2 - $lng1);
        $a = sin($dLat / 2) ** 2
            + cos(deg2rad($lat1)) * cos(deg2rad($lat2)) * sin($dLng / 2) ** 2;

        return $earthRadius * 2 * atan2(sqrt($a), sqrt(1 - $a));
    }
}
