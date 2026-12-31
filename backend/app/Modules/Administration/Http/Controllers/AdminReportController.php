<?php

namespace App\Modules\Administration\Http\Controllers;

use App\Modules\Support\Models\Report;
use App\Shared\Http\Controllers\ApiController;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class AdminReportController extends ApiController
{
    /** GET /admin/reports — file des signalements (ART-07). */
    public function index(): JsonResponse
    {
        $reports = Report::with(['reporter:id,name', 'target'])
            ->orderBy('created_at')
            ->get();

        return $this->ok($reports);
    }

    /** POST /admin/reports/{report}/action — masquer, archiver ou rejeter. */
    public function action(Request $request, Report $report): JsonResponse
    {
        $data = $request->validate([
            'action' => ['required', Rule::in(['hide', 'archive', 'dismiss'])],
            'resolution' => ['nullable', 'string', 'max:500'],
        ]);

        $report->update([
            'status' => $data['action'] === 'dismiss' ? 'dismissed' : 'actioned',
            'reviewed_by' => $request->user()->id,
            'resolution' => $data['resolution'] ?? match ($data['action']) {
                'hide' => 'Produit masqué',
                'archive' => 'Produit archivé',
                default => 'Signalement rejeté',
            },
        ]);

        if ($report->target_type === 'product' && $report->target) {
            $targetStatus = match ($data['action']) {
                'hide' => 'hidden',
                'archive' => 'archived',
                default => $report->target->status,
            };
            $report->target->update(['status' => $targetStatus]);
        }

        return $this->ok($report->fresh(['target']));
    }
}