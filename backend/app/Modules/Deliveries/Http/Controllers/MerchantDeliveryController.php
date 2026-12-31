<?php

namespace App\Modules\Deliveries\Http\Controllers;

use App\Modules\Couriers\Models\Courier;
use App\Modules\Deliveries\Models\Delivery;
use App\Modules\Deliveries\Services\AttributionService;
use App\Modules\Deliveries\Services\DeliveryService;
use App\Modules\Orders\Models\Order;
use App\Modules\Shops\Models\Shop;
use App\Modules\Shops\Support\ShopAccess;
use App\Shared\Http\Controllers\ApiController;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/**
 * Livraisons côté commerçant : file, carte en direct, création manuelle, attribution (LIV).
 */
class MerchantDeliveryController extends ApiController
{
    public function __construct(
        private DeliveryService $deliveries,
        private AttributionService $attribution,
    ) {}

    /** GET /merchant/shops/{shop}/deliveries — livraisons de la boutique (SUI-09/LIV-09). */
    public function index(Request $request, Shop $shop): JsonResponse
    {
        ShopAccess::authorize($request->user(), $shop, 'orders.view');

        $data = $request->validate([
            'status' => ['sometimes', 'string', 'max:25'],
            'active_only' => ['sometimes', 'boolean'],
            'per_page' => ['sometimes', 'integer', 'min:1', 'max:100'],
        ]);

        $deliveries = $shop->deliveries()
            ->with(['courier.user:id,name', 'courier.availability', 'order:id,order_number'])
            ->when($data['status'] ?? null, fn ($q, $s) => $q->where('status', $s))
            ->when($data['active_only'] ?? false, fn ($q) => $q->whereIn('status', [
                Delivery::STATUS_PENDING, Delivery::STATUS_OFFERED, Delivery::STATUS_ASSIGNED,
                Delivery::STATUS_PICKED_UP, Delivery::STATUS_IN_TRANSIT, Delivery::STATUS_ARRIVED,
            ]))
            ->latest()
            ->paginate((int) ($data['per_page'] ?? 20));

        return $this->ok($deliveries->through(fn (Delivery $d) => $this->payload($d)));
    }

    /** GET /merchant/deliveries/{delivery} — détail + position livreur temps réel. */
    public function show(Request $request, Delivery $delivery): JsonResponse
    {
        ShopAccess::authorize($request->user(), $delivery->shop, 'orders.view');

        $delivery->load(['courier.user:id,name', 'courier.availability', 'order.items', 'statusHistories', 'shop.pickupCity', 'shop.pickupNeighborhood']);

        $lastPosition = $delivery->gpsPositions()->latest('recorded_at')->first();

        return $this->ok($this->payload($delivery, [
            'courier_position' => $lastPosition ? [
                'latitude' => $lastPosition->latitude,
                'longitude' => $lastPosition->longitude,
                'recorded_at' => $lastPosition->recorded_at->toIso8601String(),
                'age_seconds' => $lastPosition->recorded_at->diffInSeconds(now()),
            ] : null,
            'status_history' => $delivery->statusHistories->map(fn ($h) => [
                'status' => $h->status,
                'at' => $h->created_at?->toIso8601String(),
                'actor_type' => $h->actor_type,
            ])->values(),
        ]));
    }

    /**
     * POST /merchant/shops/{shop}/deliveries — livraison simple ou commande manuelle (LIV-01).
     */
    public function store(Request $request, Shop $shop): JsonResponse
    {
        ShopAccess::authorize($request->user(), $shop, 'orders.manage');

        $data = $request->validate([
            'order_id' => ['required', 'integer', 'exists:orders,id'],
            'assignment_mode' => ['sometimes', Rule::in(['auto', 'manual', 'private', 'partner'])],
            'pickup_address' => ['nullable', 'string', 'max:255'],
            'pickup_landmark' => ['nullable', 'string', 'max:150'],
            'pickup_latitude' => ['nullable', 'numeric'],
            'pickup_longitude' => ['nullable', 'numeric'],
            'dropoff_address' => ['nullable', 'string', 'max:255'],
            'dropoff_landmark' => ['nullable', 'string', 'max:150'],
            'dropoff_details' => ['nullable', 'string', 'max:1000'],
            'dropoff_latitude' => ['nullable', 'numeric'],
            'dropoff_longitude' => ['nullable', 'numeric'],
            'dropoff_place_code' => ['nullable', 'string', 'max:30'],
            'delivery_slot' => ['nullable', Rule::in(['morning', 'afternoon', 'evening', 'exact'])],
            'delivery_method' => ['sometimes', Rule::in(['standard', 'express'])],
            'fee_xof' => ['nullable', 'integer', 'min:0'],
            'cod_method' => ['nullable', Rule::in(['cash', 'tmoney', 'flooz'])],
            'cod_amount_xof' => ['nullable', 'integer', 'min:0'],
            'instructions' => ['nullable', 'string', 'max:1000'],
            'recipient_name' => ['nullable', 'string', 'max:120'],
            'recipient_phone' => ['nullable', 'string', 'max:20'],
            'scheduled_at' => ['nullable', 'date'],
            'courier_id' => ['nullable', 'integer', 'exists:couriers,id'],
        ]);

        $order = Order::where('shop_id', $shop->id)->findOrFail($data['order_id']);

        if ($order->delivery_id) {
            return $this->error('delivery_already_exists', 'Cette commande a déjà une livraison associée.', 409);
        }

        if ($order->status !== Order::STATUS_CONFIRMED) {
            return $this->error('order_not_confirmed', 'La commande doit être confirmée avant d’être livrée.', 422);
        }

        $delivery = $this->deliveries->createForOrder($order);

        // Attribution : manuelle si courier_id fourni, automatique sinon.
        if (! empty($data['courier_id'])) {
            $this->deliveries->assignManually($delivery, $data['courier_id'], $request->user()->id);
        } elseif (($data['assignment_mode'] ?? 'auto') === 'auto') {
            $this->attribution->offer($delivery);
        }

        return $this->created($this->payload($delivery->fresh(['courier.user', 'shop'])));
    }

