<?php

namespace App\Modules\Reviews\Http\Controllers;

use App\Modules\Payments\Models\Payment;
use App\Modules\Payments\Services\PaymentService;
use App\Modules\Reviews\Models\Dispute;
use App\Shared\Http\Controllers\ApiController;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

/**
 * Arbitrage administrateur des litiges (INC-06) : remboursement,
 * indemnisation ou rejet — avec SLA et historique de décision.
 */
class AdminDisputeController extends ApiController
{
    public function __construct(private PaymentService $payments) {}

    /** GET /admin/disputes — file de traitement (filtres statut/SLA). */
    public function index(Request $request): JsonResponse
    {
        $data = $request->validate([
            'status' => ['sometimes', Rule::in(['open', 'under_review', 'resolved', 'closed'])],
            'sla_breached' => ['sometimes', 'boolean'],
            'per_page' => ['sometimes', 'integer', 'min:1', 'max:100'],
        ]);

        $disputes = Dispute::with(['order:id,order_number', 'delivery:id,tracking_number', 'opener:id,name'])
            ->when($data['status'] ?? null, fn ($q, $s) => $q->where('status', $s))
            ->when($data['sla_breached'] ?? false, fn ($q) => $q
                ->where('sla_due_at', '<', now())->whereIn('status', ['open', 'under_review']))
            ->latest()
            ->paginate((int) ($data['per_page'] ?? 20));

        return $this->ok($disputes->through(fn (Dispute $d) => [
            'id' => $d->id,
            'reference' => $d->reference,
            'status' => $d->status,
            'reason' => $d->reason,
            'opened_by_type' => $d->opened_by_type,
            'sla_due_at' => $d->sla_due_at?->toIso8601String(),
            'sla_breached' => $d->sla_due_at?->isPast() && in_array($d->status, ['open', 'under_review'], true),
            'order_number' => $d->order?->order_number,
            'tracking_number' => $d->delivery?->tracking_number,
            'opener' => $d->opener?->name,
            'created_at' => $d->created_at?->toIso8601String(),
        ]));
    }

    /**
     * POST /admin/disputes/{dispute}/resolve — décision arbitrale (INC-06).
     * refund → remboursement du paiement ; compensate → indemnisation ;
     * sanction/reject → simple clôture.
     */
    public function resolve(Request $request, Dispute $dispute): JsonResponse
    {
        abort_if(in_array($dispute->status, ['resolved', 'closed'], true), 422, 'Litige déjà arbitré.');

        $data = $request->validate([
            'decision' => ['required', Rule::in(['refund', 'compensate', 'sanction', 'reject'])],
            'resolution' => ['required', 'string', 'max:2000'],
            'refund_amount_xof' => ['nullable', 'integer', 'min:1', 'required_if:decision,refund'],
            'compensation_xof' => ['nullable', 'integer', 'min:1', 'required_if:decision,compensate'],
        ]);

        DB::transaction(function () use ($dispute, $data, $request) {
            $dispute->update([
                'status' => 'resolved',
                'decision' => $data['decision'],
                'resolution' => $data['resolution'],
                'refund_amount_xof' => $data['refund_amount_xof'] ?? null,
                'compensation_xof' => $data['compensation_xof'] ?? null,
                'arbitrator_id' => $request->user()->id,
                'decided_at' => now(),
            ]);

            // Remboursement du paiement prépayé de la commande.
            if ($data['decision'] === 'refund' && $dispute->order_id) {
                $payment = Payment::where('payable_type', 'order')
                    ->where('payable_id', $dispute->order_id)
                    ->where('status', Payment::STATUS_SUCCEEDED)
                    ->latest()->first();

                if ($payment) {
                    $this->payments->refund(
                        $payment, min($data['refund_amount_xof'], $payment->amount_xof),
                        'Litige '.$dispute->reference, $request->user()->id
                    );
                }
            }
        });

        return $this->ok([
            'id' => $dispute->id,
            'status' => $dispute->status,
            'decision' => $dispute->decision,
            'decided_at' => $dispute->decided_at?->toIso8601String(),
        ]);
    }
}
