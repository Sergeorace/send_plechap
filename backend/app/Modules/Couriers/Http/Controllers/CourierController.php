<?php

namespace App\Modules\Couriers\Http\Controllers;

use App\Models\User;
use App\Modules\Couriers\Models\Courier;
use App\Modules\Couriers\Models\CourierAvailability;
use App\Modules\Couriers\Models\CourierDocument;
use App\Modules\Deliveries\Events\CourierLocationUpdated;
use App\Modules\Deliveries\Models\Delivery;
use App\Modules\Deliveries\Models\GpsPosition;
use App\Modules\Notifications\Services\NotificationService;
use App\Modules\Wallet\Models\Remittance;
use App\Modules\Wallet\Services\WalletService;
use App\Shared\Http\Controllers\ApiController;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

/**
 * Profil et disponibilité du livreur (LVR, CPT-04, LIV-07).
 */
class CourierController extends ApiController
{
    /** GET /courier/me — profil, disponibilité, statistiques. */
    public function me(Request $request): JsonResponse
    {
        $courier = $this->courier($request);
        abort_unless($courier, 404, 'Profil livreur introuvable.');

        $courier->load(['user:id,name,phone', 'availability.zone:id,name,slug', 'documents']);

        return $this->ok([
            'id' => $courier->id,
            'status' => $courier->status,
            'user' => $courier->user,
            'vehicle_type' => $courier->vehicle_type,
            'plate_number' => $courier->plate_number,
            'brand_model' => $courier->brand_model,
            'rating_average' => $courier->rating_average,
            'rating_count' => $courier->rating_count,
            'acceptance_rate' => $courier->acceptance_rate,
            'completed_deliveries' => $courier->completed_deliveries,
            'service_zones' => $courier->service_zones,
            'preferred_zones' => $courier->preferred_zones,
            'public_listing_consent' => $courier->public_listing_consent,
            'data_saver_mode' => $courier->data_saver_mode,
            'availability' => $courier->availability,
            'documents' => $courier->documents->map(fn (CourierDocument $d) => [
                'id' => $d->id, 'type' => $d->type, 'status' => $d->status,
                'rejection_reason' => $d->rejection_reason,
            ]),
            'active_mission' => $this->activeMissionId($courier),
        ]);
    }

    /** POST /courier/apply — candidature livreur avec documents (CPT-04). */
    public function apply(Request $request): JsonResponse
    {
        $data = $request->validate([
            'vehicle_type' => ['required', Rule::in(['moto', 'velo', 'car'])],
            'plate_number' => ['nullable', 'string', 'max:20'],
            'brand_model' => ['nullable', 'string', 'max:120'],
            'service_zones' => ['nullable', 'array'],
            'documents' => ['required', 'array', 'min:1'],
            'documents.*.type' => ['required', Rule::in(['id_card', 'selfie', 'license', 'vehicle_registration', 'insurance'])],
            'documents.*.file' => ['required', 'file', 'max:10240'],
        ]);

        $user = $request->user();

        $courier = DB::transaction(function () use ($user, $data, $request) {
            $courier = Courier::updateOrCreate(
                ['user_id' => $user->id],
                [
                    'status' => Courier::STATUS_PENDING,
                    'vehicle_type' => $data['vehicle_type'],
                    'plate_number' => $data['plate_number'] ?? null,
                    'brand_model' => $data['brand_model'] ?? null,
                    'service_zones' => $data['service_zones'] ?? null,
                ]
            );

            // Les fichiers sont indexés comme documents[i][file] dans la requête.
            $files = collect($request->file('documents', []));
            foreach ($data['documents'] as $i => $doc) {
                $file = $files->get($i)['file'] ?? null;
                CourierDocument::create([
                    'courier_id' => $courier->id,
                    'type' => $doc['type'],
                    'file_path' => $file?->store('courier-docs', 'local') ?? 'pending',
                    'status' => 'pending',
                ]);
            }

            return $courier;
        });

        return $this->created(['id' => $courier->id, 'status' => $courier->status]);
    }

