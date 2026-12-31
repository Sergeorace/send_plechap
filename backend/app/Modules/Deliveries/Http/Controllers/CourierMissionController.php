<?php

namespace App\Modules\Deliveries\Http\Controllers;

use App\Modules\Couriers\Models\Courier;
use App\Modules\Deliveries\Models\Delivery;
use App\Modules\Deliveries\Models\DeliveryOffer;
use App\Modules\Deliveries\Models\DeliveryProof;
use App\Modules\Deliveries\Models\Incident;
use App\Modules\Deliveries\Services\AttributionService;
use App\Modules\Deliveries\Services\DeliveryService;
use App\Modules\Wallet\Services\WalletService;
use App\Shared\Http\Controllers\ApiController;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

/**
 * Missions du livreur : offres de course, statut, incidents (LVR).
 */
class CourierMissionController extends ApiController
{
    public function __construct(
        private DeliveryService $deliveries,
        private AttributionService $attribution,
    ) {}

    /** GET /courier/offers — offres en cours pour le livreur connecté. */
    public function offers(Request $request): JsonResponse
    {
        $courier = $this->courier($request);
        abort_unless($courier, 404);

        $offers = DeliveryOffer::where('courier_id', $courier->id)
            ->where('status', 'offered')
            ->where('expires_at', '>', now())
            ->with('delivery.shop:id,name', 'delivery.order:id,order_number')
            ->latest()
            ->get()
            ->map(fn (DeliveryOffer $o) => $this->offerPayload($o));

        return $this->ok($offers);
    }

    /** POST /courier/offers/{offer}/accept — accepter la course (compte à rebours LVR-01). */
    public function acceptOffer(Request $request, DeliveryOffer $offer): JsonResponse
    {
        $courier = $this->courier($request);
        abort_unless($courier && $offer->courier_id === $courier->id, 404);

        $delivery = $this->deliveries->acceptOffer($offer, $request->user()->id);

        return $this->ok($this->missionPayload($delivery));
    }

    /** POST /courier/offers/{offer}/decline — refuser la course. */
    public function declineOffer(Request $request, DeliveryOffer $offer): JsonResponse
    {
        $courier = $this->courier($request);
        abort_unless($courier && $offer->courier_id === $courier->id, 404);

        abort_unless($offer->status === 'offered', 422, 'Offre déjà traitée.');

        DB::transaction(function () use ($offer) {
            $offer->update(['status' => 'declined', 'responded_at' => now()]);

            // Met à jour le taux d'acceptation du livreur.
            $courier = $offer->courier;
            $total = $courier->offers()->count();
            $accepted = $courier->offers()->where('status', 'accepted')->count()
                + $courier->offers()->whereHas('delivery', fn ($q) => $q->whereNotNull('delivered_at'))->count();
            if ($total > 0) {
                $courier->update(['acceptance_rate' => round($accepted / $total * 100, 2)]);
            }

            // Si plus aucune offre pendante → prochaine vague.
            $delivery = $offer->delivery;
            $pendingLeft = $delivery->offers()
                ->where('status', 'offered')->where('expires_at', '>', now())->count();

            if ($pendingLeft === 0 && $delivery->status === Delivery::STATUS_OFFERED) {
                $this->attribution->offer($delivery->fresh(), $courier->id);
            }
        });

        return $this->ok(['declined' => true]);
    }

    /** GET /courier/deliveries — missions actives du livreur. */
    public function deliveries(Request $request): JsonResponse
    {
        $courier = $this->courier($request);
        abort_unless($courier, 404);

        $deliveries = Delivery::where('courier_id', $courier->id)
            ->whereIn('status', [
                Delivery::STATUS_ASSIGNED, Delivery::STATUS_PICKED_UP,
                Delivery::STATUS_IN_TRANSIT, Delivery::STATUS_ARRIVED,
            ])
            ->with(['order:id,order_number,total_xof', 'shop:id,name'])
            ->latest()
            ->get()
            ->map(fn (Delivery $d) => $this->missionPayload($d));

        return $this->ok($deliveries);
    }

    /** GET /courier/deliveries/{delivery} — détail mission (adresses, repères, consignes, encaissement). */
    public function showDelivery(Request $request, Delivery $delivery): JsonResponse
    {
        $courier = $this->courier($request);
        abort_unless($courier && $delivery->courier_id === $courier->id, 404);

        $delivery->load(['order:id,order_number,total_xof,payment_method', 'shop:id,name,phone', 'statusHistories', 'proofs']);

        return $this->ok($this->missionPayload($delivery, detailed: true));
    }

