<?php

namespace App\Modules\Deliveries\Services;

use App\Modules\Couriers\Models\Courier;
use App\Modules\Deliveries\Events\DeliveryStatusChanged;
use App\Modules\Deliveries\Models\Delivery;
use App\Modules\Deliveries\Models\DeliveryOffer;
use App\Modules\Deliveries\Models\DeliveryStatusHistory;
use App\Modules\Notifications\Services\NotificationService;
use App\Modules\Orders\Models\Order;
use App\Modules\Payments\Services\SettlementService;
use App\Modules\Wallet\Services\WalletService;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/**
 * Cycle de vie des livraisons : création, transitions, synchro commande (LIV).
 */
class DeliveryService
{
    /** Transitions autorisées (côté livreur / système). */
    private const TRANSITIONS = [
        Delivery::STATUS_ASSIGNED => [
            Delivery::STATUS_PICKED_UP, Delivery::STATUS_CANCELLED, Delivery::STATUS_FAILED,
        ],
        Delivery::STATUS_PICKED_UP => [Delivery::STATUS_IN_TRANSIT, Delivery::STATUS_CANCELLED, Delivery::STATUS_FAILED],
        Delivery::STATUS_IN_TRANSIT => [Delivery::STATUS_ARRIVED, Delivery::STATUS_FAILED, Delivery::STATUS_CANCELLED],
        Delivery::STATUS_ARRIVED => [Delivery::STATUS_DELIVERED, Delivery::STATUS_FAILED],
        Delivery::STATUS_OFFERED => [Delivery::STATUS_ASSIGNED, Delivery::STATUS_CANCELLED, Delivery::STATUS_FAILED],
        Delivery::STATUS_PENDING => [Delivery::STATUS_OFFERED, Delivery::STATUS_ASSIGNED, Delivery::STATUS_CANCELLED, Delivery::STATUS_FAILED],
    ];

    /** Crée la livraison liée à une commande confirmée (LIV-01). */
    public function createForOrder(Order $order): Delivery
    {
        $shop = $order->shop;
        $snapshot = $order->delivery_address_snapshot ?? [];

        return Delivery::create([
            'tracking_number' => $this->trackingNumber(),
            'short_code' => $this->shortCode(),
            'order_id' => $order->id,
            'shop_id' => $order->shop_id,
            'client_id' => $order->user_id,
            'type' => $order->delivery_method === 'express' ? 'express' : 'standard',
            'status' => Delivery::STATUS_PENDING,
            'assignment_mode' => 'auto',
            'pickup_address' => $shop?->pickup_address,
            'pickup_landmark' => $shop?->pickup_landmark,
            'pickup_latitude' => $shop?->pickup_latitude,
            'pickup_longitude' => $shop?->pickup_longitude,
            'dropoff_address' => $snapshot['details'] ?? $snapshot['landmark'] ?? null,
            'dropoff_landmark' => $snapshot['landmark'] ?? null,
            'dropoff_details' => $snapshot['details'] ?? null,
            'dropoff_latitude' => $snapshot['latitude'] ?? null,
            'dropoff_longitude' => $snapshot['longitude'] ?? null,
            'dropoff_place_code' => $snapshot['place_code'] ?? null,
            'delivery_slot' => $order->delivery_slot,
            'delivery_method' => $order->delivery_method,
            'fee_xof' => $order->delivery_fee_xof,
            'fee_payer' => $order->delivery_fee_payer,
            'cod_method' => $order->payment_method === 'cash_on_delivery' ? 'cash' : null,
            'cod_amount_xof' => $order->payment_method === 'cash_on_delivery' ? $order->total_xof : null,
            'scheduled_at' => $this->slotToDateTime($order->delivery_slot),
        ]);
    }

