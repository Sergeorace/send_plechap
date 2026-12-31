<?php

namespace App\Modules\Reports\Http\Controllers;

use App\Modules\Reports\Services\ReportService;
use App\Shared\Http\Controllers\ApiController;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * Rapports administrateur (RAP-03/04) : volumes, finances, litiges,
 * acteurs actifs, carte de chaleur des demandes.
 */
class AdminReportController extends ApiController
{
    public function __construct(private ReportService $reports) {}

    /** GET /admin/reports/overview — vue d'ensemble de la plateforme. */
    public function overview(Request $request): JsonResponse
    {
        $data = $request->validate([
            'from' => ['sometimes', 'date'],
            'to' => ['sometimes', 'date', 'after_or_equal:from'],
        ]);

        $from = isset($data['from']) ? Carbon::parse($data['from'])->startOfDay() : null;
        $to = isset($data['to']) ? Carbon::parse($data['to'])->endOfDay() : null;

        return $this->ok($this->reports->admin($from, $to));
    }
}
