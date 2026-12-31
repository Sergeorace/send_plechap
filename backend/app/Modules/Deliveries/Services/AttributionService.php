<?php

namespace App\Modules\Deliveries\Services;

use App\Modules\Couriers\Models\Courier;
use App\Modules\Deliveries\Events\DeliveryOfferCreated;
use App\Modules\Deliveries\Models\Delivery;
use App\Modules\Deliveries\Models\DeliveryOffer;
use App\Modules\Subscriptions\Services\SubscriptionService;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * Attribution des courses (LIV-04/05/06) : proposition aux livreurs les plus
 * proches, classés par score distance/note/taux d'acceptation/charge.
 */
class AttributionService
{
    private const MAX_OFFERS = 5;

    private const MAX_ROUNDS = 3;

    /** Lance l'attribution automatique d'une livraison en attente. */
    public function offer(Delivery $delivery, ?int $excludeCourierId = null): void
    {
        $candidates = $this->candidates($delivery, $excludeCourierId);

        // Exclut les livreurs déjà sollicités sur cette course (vagues suivantes).
        $alreadyOffered = $delivery->offers()->pluck('courier_id');
        $candidates = $candidates->reject(
            fn ($c) => $alreadyOffered->contains($c['courier']->id)
        )->values();

        if ($candidates->isEmpty()) {
            app(DeliveryService::class)->transition(
                $delivery, Delivery::STATUS_FAILED, null, 'system', 'Aucun livreur disponible'
            );

            return;
        }

        DB::transaction(function () use ($delivery, $candidates) {
            $delivery->update(['status' => Delivery::STATUS_OFFERED]);

            $round = ((int) $delivery->offers()->max('round')) + 1;
            $timeout = (int) config('plechap.delivery.offer_timeout_seconds', 60);

            foreach ($candidates->take(self::MAX_OFFERS) as $candidate) {
                $offer = DeliveryOffer::create([
                    'delivery_id' => $delivery->id,
                    'courier_id' => $candidate['courier']->id,
                    'round' => $round,
                    'score' => $candidate['score'],
                    'status' => 'offered',
                    'offered_at' => now(),
                    'expires_at' => now()->addSeconds($timeout),
                ]);
                event(new DeliveryOfferCreated($offer->load('courier.user', 'delivery')));
            }
        });
    }

    /**
     * Livreurs éligibles classés par score d'attribution.
     *
     * @return Collection<int, array{courier: Courier, score: float}>
     */
    public function candidates(Delivery $delivery, ?int $excludeCourierId = null): Collection
    {
        $weights = config('plechap.delivery.attribution_weights');
        $initialRadiusKm = (float) config('plechap.delivery.initial_search_radius_km', 2);

        $couriers = Courier::where('status', Courier::STATUS_ACTIVE)
            ->whereHas('availability', fn ($q) => $q->where('status', 'online'))
            ->with(['availability', 'user:id,name'])
            ->when($excludeCourierId, fn ($q) => $q->where('id', '!=', $excludeCourierId))
            ->get()
            // ABO-06/07 : abonnement impayé expiré → plus de nouvelles offres.
            ->filter(fn (Courier $c) => app(SubscriptionService::class)
                ->courierCanReceiveOffers($c))
            ->values();

        $scored = $couriers->map(function (Courier $courier) use ($delivery, $weights, $initialRadiusKm) {
            $distanceKm = $this->distanceKm(
                (float) ($courier->availability?->latitude ?? 0),
                (float) ($courier->availability?->longitude ?? 0),
                (float) ($delivery->pickup_latitude ?? 0),
                (float) ($delivery->pickup_longitude ?? 0)
            );

            // Hors rayon initial : pénalité forte mais reste candidat en dernier recours.
            $proximity = $distanceKm <= $initialRadiusKm
                ? max(0, 1 - $distanceKm / $initialRadiusKm)
                : max(0, 0.2 - $distanceKm / 50);

            $rating = min(5, max(0, (float) $courier->rating_average)) / 5;
            $acceptance = min(100, max(0, (float) $courier->acceptance_rate)) / 100;
            // Charge : moins de courses actives = meilleur score (proxy : offres en cours).
            $activeLoad = $courier->offers()->where('status', 'offered')->count()
                + $courier->offers()->where('status', 'accepted')->whereHas(
                    'delivery', fn ($q) => $q->whereIn('status', [
                        Delivery::STATUS_ASSIGNED, Delivery::STATUS_PICKED_UP, Delivery::STATUS_IN_TRANSIT,
                    ])
                )->count();
            $lowLoad = 1 / (1 + $activeLoad);

            $score = ($weights['proximity'] * $proximity)
                + ($weights['rating'] * $rating)
                + ($weights['acceptance_rate'] * $acceptance)
                + ($weights['low_load'] * $lowLoad);

            return ['courier' => $courier, 'score' => round($score * 100, 2), 'distance_km' => $distanceKm];
        })->sortByDesc('score')->values();

        // Rayon initial : on ne garde que les candidats dans la zone si possible.
        $inRadius = $scored->filter(fn ($c) => $c['distance_km'] <= $initialRadiusKm * 3);

        return $inRadius->isNotEmpty() ? $inRadius->values() : $scored;
    }

