<?php

namespace App\Modules\Reviews\Services;

use App\Models\User;
use App\Modules\Deliveries\Models\Delivery;
use App\Modules\Deliveries\Models\Incident;

class ReliabilityService
{
    /** Score 0-100 d'un client à partir de ses livraisons et incidents (CNF-07). */
    public function forUser(User $user): array
    {
        $deliveries = Delivery::where('client_id', $user->id)->get();
        $orderIds = $deliveries->pluck('order_id')->filter()->unique();

        $completed = $deliveries->where('status', Delivery::STATUS_DELIVERED)->count();
        $failed = $deliveries->where('status', Delivery::STATUS_FAILED)->count();
        $cancelled = $deliveries->where('status', Delivery::STATUS_CANCELLED)->count();
        $incidents = $orderIds->isEmpty()
            ? 0
            : Incident::whereIn('order_id', $orderIds)->count();

        $score = max(0, min(100, 100 - ($failed * 20) - ($cancelled * 15) - ($incidents * 10)));

        return [
            'score' => $score,
            'completed' => $completed,
            'failed' => $failed,
            'cancelled' => $cancelled,
            'incidents' => $incidents,
        ];
    }
}