    /** PATCH /courier/me — préférences (zones, consentement, mode économie). */
    public function update(Request $request): JsonResponse
    {
        $courier = $this->courier($request);
        abort_unless($courier, 404);

        $data = $request->validate([
            'preferred_zones' => ['nullable', 'array'],
            'service_zones' => ['nullable', 'array'],
            'public_listing_consent' => ['sometimes', 'boolean'],
            'data_saver_mode' => ['sometimes', 'boolean'],
        ]);

        $courier->update($data);

        return $this->ok(['updated' => true]);
    }

    /** POST /courier/availability — en ligne / hors ligne / pause (LIV-07). */
    public function updateAvailability(Request $request): JsonResponse
    {
        $courier = $this->courier($request);
        abort_unless($courier?->isActive(), 403, 'Compte livreur non activé.');

        $data = $request->validate([
            'status' => ['required', Rule::in(['online', 'offline', 'on_break'])],
            'latitude' => ['nullable', 'numeric', 'between:-90,90'],
            'longitude' => ['nullable', 'numeric', 'between:-180,180'],
            'zone_id' => ['nullable', 'integer', 'exists:zones,id'],
        ]);

        $availability = CourierAvailability::updateOrCreate(
            ['courier_id' => $courier->id],
            $data + ['last_seen_at' => now()]
        );

        return $this->ok($availability);
    }

    /** POST /courier/location — point GPS pendant une mission (SUI-02). */
    public function updateLocation(Request $request): JsonResponse
    {
        $courier = $this->courier($request);
        abort_unless($courier, 404);

        $data = $request->validate([
            'latitude' => ['required', 'numeric', 'between:-90,90'],
            'longitude' => ['required', 'numeric', 'between:-180,180'],
            'accuracy' => ['nullable', 'numeric', 'min:0'],
            'speed' => ['nullable', 'numeric', 'min:0'],
            'heading' => ['nullable', 'numeric', 'between:0,360'],
            'delivery_id' => ['nullable', 'integer', 'exists:deliveries,id'],
        ]);

        $delivery = ! empty($data['delivery_id'])
            ? Delivery::where('courier_id', $courier->id)->findOrFail($data['delivery_id'])
            : $courier->offers()
                ->where('status', 'accepted')
                ->whereHas('delivery', fn ($q) => $q->whereIn('status', [
                    Delivery::STATUS_ASSIGNED, Delivery::STATUS_PICKED_UP,
                    Delivery::STATUS_IN_TRANSIT, Delivery::STATUS_ARRIVED,
                ]))
                ->latest()->first()?->delivery;

        $position = GpsPosition::create([
            'courier_id' => $courier->id,
            'delivery_id' => $delivery?->id,
            'latitude' => $data['latitude'],
            'longitude' => $data['longitude'],
            'accuracy_meters' => $data['accuracy'] ?? null,
            'speed_mps' => $data['speed'] ?? null,
            'heading' => $data['heading'] ?? null,
            'recorded_at' => now(),
        ]);

        $previous = GpsPosition::where('courier_id', $courier->id)
            ->where('id', '!=', $position->id)
            ->latest('recorded_at')
            ->first();

        $suspicious = false;
        $reason = null;

        if ($previous) {
            $seconds = max(1, $previous->recorded_at->diffInSeconds($position->recorded_at));
            $distance = $this->distanceMeters(
                (float) $previous->latitude,
                (float) $previous->longitude,
                (float) $position->latitude,
                (float) $position->longitude
            );

            if ($distance / $seconds > 150 / 3.6 || $distance > 50000) {
                $suspicious = true;
                $reason = 'vitesse_impossible';
            }
        }

        $position->update(['is_suspicious' => $suspicious, 'suspicious_reason' => $reason]);

        if ($suspicious) {
            $recentSuspicious = GpsPosition::where('courier_id', $courier->id)
                ->where('is_suspicious', true)
                ->where('recorded_at', '>=', now()->subMinutes(10))
                ->count();

            if ($recentSuspicious >= 3) {
                $courier->update(['status' => Courier::STATUS_SUSPENDED]);
            }
        }

        if ($delivery && in_array($delivery->status, [Delivery::STATUS_IN_TRANSIT, Delivery::STATUS_ARRIVED], true)
            && $delivery->dropoff_latitude !== null && $delivery->dropoff_longitude !== null) {
            $distance = $this->distanceMeters(
                (float) $position->latitude,
                (float) $position->longitude,
                (float) $delivery->dropoff_latitude,
                (float) $delivery->dropoff_longitude
            );

            if ($distance <= 500) {
                $client = User::find($delivery->order?->user_id);
                if ($client) {
                    app(NotificationService::class)->notify($client->id, 'delivery_nearby', [
                        'shop' => $delivery->shop?->name,
                        'distance_m' => (int) round($distance),
                    ]);
                }
            }
        }

        $courier->availability?->update([
            'latitude' => $data['latitude'],
            'longitude' => $data['longitude'],
            'last_seen_at' => now(),
        ]);

        event(new CourierLocationUpdated($position, $delivery));

        return $this->ok([
            'recorded' => true,
            'at' => $position->recorded_at->toIso8601String(),
            'suspicious' => $position->is_suspicious,
            'reason' => $position->suspicious_reason,
        ]);
    }