    /**
     * Expire les offres échues : passe à la vague suivante ou échoue (LIV-05/06).
     * Appelé par la commande planifiée `deliveries:process-offers`.
     */
    public function processExpiredOffers(): int
    {
        $expired = DeliveryOffer::where('status', 'offered')
            ->where('expires_at', '<=', now())
            ->with('delivery')
            ->get();

        $processed = 0;
        foreach ($expired as $offer) {
            $delivery = $offer->delivery;
            if (! $delivery || $delivery->status !== Delivery::STATUS_OFFERED) {
                $offer->update(['status' => 'expired']);

                continue;
            }

            // Tous les livreurs de la vague ont-ils répondu ?
            $pendingLeft = $delivery->offers()
                ->where('status', 'offered')->where('expires_at', '>', now())->count();

            if ($pendingLeft > 0) {
                $offer->update(['status' => 'expired']);

                continue;
            }

            $offer->update(['status' => 'expired']);
            $processed++;

            $maxRound = (int) $delivery->offers()->max('round');
            $declinedIds = $delivery->offers()->whereIn('status', ['declined', 'expired'])->pluck('courier_id');

            // Réattribution : nouvelle vague en excluant les livreurs déjà sollicités.
            $candidates = $this->candidates($delivery, null)
                ->filter(fn ($c) => ! $declinedIds->contains($c['courier']->id))
                ->values();

            if ($candidates->isNotEmpty() && $maxRound < self::MAX_ROUNDS) {
                $this->offerNextRound($delivery, $candidates);
            } elseif ($candidates->isNotEmpty()) {
                // Dernière chance : on propose à nouveau aux meilleurs.
                $this->offerNextRound($delivery, $candidates);
            } else {
                app(DeliveryService::class)->transition(
                    $delivery, Delivery::STATUS_FAILED, null, 'system',
                    'Aucun livreur n\'a accepté la course'
                );
            }
        }

        return $processed;
    }

    private function offerNextRound(Delivery $delivery, Collection $candidates): void
    {
        $created = DB::transaction(function () use ($delivery, $candidates) {
            $round = ((int) $delivery->offers()->max('round')) + 1;
            $timeout = (int) config('plechap.delivery.offer_timeout_seconds', 60);
            $created = 0;

            foreach ($candidates->take(self::MAX_OFFERS) as $candidate) {
                // Ne pas re-proposer à qui a déjà une offre sur cette course.
                $exists = $delivery->offers()->where('courier_id', $candidate['courier']->id)->exists();
                if ($exists) {
                    continue;
                }
                $offer = DeliveryOffer::create([
                    'delivery_id' => $delivery->id,
                    'courier_id' => $candidate['courier']->id,
                    'round' => $round,
                    'score' => $candidate['score'],
                    'status' => 'offered',
                    'offered_at' => now(),
                    'expires_at' => now()->addSeconds($timeout),
                ]);
                event(new DeliveryOfferCreated($offer->load('courier.user', 'delivery')));
                $created++;
            }

            return $created;
        });

        // Tous les livreurs éligibles ont déjà été sollicités : échec de la course.
        if ($created === 0) {
            app(DeliveryService::class)->transition(
                $delivery, Delivery::STATUS_FAILED, null, 'system',
                'Aucun livreur n\'a accepté la course'
            );
        }
    }

    private function distanceKm(float $lat1, float $lng1, float $lat2, float $lng2): float
    {
        $earthRadiusKm = 6371;
        $dLat = deg2rad($lat2 - $lat1);
        $dLng = deg2rad($lng2 - $lng1);
        $a = sin($dLat / 2) ** 2
            + cos(deg2rad($lat1)) * cos(deg2rad($lat2)) * sin($dLng / 2) ** 2;

        return $earthRadiusKm * 2 * atan2(sqrt($a), sqrt(1 - $a));
    }
}