    /** Livraison simple sans commande boutique (LIV-01). */
    public function createSimple(array $data, int $shopId): Delivery
    {
        return Delivery::create([
            'tracking_number' => $this->trackingNumber(),
            'short_code' => $this->shortCode(),
            'shop_id' => $shopId,
            'client_id' => $data['client_id'] ?? null,
            'type' => 'simple',
            'status' => Delivery::STATUS_PENDING,
            'assignment_mode' => $data['assignment_mode'] ?? 'auto',
            'pickup_address' => $data['pickup_address'] ?? null,
            'pickup_landmark' => $data['pickup_landmark'] ?? null,
            'pickup_latitude' => $data['pickup_latitude'] ?? null,
            'pickup_longitude' => $data['pickup_longitude'] ?? null,
            'dropoff_address' => $data['dropoff_address'] ?? null,
            'dropoff_landmark' => $data['dropoff_landmark'] ?? null,
            'dropoff_details' => $data['dropoff_details'] ?? null,
            'dropoff_latitude' => $data['dropoff_latitude'] ?? null,
            'dropoff_longitude' => $data['dropoff_longitude'] ?? null,
            'dropoff_place_code' => $data['dropoff_place_code'] ?? null,
            'delivery_slot' => $data['delivery_slot'] ?? null,
            'delivery_method' => $data['delivery_method'] ?? 'standard',
            'fee_xof' => $data['fee_xof'] ?? 0,
            'fee_payer' => $data['fee_payer'] ?? 'customer',
            'cod_method' => $data['cod_method'] ?? null,
            'cod_amount_xof' => $data['cod_amount_xof'] ?? null,
            'instructions' => $data['instructions'] ?? null,
            'recipient_name' => $data['recipient_name'] ?? null,
            'recipient_phone' => $data['recipient_phone'] ?? null,
            'scheduled_at' => $data['scheduled_at'] ?? null,
        ]);
    }

    /**
     * Transition de statut avec historique + synchro commande + diffusion.
     *
     * @throws ValidationException
     */
    public function transition(Delivery $delivery, string $to, ?int $actorId = null, string $actorType = 'system', ?string $note = null, ?float $lat = null, ?float $lng = null): Delivery
    {
        $from = $delivery->status;

        if (! in_array($to, self::TRANSITIONS[$from] ?? [], true)) {
            throw ValidationException::withMessages([
                'status' => "Transition {$from} → {$to} non autorisée.",
            ]);
        }

        DB::transaction(function () use ($delivery, $to, $actorId, $actorType, $note, $lat, $lng) {
            $attributes = ['status' => $to];

            if ($to === Delivery::STATUS_PICKED_UP) {
                $attributes['picked_up_at'] = now();
            }
            if ($to === Delivery::STATUS_DELIVERED) {
                $attributes['delivered_at'] = now();
            }

            $delivery->update($attributes);

            if ($to === Delivery::STATUS_DELIVERED && $delivery->courier_id) {
                Courier::whereKey($delivery->courier_id)->increment('completed_deliveries');
            }

            DeliveryStatusHistory::create([
                'delivery_id' => $delivery->id,
                'status' => $to,
                'actor_id' => $actorId,
                'actor_type' => $actorType,
                'latitude' => $lat,
                'longitude' => $lng,
                'note' => $note,
            ]);

            $this->syncOrder($delivery, $to);
        });

        event(new DeliveryStatusChanged($delivery->fresh(['courier.user', 'shop'])));

        // Notification client à chaque étape (COM-02/03).
        if ($delivery->client_id) {
            app(NotificationService::class)->notify(
                $delivery->client_id, 'delivery_'.$to,
                [
                    'tracking_number' => $delivery->tracking_number,
                    'status' => $to,
                    'shop_name' => $delivery->shop?->name,
                ]
            );
        }

        // Alerte commerçant : livraison effectuée (COM-03).
        if ($to === Delivery::STATUS_DELIVERED && $delivery->shop?->owner_id) {
            app(NotificationService::class)->notify(
                $delivery->shop->owner_id, 'delivery_completed',
                [
                    'tracking_number' => $delivery->tracking_number,
                    'shop_name' => $delivery->shop->name,
                ]
            );
        }

        return $delivery->fresh();
    }

    /** Attribue manuellement la livraison à un livreur (LIV-04 mode manuel). */
    public function assignManually(Delivery $delivery, int $courierId, int $actorId): Delivery
    {
        abort_unless(in_array($delivery->status, [Delivery::STATUS_PENDING, Delivery::STATUS_OFFERED], true), 422);

        return DB::transaction(function () use ($delivery, $courierId, $actorId) {
            $delivery->offers()->where('status', 'offered')->update(['status' => 'expired', 'responded_at' => now()]);
            $delivery->update(['status' => Delivery::STATUS_ASSIGNED, 'courier_id' => $courierId]);

            DeliveryStatusHistory::create([
                'delivery_id' => $delivery->id,
                'status' => Delivery::STATUS_ASSIGNED,
                'actor_id' => $actorId,
                'actor_type' => 'merchant',
                'note' => 'Attribution manuelle',
            ]);

            return $delivery;
        });
    }