    /** POST /courier/deliveries/{delivery}/status — changement de statut large (LVR-04). */
    public function updateStatus(Request $request, Delivery $delivery): JsonResponse
    {
        $courier = $this->courier($request);
        abort_unless($courier && $delivery->courier_id === $courier->id, 404);

        $data = $request->validate([
            'status' => ['required', Rule::in([
                Delivery::STATUS_PICKED_UP, Delivery::STATUS_IN_TRANSIT,
                Delivery::STATUS_ARRIVED, Delivery::STATUS_DELIVERED,
                Delivery::STATUS_FAILED, Delivery::STATUS_CANCELLED,
            ])],
            'note' => ['nullable', 'string', 'max:500'],
            'latitude' => ['nullable', 'numeric'],
            'longitude' => ['nullable', 'numeric'],
            // Preuve de livraison
            'handover_code' => ['nullable', 'string', 'max:10'],
            'photo' => ['nullable', 'image', 'max:8192'],
            'signature' => ['nullable', 'image', 'max:8192'],
        ]);

        $delivery = DB::transaction(function () use ($delivery, $data, $request) {
            $updated = $this->deliveries->transition(
                $delivery, $data['status'], $request->user()->id, 'courier',
                $data['note'] ?? null,
                isset($data['latitude']) ? (float) $data['latitude'] : null,
                isset($data['longitude']) ? (float) $data['longitude'] : null,
            );

            if ($data['status'] === Delivery::STATUS_DELIVERED) {
                $this->recordProof($updated, $data, $request);
            }

            return $updated;
        });

        return $this->ok($this->missionPayload($delivery->fresh(['order', 'shop:id,name,phone'])));
    }

    /** POST /courier/incidents — signalement avec photo (LVR-10) ; type sos = bouton SOS (LVR-11). */
    public function storeIncident(Request $request): JsonResponse
    {
        $courier = $this->courier($request);
        abort_unless($courier, 404);

        $data = $request->validate([
            'delivery_id' => ['nullable', 'integer', 'exists:deliveries,id'],
            'type' => ['required', Rule::in([
                Incident::TYPE_CLIENT_UNREACHABLE, Incident::TYPE_ADDRESS_NOT_FOUND,
                Incident::TYPE_CLIENT_ABSENT, Incident::TYPE_PARCEL_REFUSED,
                Incident::TYPE_PARCEL_DAMAGED, Incident::TYPE_PAYMENT_REFUSED,
                Incident::TYPE_SECURITY, Incident::TYPE_SOS, Incident::TYPE_OTHER,
            ])],
            'description' => ['nullable', 'string', 'max:2000'],
            'photos' => ['nullable', 'array', 'max:5'],
            'photos.*' => ['image', 'max:8192'],
            'latitude' => ['nullable', 'numeric'],
            'longitude' => ['nullable', 'numeric'],
        ]);

        if (! empty($data['delivery_id'])) {
            abort_unless(
                Delivery::where('courier_id', $courier->id)->whereKey($data['delivery_id'])->exists(),
                404
            );
        }

        $paths = [];
        foreach ($request->file('photos', []) as $photo) {
            $paths[] = $photo->store('incidents', 'local');
        }

        $incident = Incident::create([
            'delivery_id' => $data['delivery_id'] ?? null,
            'order_id' => isset($data['delivery_id'])
                ? Delivery::find($data['delivery_id'])?->order_id
                : null,
            'reported_by' => $request->user()->id,
            'type' => $data['type'],
            'description' => $data['description'] ?? null,
            'photos' => $paths ?: null,
            'contact_attempts' => isset($data['latitude']) ? [[
                'at' => now()->toIso8601String(),
                'latitude' => $data['latitude'],
                'longitude' => $data['longitude'],
            ]] : null,
        ]);

        return $this->created($incident->only(['id', 'type', 'status', 'created_at']));
    }

    /**
     * POST /courier/deliveries/{delivery}/cod — encaissement à la livraison
     * (PAI-04) : montant et moyen réellement collectés ; écart → incident.
     */
    public function recordCod(Request $request, Delivery $delivery): JsonResponse
    {
        $courier = $this->courier($request);
        abort_unless($courier && $delivery->courier_id === $courier->id, 404);
        abort_unless(in_array($delivery->status, [
            Delivery::STATUS_IN_TRANSIT, Delivery::STATUS_ARRIVED,
        ], true), 422, 'Course non encore à l\'étape d\'encaissement.');
        abort_unless($delivery->cod_amount_xof, 422, 'Cette course n\'est pas payée à la livraison.');

        $data = $request->validate([
            'amount_xof' => ['required', 'integer', 'min:0'],
            'method' => ['required', Rule::in(['cash', 'tmoney', 'flooz'])],
        ]);

        $result = app(WalletService::class)
            ->recordCodCollection($delivery, $data['amount_xof'], $data['method']);

        // Écart avec le montant attendu → alerte incident (PAI-04).
        if ($result['mismatch']) {
            Incident::create([
                'delivery_id' => $delivery->id,
                'order_id' => $delivery->order_id,
                'reported_by' => $request->user()->id,
                'type' => Incident::TYPE_PAYMENT_REFUSED,
                'description' => "Écart encaissement : attendu {$result['expected_amount_xof']} FCFA, reçu {$data['amount_xof']} FCFA.",
            ]);
        }

        return $this->ok($result);
    }

