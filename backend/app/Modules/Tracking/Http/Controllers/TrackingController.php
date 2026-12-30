<?php

namespace App\Modules\Tracking\Http\Controllers;

use App\Modules\Deliveries\Models\Delivery;
use App\Modules\Deliveries\Models\DeliveryStatusHistory;
use App\Shared\Http\Controllers\ApiController;
use Illuminate\Http\JsonResponse;

class TrackingController extends ApiController
{
    /**
     * GET /track/{code} — suivi public par code, sans compte (RF-VIT-08, RF-SUI).
     * Accepte le numéro de suivi complet ou le code court.
     */
    public function show(string $code): JsonResponse
    {
        $delivery = Delivery::with(['statusHistories' => fn ($q) => $q->limit(50), 'courier.user', 'shop'])
            ->where(function ($q) use ($code) {
                $q->where('tracking_number', $code)->orWhere('short_code', $code);
            })
            ->firstOrFail();

        // Identité publique contrôlée du livreur : jamais de téléphone ni GPS exact (RF-VIT-07).
        $courier = $delivery->courier;

        // Position du livreur : uniquement pendant la mission (SUI-02/04) —
        // masquée avant attribution et après clôture (vie privée, LVR-12).
        $lastPosition = $delivery->isActive() && $delivery->courier_id
            ? $delivery->gpsPositions()->latest('recorded_at')->first()
            : null;

        return $this->ok([
            'tracking_number' => $delivery->tracking_number,
            'status' => $delivery->status,
            'type' => $delivery->type,
            'delivery_slot' => $delivery->delivery_slot,
            'scheduled_at' => $delivery->scheduled_at?->toIso8601String(),
            'picked_up_at' => $delivery->picked_up_at?->toIso8601String(),
            'delivered_at' => $delivery->delivered_at?->toIso8601String(),
            'shop' => $delivery->shop ? [
                'name' => $delivery->shop->name,
                'slug' => $delivery->shop->slug,
            ] : null,
            'courier' => $courier ? [
                'first_name' => explode(' ', $courier->user->name)[0] ?? null,
                'vehicle_type' => $courier->vehicle_type,
                'rating_average' => $courier->rating_average,
            ] : null,
            'position' => $lastPosition ? [
                'latitude' => $lastPosition->latitude,
                'longitude' => $lastPosition->longitude,
                'recorded_at' => $lastPosition->recorded_at->toIso8601String(),
                'age_seconds' => $lastPosition->recorded_at->diffInSeconds(now()),
                // Fraîcheur : position considérée « en direct » si < 30 s (SUI-03).
                'fresh' => $lastPosition->recorded_at->diffInSeconds(now()) <= 30,
            ] : null,
            'cod' => $delivery->cod_amount_xof ? [
                'amount_xof' => $delivery->cod_amount_xof,
                'method' => $delivery->cod_method,
            ] : null,
            'timeline' => $delivery->statusHistories->map(fn (DeliveryStatusHistory $h) => [
                'status' => $h->status,
                'at' => $h->created_at->toIso8601String(),
                'note' => $h->note,
            ])->values(),
        ]);
    }
}
