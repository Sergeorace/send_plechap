<?php

namespace App\Modules\Deliveries\Events;

use App\Modules\Deliveries\Models\DeliveryOffer;
use Illuminate\Broadcasting\PrivateChannel;
use Illuminate\Contracts\Broadcasting\ShouldBroadcast;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

/**
 * Nouvelle offre de course pour un livreur — compte à rebours 60 s (LVR-01).
 */
class DeliveryOfferCreated implements ShouldBroadcast
{
    use Dispatchable, SerializesModels;

    public function __construct(public DeliveryOffer $offer) {}

    /** @return array<int, Channel> */
    public function broadcastOn(): array
    {
        $courierUserId = $this->offer->courier?->user_id;

        return $courierUserId ? [new PrivateChannel('courier.'.$courierUserId)] : [];
    }

    public function broadcastAs(): string
    {
        return 'delivery.offer';
    }

    public function broadcastWith(): array
    {
        $delivery = $this->offer->delivery;

        return [
            'offer_id' => $this->offer->id,
            'delivery_id' => $delivery->id,
            'round' => $this->offer->round,
            'score' => $this->offer->score,
            'expires_at' => $this->offer->expires_at?->toIso8601String(),
            'seconds_left' => $this->offer->expires_at
                ? max(0, now()->diffInSeconds($this->offer->expires_at, false))
                : 0,
            'pickup' => [
                'address' => $delivery->pickup_address,
                'landmark' => $delivery->pickup_landmark,
                'latitude' => $delivery->pickup_latitude,
                'longitude' => $delivery->pickup_longitude,
            ],
            'dropoff' => [
                'address' => $delivery->dropoff_address,
                'landmark' => $delivery->dropoff_landmark,
                'latitude' => $delivery->dropoff_latitude,
                'longitude' => $delivery->dropoff_longitude,
            ],
            'fee_xof' => $delivery->fee_xof,
            'cod_amount_xof' => $delivery->cod_amount_xof,
            'delivery_method' => $delivery->delivery_method,
        ];
    }
}