    /** GET /courier/incidents — mes signalements. */
    public function incidents(Request $request): JsonResponse
    {
        return $this->ok(
            Incident::where('reported_by', $request->user()->id)
                ->latest()->limit(50)->get()
        );
    }

    // ------------------------------------------------------------------

    private function courier(Request $request): ?Courier
    {
        return Courier::where('user_id', $request->user()->id)->first();
    }

    private function offerPayload(DeliveryOffer $offer): array
    {
        $d = $offer->delivery;

        return [
            'id' => $offer->id,
            'round' => $offer->round,
            'score' => $offer->score,
            'expires_at' => $offer->expires_at?->toIso8601String(),
            'seconds_left' => max(0, now()->diffInSeconds($offer->expires_at, false)),
            'tracking_number' => $d->tracking_number,
            'delivery_method' => $d->delivery_method,
            'fee_xof' => $d->fee_xof,
            'cod_amount_xof' => $d->cod_amount_xof,
            'pickup' => [
                'address' => $d->pickup_address,
                'landmark' => $d->pickup_landmark,
                'latitude' => $d->pickup_latitude,
                'longitude' => $d->pickup_longitude,
            ],
            'dropoff' => [
                'address' => $d->dropoff_address,
                'landmark' => $d->dropoff_landmark,
                'latitude' => $d->dropoff_latitude,
                'longitude' => $d->dropoff_longitude,
            ],
            'delivery_slot' => $d->delivery_slot,
        ];
    }

    private function missionPayload(Delivery $d, bool $detailed = false): array
    {
        $payload = [
            'id' => $d->id,
            'tracking_number' => $d->tracking_number,
            'short_code' => $d->short_code,
            'status' => $d->status,
            'type' => $d->type,
            'delivery_method' => $d->delivery_method,
            'delivery_slot' => $d->delivery_slot,
            'fee_xof' => $d->fee_xof,
            'cod_amount_xof' => $d->cod_amount_xof,
            'cod_method' => $d->cod_method,
            'pickup' => [
                'address' => $d->pickup_address,
                'landmark' => $d->pickup_landmark,
                'latitude' => $d->pickup_latitude,
                'longitude' => $d->pickup_longitude,
            ],
            'dropoff' => [
                'address' => $d->dropoff_address,
                'landmark' => $d->dropoff_landmark,
                'details' => $d->dropoff_details,
                'place_code' => $d->dropoff_place_code,
                'latitude' => $d->dropoff_latitude,
                'longitude' => $d->dropoff_longitude,
            ],
            'recipient_name' => $d->recipient_name,
            'recipient_phone' => $d->recipient_phone,
            'instructions' => $d->instructions,
            'order_number' => $d->order?->order_number,
            'order_total_xof' => $d->order?->total_xof,
            'shop' => $d->shop ? ['id' => $d->shop->id, 'name' => $d->shop->name] : null,
            'picked_up_at' => $d->picked_up_at?->toIso8601String(),
            'delivered_at' => $d->delivered_at?->toIso8601String(),
        ];

        if ($detailed) {
            $payload['status_history'] = $d->statusHistories->map(fn ($h) => [
                'status' => $h->status, 'at' => $h->created_at?->toIso8601String(), 'note' => $h->note,
            ])->values();
            $payload['payment_method'] = $d->order?->payment_method;
        }

        return $payload;
    }

    private function recordProof(Delivery $delivery, array $data, Request $request): void
    {
        DeliveryProof::create([
            'delivery_id' => $delivery->id,
            'type' => 'dropoff_photo',
            'file_path' => isset($data['photo']) || $request->hasFile('photo')
                ? $request->file('photo')?->store('delivery-proofs', 'local')
                : ($request->hasFile('signature')
                    ? $request->file('signature')->store('delivery-proofs', 'local')
                    : null),
            'handover_code' => $data['handover_code'] ?? null,
            'code_verified' => ! empty($data['handover_code']),
            'latitude' => $data['latitude'] ?? null,
            'longitude' => $data['longitude'] ?? null,
            'actor_id' => $request->user()->id,
        ]);
    }
}
