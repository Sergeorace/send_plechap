<?php

namespace App\Modules\Couriers\Http\Controllers;

use App\Modules\Couriers\Models\Courier;
use App\Shared\Http\Controllers\ApiController;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class PublicCourierController extends ApiController
{
    /**
     * GET /couriers/available — annuaire des livreurs en ligne.
     * Jamais de téléphone ni de position exacte (RF-VIT-06/07) ;
     * affichage soumis au consentement `public_listing_consent`.
     */
    public function index(Request $request): JsonResponse
    {
        $data = $request->validate([
            'zone' => ['sometimes', 'string'],
            'per_page' => ['sometimes', 'integer', 'min:1', 'max:50'],
        ]);

        $couriers = Courier::where('status', Courier::STATUS_ACTIVE)
            ->where('public_listing_consent', true)
            ->whereHas('availability', fn ($q) => $q->where('status', 'online'))
            ->with(['user:id,name', 'availability'])
            ->when($data['zone'] ?? null, function ($q, $zone) {
                $q->where(function ($qq) use ($zone) {
                    $qq->whereJsonContains('service_zones', $zone)
                        ->orWhereHas('availability.zone', fn ($z) => $z->where('slug', $zone));
                });
            })
            ->orderByDesc('rating_average')
            ->paginate((int) ($data['per_page'] ?? 20));

        return $this->ok($couriers->through(fn (Courier $c) => [
            'id' => $c->id,
            'first_name' => explode(' ', $c->user->name)[0] ?? null,
            'photo' => null, // photo de profil : ajoutée avec la colonne dédiée
            'vehicle_type' => $c->vehicle_type,
            'plate_number' => $c->plate_number, // plaque visible sur la moto — affichage contrôlé
            'work_zone' => $c->availability?->zone?->name ?? ($c->service_zones[0] ?? null),
            'rating_average' => $c->rating_average,
            'completed_deliveries' => $c->completed_deliveries,
        ]));
    }
}