    private function distanceMeters(float $lat1, float $lon1, float $lat2, float $lon2): float
    {
        $earthRadius = 6371000.0;
        $dLat = deg2rad($lat2 - $lat1);
        $dLon = deg2rad($lon2 - $lon1);
        $a = sin($dLat / 2) ** 2
            + cos(deg2rad($lat1)) * cos(deg2rad($lat2)) * sin($dLon / 2) ** 2;

        return 2 * $earthRadius * asin(sqrt($a));
    }

    /** GET /courier/wallet — solde, gains et caisse (LVR-08/09, PAI-05). */
    public function wallet(Request $request): JsonResponse
    {
        $courier = $this->courier($request);
        abort_unless($courier, 404);

        return $this->ok(app(WalletService::class)->courierSummary($courier));
    }

    /** GET /courier/remittances — historique des reversements. */
    public function remittances(Request $request): JsonResponse
    {
        $courier = $this->courier($request);
        abort_unless($courier, 404);

        return $this->ok(
            Remittance::where('payer_type', 'courier')
                ->where('payer_id', $courier->id)
                ->latest()->limit(50)->get()
        );
    }

    /**
     * POST /courier/remittances — reversement des espèces vers Pléchap
     * avec preuve de transaction (PAI-06).
     */
    public function storeRemittance(Request $request): JsonResponse
    {
        $courier = $this->courier($request);
        abort_unless($courier, 404);

        $data = $request->validate([
            'amount_xof' => ['required', 'integer', 'min:1'],
            'direction' => ['sometimes', Rule::in(['courier_to_platform', 'courier_to_shop'])],
            'shop_id' => ['nullable', 'integer', 'exists:shops,id', 'required_if:direction,courier_to_shop'],
            'proof' => ['nullable', 'file', 'max:10240'],
        ]);

        $direction = $data['direction'] ?? 'courier_to_platform';
        abort_unless($direction === 'courier_to_platform' || ! empty($data['shop_id']), 422);

        $remittance = app(WalletService::class)->remit(
            $direction, 'courier', $courier->id, $data['amount_xof'],
            $request->hasFile('proof') ? $request->file('proof')->store('remittances', 'local') : null,
        );

        return $this->created([
            'id' => $remittance->id,
            'reference' => $remittance->reference,
            'amount_xof' => $remittance->amount_xof,
            'status' => $remittance->status,
        ]);
    }

    private function courier(Request $request): ?Courier
    {
        return Courier::where('user_id', $request->user()->id)->first();
    }

    private function activeMissionId(Courier $courier): ?int
    {
        return $courier->offers()
            ->where('status', 'accepted')
            ->whereHas('delivery', fn ($q) => $q->whereIn('status', [
                Delivery::STATUS_ASSIGNED, Delivery::STATUS_PICKED_UP,
                Delivery::STATUS_IN_TRANSIT, Delivery::STATUS_ARRIVED,
            ]))
            ->latest()->first()?->delivery_id;
    }
}
