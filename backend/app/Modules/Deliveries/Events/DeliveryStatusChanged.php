<?php

namespace App\Modules\Deliveries\Events;

use App\Modules\Deliveries\Models\Delivery;
use Illuminate\Broadcasting\Channel;
use Illuminate\Broadcasting\PrivateChannel;
use Illuminate\Contracts\Broadcasting\ShouldBroadcast;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

/**
 * Changement de statut d'une livraison — suivi public par code de suivi (SUI-02/04).
 * Le code de suivi fait office de secret : canal public `track.{tracking_number}`.
 */
class DeliveryStatusChanged implements ShouldBroadcast
{
    use Dispatchable, SerializesModels;

    public function __construct(public Delivery $delivery) {}

    /** @return array<int, Channel> */
    public function broadcastOn(): array
    {
        $channels = [new Channel('track.'.$this->delivery->tracking_number)];

        if ($this->delivery->shop_id) {
            $channels[] = new PrivateChannel('shop.'.$this->delivery->shop_id);
        }
        if ($this->delivery->courier?->user_id) {
            $channels[] = new PrivateChannel('courier.'.$this->delivery->courier->user_id);
        }

        return $channels;
    }

    public function broadcastAs(): string
    {
        return 'delivery.status';
    }

    public function broadcastWith(): array
    {
        $courier = $this->delivery->courier;

        return [
            'tracking_number' => $this->delivery->tracking_number,
            'status' => $this->delivery->status,
            'delivery_id' => $this->delivery->id,
            'courier' => $courier ? [
                'first_name' => explode(' ', $courier->user->name)[0] ?? null,
                'vehicle_type' => $courier->vehicle_type,
                'plate_number' => $courier->plate_number,
                'rating_average' => $courier->rating_average,
            ] : null,
            'picked_up_at' => $this->delivery->picked_up_at?->toIso8601String(),
            'delivered_at' => $this->delivery->delivered_at?->toIso8601String(),
            'at' => now()->toIso8601String(),
        ];
    }
}
