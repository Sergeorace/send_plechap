<?php

namespace App\Modules\Support\Http\Controllers;

use App\Models\User;
use App\Modules\Deliveries\Models\Delivery;
use App\Modules\Products\Models\Product;
use App\Modules\Reviews\Models\Review;
use App\Modules\Shops\Models\Shop;
use App\Modules\Support\Models\Report;
use App\Shared\Http\Controllers\ApiController;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/**
 * Signalement d'abus (SUP-05) : boutique, article, utilisateur, avis.
 */
class AbuseReportController extends ApiController
{
    /** POST /reports — signaler un contenu. */
    public function store(Request $request): JsonResponse
    {
        $data = $request->validate([
            'target_type' => ['required', Rule::in(['shop', 'product', 'user', 'review', 'delivery'])],
            'target_id' => ['required', 'integer'],
            'reason' => ['required', 'string', 'max:100'],
            'description' => ['nullable', 'string', 'max:2000'],
        ]);

        $target = $this->resolveTarget($data['target_type'], (int) $data['target_id']);
        abort_unless($target, 404, 'Cible introuvable.');

        // Anti-doublon : un signalement en attente par (auteur, cible).
        $exists = Report::where('reporter_id', $request->user()->id)
            ->where('target_type', $data['target_type'])
            ->where('target_id', $data['target_id'])
            ->where('status', 'pending')
            ->exists();
        if ($exists) {
            return $this->error('duplicate_report', 'Vous avez déjà signalé cet élément.', 422);
        }

        $report = Report::create([
            'reporter_id' => $request->user()->id,
            'target_type' => $data['target_type'],
            'target_id' => $data['target_id'],
            'reason' => $data['reason'],
            'description' => $data['description'] ?? null,
            'status' => 'pending',
        ]);

        // Un avis signalé passe en file de modération (EVA-04).
        if ($data['target_type'] === 'review') {
            Review::whereKey($data['target_id'])->update(['status' => 'reported']);
        }

        return $this->created(['id' => $report->id, 'status' => $report->status]);
    }

    /** GET /reports/mine — mes signalements. */
    public function mine(Request $request): JsonResponse
    {
        $reports = Report::where('reporter_id', $request->user()->id)
            ->latest()->paginate(20);

        return $this->ok($reports->through(fn (Report $r) => [
            'id' => $r->id,
            'target_type' => $r->target_type,
            'target_id' => $r->target_id,
            'reason' => $r->reason,
            'status' => $r->status,
            'resolution' => $r->resolution,
            'created_at' => $r->created_at?->toIso8601String(),
        ]));
    }

    /** GET /admin/reports — file de modération des signalements. */
    public function adminIndex(Request $request): JsonResponse
    {
        $data = $request->validate([
            'status' => ['sometimes', Rule::in(['pending', 'reviewed', 'actioned', 'dismissed'])],
        ]);

        $reports = Report::with(['reporter:id,name', 'reviewer:id,name'])
            ->when($data['status'] ?? null, fn ($q, $s) => $q->where('status', $s))
            ->latest()->paginate(30);

        return $this->ok($reports->through(fn (Report $r) => [
            'id' => $r->id,
            'target_type' => $r->target_type,
            'target_id' => $r->target_id,
            'reason' => $r->reason,
            'description' => $r->description,
            'status' => $r->status,
            'reporter' => $r->reporter ? ['id' => $r->reporter->id, 'name' => $r->reporter->name] : null,
            'resolution' => $r->resolution,
            'created_at' => $r->created_at?->toIso8601String(),
        ]));
    }

    /** POST /admin/reports/{report}/resolve — traiter un signalement. */
    public function resolve(Request $request, Report $report): JsonResponse
    {
        $data = $request->validate([
            'status' => ['required', Rule::in(['reviewed', 'actioned', 'dismissed'])],
            'resolution' => ['nullable', 'string', 'max:2000'],
        ]);

        $report->update([
            'status' => $data['status'],
            'resolution' => $data['resolution'] ?? null,
            'reviewed_by' => $request->user()->id,
        ]);

        return $this->ok(['status' => $report->status]);
    }

    private function resolveTarget(string $type, int $id): mixed
    {
        return match ($type) {
            'shop' => Shop::find($id),
            'product' => Product::find($id),
            'user' => User::find($id),
            'review' => Review::find($id),
            'delivery' => Delivery::find($id),
            default => null,
        };
    }
}
