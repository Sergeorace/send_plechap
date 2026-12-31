<?php

namespace App\Modules\Reports\Services;

use App\Models\User;
use App\Modules\Couriers\Models\Courier;
use App\Modules\Deliveries\Models\Delivery;
use App\Modules\Deliveries\Models\DeliveryOffer;
use App\Modules\Orders\Models\Order;
use App\Modules\Orders\Models\OrderItem;
use App\Modules\Reviews\Models\Dispute;
use App\Modules\Shops\Models\Shop;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;

/**
 * Rapports et indicateurs (RAP) : commerçant, livreur, administrateur.
 * Agrégations SQL sur les commandes/livraisons de la période demandée.
 */
class ReportService
{
    /**
     * Tableau de bord commerçant (RAP-01) : statuts, CA, top articles,
     * fonds en attente, taux de réussite, délai moyen, zones, livreurs.
     */
    public function merchant(Shop $shop, ?Carbon $from, ?Carbon $to): array
    {
        $from ??= now()->subDays(30)->startOfDay();
        $to ??= now()->endOfDay();

        $orders = Order::where('shop_id', $shop->id)->whereBetween('created_at', [$from, $to]);

        $byStatus = (clone $orders)->select('status', DB::raw('COUNT(*) as total'), DB::raw('SUM(subtotal_xof + delivery_fee_xof) as amount'))
            ->groupBy('status')->get()->keyBy('status');

        $delivered = (clone $orders)->where('status', 'delivered');
        $revenue = (int) (clone $delivered)->sum(DB::raw('subtotal_xof + delivery_fee_xof'));
        $total = (clone $orders)->count();
        $deliveredCount = (clone $delivered)->count();

        // Délai moyen de livraison en jours (calcul PHP, portable MySQL/SQLite).
        $avgDelay = null;
        $timed = Delivery::whereIn('order_id', (clone $delivered)->select('id'))
            ->whereNotNull('picked_up_at')->whereNotNull('delivered_at')
            ->get(['picked_up_at', 'delivered_at']);
        if ($timed->isNotEmpty()) {
            $avgDelay = $timed->avg(fn ($d) => $d->picked_up_at->diffInMinutes($d->delivered_at) / 1440);
        }

        // Fonds en attente : livrés non encore reversés (escrow/wallet côté paiements).
        $pendingFunds = (int) (clone $delivered)
            ->whereNotExists(fn ($q) => $q->from('escrows')
                ->whereColumn('escrows.order_id', 'orders.id')
                ->where('escrows.status', 'released'))
            ->sum(DB::raw('subtotal_xof - COALESCE(discount_xof,0)'));

        $topProducts = OrderItem::query()
            ->join('orders', 'order_items.order_id', '=', 'orders.id')
            ->where('orders.shop_id', $shop->id)
            ->whereBetween('orders.created_at', [$from, $to])
            ->where('orders.status', '!=', 'cancelled')
            ->select('order_items.product_id', 'order_items.title as product_name', DB::raw('SUM(order_items.quantity) as qty'), DB::raw('SUM(order_items.unit_price_xof * order_items.quantity) as revenue'))
            ->groupBy('order_items.product_id', 'order_items.title')
            ->orderByDesc('qty')->limit(10)->get();

        $courierPerf = Delivery::query()
            ->where('shop_id', $shop->id)
            ->whereBetween('created_at', [$from, $to])
            ->whereNotNull('courier_id')
            ->select('courier_id', DB::raw('COUNT(*) as courses'), DB::raw('SUM(CASE WHEN status = "delivered" THEN 1 ELSE 0 END) as delivered'))
            ->groupBy('courier_id')->get()
            ->map(fn ($r) => [
                'courier_id' => $r->courier_id,
                'courses' => (int) $r->courses,
                'success_rate' => $r->courses ? round($r->delivered / $r->courses * 100, 1) : 0,
            ]);

        // Zones actives : quartiers des adresses de livraison des commandes.
        $zones = (clone $orders)->where('status', '!=', 'cancelled')
            ->select(DB::raw("json_extract(delivery_address_snapshot, '$.neighborhood') as zone"), DB::raw('COUNT(*) as total'))
            ->whereNotNull('delivery_address_snapshot')
            ->groupBy('zone')->orderByDesc('total')->limit(10)->get()
            ->map(fn ($r) => ['zone' => $r->zone ?? 'Inconnue', 'orders' => (int) $r->total])->values();

        return [
            'period' => ['from' => $from->toDateString(), 'to' => $to->toDateString()],
            'orders_total' => $total,
            'orders_by_status' => $byStatus->map(fn ($r) => ['count' => (int) $r->total, 'amount_xof' => (int) $r->amount])->all(),
            'revenue_xof' => $revenue,
            'success_rate' => $total ? round($deliveredCount / $total * 100, 1) : 0,
            'avg_delivery_days' => $avgDelay !== null ? round((float) $avgDelay, 2) : null,
            'pending_funds_xof' => $pendingFunds,
            'top_products' => $topProducts->map(fn ($p) => [
                'product_id' => $p->product_id,
                'name' => $p->product_name,
                'quantity' => (int) $p->qty,
                'revenue_xof' => (int) $p->revenue,
            ])->values(),
            'couriers' => $courierPerf->values(),
            'active_zones' => $zones,
        ];
    }