    /** GET /merchant/deliveries/{delivery}/label — données étiquette colis (LIV-02 ; QR côté client). */
    public function label(Request $request, Delivery $delivery): JsonResponse
    {
        ShopAccess::authorize($request->user(), $delivery->shop, 'orders.view');

        return $this->ok([
            'tracking_number' => $delivery->tracking_number,
            'short_code' => $delivery->short_code,
            'tracking_url' => rtrim(config('app.url'), '/').'/suivi/'.$delivery->tracking_number,
            'recipient_name' => $delivery->recipient_name,
            'dropoff_zone' => $delivery->dropoff_landmark,
            'shop' => $delivery->shop?->name,
            'qr_payload' => $delivery->tracking_number,
        ]);
    }

    /** POST /merchant/deliveries/{delivery}/assign — attribution manuelle (LIV-04). */
    public function assign(Request $request, Delivery $delivery): JsonResponse
    {
        ShopAccess::authorize($request->user(), $delivery->shop, 'deliveries.assign');

        $data = $request->validate(['courier_id' => ['required', 'integer', 'exists:couriers,id']]);

        abort_unless(Courier::whereKey($data['courier_id'])->where('status', 'active')->exists(), 422, 'Livreur non éligible.');

        $this->deliveries->assignManually($delivery, $data['courier_id'], $request->user()->id);

        return $this->ok($this->payload($delivery->fresh(['courier.user', 'shop'])));
    }

    /** POST /merchant/deliveries/{delivery}/cancel — annulation par la boutique. */
    public function cancel(Request $request, Delivery $delivery): JsonResponse
    {
        ShopAccess::authorize($request->user(), $delivery->shop, 'orders.manage');

        $data = $request->validate(['reason' => ['nullable', 'string', 'max:255']]);

        $this->deliveries->transition(
            $delivery, Delivery::STATUS_CANCELLED, $request->user()->id, 'merchant',
            $data['reason'] ?? 'Annulation par la boutique'
        );

        return $this->ok($this->payload($delivery->fresh()));
    }

    public function reschedule(Request $request, Delivery $delivery): JsonResponse
    {
        ShopAccess::authorize($request->user(), $delivery->shop, 'orders.manage');

        abort_unless($delivery->status === Delivery::STATUS_FAILED, 422, 'Seule une livraison en échec peut être reprogrammée.');

        $data = $request->validate([
            'scheduled_at' => ['nullable', 'date'],
            'delivery_slot' => ['nullable', Rule::in(['morning', 'afternoon', 'evening', 'exact'])],
        ]);

        $delivery->update([
            'attempt_no' => $delivery->attempt_no + 1,
            'status' => Delivery::STATUS_PENDING,
            'courier_id' => null,
            'scheduled_at' => $data['scheduled_at'] ?? $delivery->scheduled_at,
            'delivery_slot' => $data['delivery_slot'] ?? $delivery->delivery_slot,
        ]);

        $delivery->statusHistories()->create([
            'status' => Delivery::STATUS_PENDING,
            'actor_id' => $request->user()->id,
            'actor_type' => 'user',
            'note' => 'Reprogrammation – tentative '.$delivery->attempt_no,
        ]);

        return $this->ok($this->payload($delivery->fresh()));
    }

    private function payload(Delivery $d, array $extra = []): array
    {
        return array_merge([
            'id' => $d->id,
            'attempt_no' => $d->attempt_no,
            'order_id' => $d->order_id,
            'tracking_number' => $d->tracking_number,
            'short_code' => $d->short_code,
            'status' => $d->status,
            'type' => $d->type,
            'assignment_mode' => $d->assignment_mode,
            'fee_xof' => $d->fee_xof,
            'cod_amount_xof' => $d->cod_amount_xof,
            'delivery_slot' => $d->delivery_slot,
            'delivery_method' => $d->delivery_method,
            'scheduled_at' => $d->scheduled_at?->toIso8601String(),
            'picked_up_at' => $d->picked_up_at?->toIso8601String(),
            'delivered_at' => $d->delivered_at?->toIso8601String(),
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
                'latitude' => $d->dropoff_latitude,
                'longitude' => $d->dropoff_longitude,
            ],
            'courier' => $d->courier ? [
                'id' => $d->courier->id,
                'first_name' => explode(' ', $d->courier->user->name)[0] ?? null,
                'vehicle_type' => $d->courier->vehicle_type,
                'plate_number' => $d->courier->plate_number,
                'rating_average' => $d->courier->rating_average,
                'is_online' => $d->courier->availability?->status === 'online',
                'position' => $d->courier->availability ? [
                    'latitude' => $d->courier->availability->latitude,
                    'longitude' => $d->courier->availability->longitude,
                    'last_seen_at' => $d->courier->availability->last_seen_at?->toIso8601String(),
                ] : null,
            ] : null,
            'order_number' => $d->order?->order_number,
            'created_at' => $d->created_at?->toIso8601String(),
        ], $extra);
    }
}
