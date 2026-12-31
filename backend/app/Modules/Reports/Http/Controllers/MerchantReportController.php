<?php

namespace App\Modules\Reports\Http\Controllers;

use App\Modules\Reports\Services\ReportService;
use App\Modules\Shops\Models\Shop;
use App\Modules\Shops\Support\ShopAccess;
use App\Shared\Http\Controllers\ApiController;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Rapports commerçant (RAP-01/05) : tableau de bord + export CSV.
 */
class MerchantReportController extends ApiController
{
    public function __construct(private ReportService $reports) {}

    /** GET /merchant/shops/{shop}/reports — indicateurs de la boutique. */
    public function show(Request $request, Shop $shop): JsonResponse
    {
        ShopAccess::authorize($request->user(), $shop, 'view_reports');

        $period = $this->period($request);

        return $this->ok($this->reports->merchant($shop, $period[0], $period[1]));
    }

    /** GET /merchant/shops/{shop}/reports/orders.csv — export CSV (RAP-05). */
    public function exportOrders(Request $request, Shop $shop): StreamedResponse
    {
        ShopAccess::authorize($request->user(), $shop, 'view_reports');

        $period = $this->period($request);
        $csv = $this->reports->ordersCsv($shop, $period[0], $period[1]);

        return response()->streamDownload(function () use ($csv) {
            echo $csv;
        }, 'commandes-'.$shop->slug.'-'.now()->format('Ymd').'.csv', [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ]);
    }

    /** @return array{0:?Carbon,1:?Carbon} */
    private function period(Request $request): array
    {
        $data = $request->validate([
            'from' => ['sometimes', 'date'],
            'to' => ['sometimes', 'date', 'after_or_equal:from'],
        ]);

        return [
            isset($data['from']) ? Carbon::parse($data['from'])->startOfDay() : null,
            isset($data['to']) ? Carbon::parse($data['to'])->endOfDay() : null,
        ];
    }
}