    /**
     * Tableau de bord livreur (RAP-02) : courses et gains du jour,
     * taux d'acceptation, note, objectifs.
     */
    public function courier(int $courierId, ?Carbon $from, ?Carbon $to): array
    {
        $from ??= now()->startOfDay();
        $to ??= now()->endOfDay();

        $deliveries = Delivery::where('courier_id', $courierId)->whereBetween('created_at', [$from, $to]);

        $byStatus = (clone $deliveries)->select('status', DB::raw('COUNT(*) as total'))->groupBy('status')
            ->pluck('total', 'status');

        $today = Delivery::where('courier_id', $courierId)->whereBetween('created_at', [now()->startOfDay(), now()]);
        $offers = DeliveryOffer::where('courier_id', $courierId)
            ->whereBetween('created_at', [$from, $to]);

        $courier = Courier::find($courierId);

        return [
            'period' => ['from' => $from->toDateString(), 'to' => $to->toDateString()],
            'today' => [
                'deliveries' => (clone $today)->count(),
                'delivered' => (clone $today)->where('status', 'delivered')->count(),
                'earnings_xof' => (int) (clone $today)->where('status', 'delivered')->sum('fee_xof'),
            ],
            'period_deliveries' => (int) (clone $deliveries)->count(),
            'by_status' => $byStatus->map(fn ($v) => (int) $v)->all(),
            'acceptance_rate' => $this->acceptanceRate($courierId, $from, $to),
            'rating_average' => $courier?->rating_average,
            'rating_count' => $courier?->rating_count,
            'reliability_score' => $courier?->reliability_score,
        ];
    }

    /**
     * Vue administrateur (RAP-03) : volumes, finances, commissions,
     * litiges, acteurs actifs.
     */
    public function admin(?Carbon $from, ?Carbon $to): array
    {
        $from ??= now()->subDays(30)->startOfDay();
        $to ??= now()->endOfDay();

        $orders = Order::whereBetween('created_at', [$from, $to]);
        $deliveries = Delivery::whereBetween('created_at', [$from, $to]);

        return [
            'period' => ['from' => $from->toDateString(), 'to' => $to->toDateString()],
            'orders' => [
                'total' => (clone $orders)->count(),
                'delivered' => (clone $orders)->where('status', 'delivered')->count(),
                'revenue_xof' => (int) (clone $orders)->where('status', 'delivered')->sum(DB::raw('subtotal_xof + delivery_fee_xof')),
            ],
            'deliveries' => [
                'total' => (clone $deliveries)->count(),
                'delivered' => (clone $deliveries)->where('status', 'delivered')->count(),
                'failed' => (clone $deliveries)->where('status', 'failed')->count(),
            ],
            'finance' => [
                'commissions_xof' => (int) DB::table('commissions')->whereBetween('created_at', [$from, $to])->sum('amount_xof'),
                'payments_xof' => (int) DB::table('payments')->whereBetween('created_at', [$from, $to])->where('status', 'completed')->sum('amount_xof'),
            ],
            'disputes_open' => Dispute::whereIn('status', ['open', 'in_progress'])->count(),
            'actors' => [
                'shops_active' => Shop::where('status', 'active')->count(),
                'couriers_active' => Courier::where('status', 'active')->count(),
                'users_total' => User::count(),
            ],
            'demand_heatmap' => $this->demandHeatmap($from, $to),
        ];
    }

    /** Export CSV des commandes (RAP-05). */
    public function ordersCsv(Shop $shop, ?Carbon $from, ?Carbon $to): string
    {
        $from ??= now()->subDays(30)->startOfDay();
        $to ??= now()->endOfDay();

        $rows = Order::where('shop_id', $shop->id)->whereBetween('created_at', [$from, $to])
            ->orderBy('created_at')->get();

        $out = fopen('php://temp', 'r+');
        fputcsv($out, ['order_number', 'status', 'payment_method', 'payment_status', 'subtotal_xof', 'delivery_fee_xof', 'discount_xof', 'created_at']);
        foreach ($rows as $o) {
            fputcsv($out, [
                $o->order_number, $o->status, $o->payment_method, $o->payment_status,
                $o->subtotal_xof, $o->delivery_fee_xof, $o->discount_xof,
                $o->created_at?->toDateTimeString(),
            ]);
        }
        rewind($out);

        return stream_get_contents($out);
    }

    // ------------------------------------------------------------------

    private function acceptanceRate(int $courierId, Carbon $from, Carbon $to): ?float
    {
        $offers = DeliveryOffer::where('courier_id', $courierId)->whereBetween('created_at', [$from, $to]);
        $total = (clone $offers)->count();
        if (! $total) {
            return null;
        }

        $accepted = (clone $offers)->whereIn('status', ['accepted', 'expired'])->count();

        return round($accepted / $total * 100, 1);
    }

    /** Carte de chaleur : commandes par quartier (RAP-03/04). */
    private function demandHeatmap(Carbon $from, Carbon $to): array
    {
        return Order::whereBetween('created_at', [$from, $to])
            ->whereNotNull('delivery_address_snapshot')
            ->select(DB::raw("json_extract(delivery_address_snapshot, '$.neighborhood') as zone"), DB::raw('COUNT(*) as total'))
            ->groupBy('zone')->orderByDesc('total')->limit(20)->get()
            ->map(fn ($r) => ['zone' => $r->zone ?? 'Inconnue', 'orders' => (int) $r->total])->values()->all();
    }
}