    /** Le livreur accepte une offre : delivery → assigned. */
    public function acceptOffer(DeliveryOffer $offer, int $actorId): Delivery
    {
        $delivery = $offer->delivery;

        if ($offer->status !== 'offered' || $offer->expires_at->isPast()) {
            throw ValidationException::withMessages(['offer' => 'Cette offre a expiré.']);
        }
        if ($delivery->status !== Delivery::STATUS_OFFERED && $delivery->status !== Delivery::STATUS_PENDING) {
            throw ValidationException::withMessages(['offer' => 'Cette course a déjà été attribuée.']);
        }

        return DB::transaction(function () use ($offer, $delivery, $actorId) {
            $offer->update(['status' => 'accepted', 'responded_at' => now()]);
            $delivery->offers()
                ->where('id', '!=', $offer->id)
                ->where('status', 'offered')
                ->update(['status' => 'expired', 'responded_at' => now()]);

            $delivery->update([
                'status' => Delivery::STATUS_ASSIGNED,
                'courier_id' => $offer->courier_id,
            ]);

            DeliveryStatusHistory::create([
                'delivery_id' => $delivery->id,
                'status' => Delivery::STATUS_ASSIGNED,
                'actor_id' => $actorId,
                'actor_type' => 'courier',
                'note' => 'Course acceptée',
            ]);

            return $delivery;
        });
    }

    /** Synchronise le statut de la commande liée avec celui de la livraison. */
    private function syncOrder(Delivery $delivery, string $to): void
    {
        $order = $delivery->order;
        if (! $order) {
            return;
        }

        $map = [
            Delivery::STATUS_PICKED_UP => Order::STATUS_PICKED_UP,
            Delivery::STATUS_IN_TRANSIT => Order::STATUS_IN_TRANSIT,
            Delivery::STATUS_DELIVERED => Order::STATUS_DELIVERED,
            Delivery::STATUS_FAILED => Order::STATUS_FAILED,
            Delivery::STATUS_CANCELLED => Order::STATUS_CANCELLED,
            Delivery::STATUS_RETURNED => Order::STATUS_RETURNED,
        ];

        // Échec avant enlèvement (attribution impossible, annulation livreur) :
        // la commande reste confirmée — la boutique peut réattribuer ou annuler.
        if ($to === Delivery::STATUS_FAILED && $delivery->picked_up_at === null) {
            return;
        }

        $orderStatus = $map[$to] ?? null;
        if (! $orderStatus || $order->status === $orderStatus) {
            return;
        }

        $order->update([
            'status' => $orderStatus,
            'delivery_id' => $delivery->id,
        ]);

        if ($to === Delivery::STATUS_DELIVERED) {
            // Encaissement à la livraison : la commande est soldée.
            if ($order->payment_method === 'cash_on_delivery' && $order->payment_status === 'unpaid') {
                $order->update(['payment_status' => 'paid']);
            }

            // Règlement : séquestre libéré, commission, portefeuille boutique (PAI/ABO).
            app(SettlementService::class)->settleOrder($order);

            // Gains livreur : frais de livraison vers son portefeuille.
            if ($delivery->fee_xof > 0 && $delivery->courier_id) {
                app(WalletService::class)
                    ->creditCourier($delivery->courier_id, $delivery->fee_xof, 'delivery_earning', $delivery);
            }
        }

        if ($delivery->courier_id) {
            $order->statusHistories()->create([
                'from_status' => null,
                'to_status' => $orderStatus,
                'actor_type' => 'courier',
                'note' => 'Synchronisé depuis la livraison '.$delivery->tracking_number,
            ]);
        }
    }

    private function trackingNumber(): string
    {
        do {
            $number = 'TRK-'.now()->format('Y').'-'.strtoupper(Str::random(6));
        } while (Delivery::where('tracking_number', $number)->exists());

        return $number;
    }

    private function shortCode(): string
    {
        do {
            $code = strtoupper(Str::random(6));
        } while (Delivery::where('short_code', $code)->exists());

        return $code;
    }

    private function slotToDateTime(?string $slot): ?Carbon
    {
        return match ($slot) {
            'morning' => now()->setTime(8, 0),
            'afternoon' => now()->setTime(14, 0),
            'evening' => now()->setTime(18, 0),
            default => null,
        };
    }
}
