<?php

namespace App\Modules\Administration\Http\Controllers;

use App\Modules\Couriers\Models\Courier;
use App\Modules\Deliveries\Models\Delivery;
use App\Shared\Http\Controllers\ApiController;
use Illuminate\Http\JsonResponse;

class AdminOpsController extends ApiController
{
    /** GET /admin/ops/alerts — pilotage opérationnel (RAP-04). */
    public function alerts(): JsonResponse
    {
        $activeStatuses = [
            Delivery::STATUS_ASSIGNED,
            Delivery::STATUS_PICKED_UP,
            Delivery::STATUS_IN_TRANSIT,
            Delivery::STATUS_ARRIVED,
        ];

        $late = Delivery::whereIn('status', $activeStatuses)
            ->where('updated_at', '<', now()->subMinutes(30))
            ->count();

        $inactiveWithActive = Delivery::whereIn('status', $activeStatuses)
            ->whereIn('courier_id', Courier::where('status', '!=', Courier::STATUS_ACTIVE)->pluck('id'))
            ->count();

        $availableCouriers = Courier::where('status', Courier::STATUS_ACTIVE)
            ->whereHas('availability', fn ($q) => $q->where('status', 'online'))
            ->count();

        $waiting = Delivery::whereIn('status', [Delivery::STATUS_PENDING, Delivery::STATUS_OFFERED])->count();

        $cashGap = Delivery::where('status', Delivery::STATUS_DELIVERED)
            ->where('cod_amount_xof', '>', 0)
            ->where(function ($query) {
                $query->whereNull('collected_amount_xof')
                    ->orWhereColumn('collected_amount_xof', '!=', 'cod_amount_xof');
            })
            ->count();

        $alerts = array_values(array_filter([
            $late > 0 ? ['key' => 'late_deliveries', 'count' => $late, 'severity' => 'warning'] : null,
            $inactiveWithActive > 0 ? ['key' => 'inactive_courier_active_delivery', 'count' => $inactiveWithActive, 'severity' => 'critical'] : null,
            $waiting > 0 && $availableCouriers === 0 ? ['key' => 'no_courier_available', 'count' => $waiting, 'severity' => 'critical'] : null,
            $cashGap > 0 ? ['key' => 'cash_gap', 'count' => $cashGap, 'severity' => 'warning'] : null,
        ]));

        return $this->ok([
            'generated_at' => now()->toIso8601String(),
            'metrics' => [
                'late_deliveries' => $late,
                'inactive_couriers_with_active_delivery' => $inactiveWithActive,
                'waiting_deliveries' => $waiting,
                'available_couriers' => $availableCouriers,
                'cash_gap_deliveries' => $cashGap,
            ],
            'alerts' => $alerts,
        ]);
    }
}