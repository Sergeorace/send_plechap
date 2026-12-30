<?php

namespace App\Modules\Deliveries\Events;

use App\Modules\Deliveries\Models\Delivery;
use App\Modules\Deliveries\Models\GpsPosition;
use Illuminate\Broadcasting\Channel;
use Illuminate\Broadcasting\PrivateChannel;
use Illuminate\Contracts\Broadcasting\ShouldBroadcast;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

/**
 * Position GPS du livreur — poussée toutes les 5-10 s pendant une mission (SUI-02).
 */
class CourierLocationUpdated implements ShouldBroadcast
{
    use Dispatchable, SerializesModels;

    public function __construct(
        public GpsPosition $position,
        public ?Delivery $delivery = null,
    ) {}

    /** @return array<int, Channel> */
    public function broadcastOn(): array
    {
        $channels = [];

        if ($this->delivery) {
            // Position visible par le client via le code de suivi et par la boutique.
            $channels[] = new Channel('track.'.$this->delivery->tracking_number);
            if ($this->delivery->shop_id) {
                $channels[] = new PrivateChannel('shop.'.$this->delivery->shop_id);
            }
        }
        if ($this->position->courier?->user_id) {
            $channels[] = new PrivateChannel('courier.'.$this->position->courier->user_id);
        }

        return $channels;
    }

    public function broadcastAs(): string
    {
        return 'courier.location';
    }

    public function broadcastWith(): array
    {
        return [
            'delivery_id' => $this->delivery?->id,
            'tracking_number' => $this->delivery?->tracking_number,
            'latitude' => (float) $this->position->latitude,
            'longitude' => (float) $this->position->longitude,
            'accuracy_meters' => $this->position->accuracy_meters,
            'speed_mps' => $this->position->speed_mps,
            'heading' => $this->position->heading,
            'recorded_at' => $this->position->recorded_at?->toIso8601String(),
        ];
    }
}
