<?php

namespace App\Modules\Reports\Http\Controllers;

use App\Modules\Couriers\Models\Courier;
use App\Modules\Reports\Services\ReportService;
use App\Shared\Http\Controllers\ApiController;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * Rapports livreur (RAP-02) : courses, gains, taux d'acceptation, note.
 */
class CourierReportController extends ApiController
{
    public function __construct(private ReportService $reports) {}

    /** GET /courier/reports — tableau de bord du livreur connecté. */
    public function show(Request $request): JsonResponse
    {
        $courier = Courier::where('user_id', $request->user()->id)->firstOrFail();

        $data = $request->validate([
            'from' => ['sometimes', 'date'],
            'to' => ['sometimes', 'date', 'after_or_equal:from'],
        ]);

        $from = isset($data['from']) ? Carbon::parse($data['from'])->startOfDay() : null;
        $to = isset($data['to']) ? Carbon::parse($data['to'])->endOfDay() : null;

        return $this->ok($this->reports->courier($courier->id, $from, $to));
    }
}
