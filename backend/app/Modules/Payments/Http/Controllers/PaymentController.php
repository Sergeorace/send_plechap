<?php

namespace App\Modules\Payments\Http\Controllers;

use App\Modules\Orders\Models\Order;
use App\Modules\Payments\Models\Payment;
use App\Modules\Payments\Services\PaymentService;
use App\Shared\Http\Controllers\ApiController;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/**
 * Paiement des commandes (PAI-01) : initiation mobile money / carte,
 * statut, remboursement administrateur.
 */
class PaymentController extends ApiController
{
    public function __construct(private PaymentService $payments) {}

    /** GET /orders/{order}/payment — dernier paiement de la commande. */
    public function show(Request $request, Order $order): JsonResponse
    {
        abort_unless($order->user_id === $request->user()->id || $request->user()->isAdmin(), 403);

        $payment = Payment::where('payable_type', 'order')
            ->where('payable_id', $order->id)
            ->latest()->first();

        return $this->ok($payment ? $this->payload($payment) : null);
    }

    /**
     * POST /orders/{order}/pay — initie le paiement mobile money / carte.
     * Le provider `manual` confirme immédiatement (sandbox).
     */
    public function initiate(Request $request, Order $order): JsonResponse
    {
        abort_unless($order->user_id === $request->user()->id, 403);
        abort_if($order->payment_status === 'paid', 422, 'Commande déjà payée.');
        abort_unless(in_array($order->payment_method, ['tmoney', 'flooz', 'card']), 422,
            'Cette commande se règle à la livraison ou hors plateforme.');

        $data = $request->validate([
            'provider' => ['required', Rule::in(['tmoney', 'flooz', 'card', 'manual'])],
            'phone' => ['nullable', 'string', 'max:20'],
        ]);

        $payment = $this->payments->initiateForOrder($order, $data['provider'], $data['phone'] ?? null);

        return $this->created($this->payload($payment));
    }

    public function export(Request $request)
    {
        abort_unless($request->user()->isAdmin(), 403);

        $data = $request->validate([
            'from' => ['nullable', 'date'],
            'to' => ['nullable', 'date', 'after_or_equal:from'],
        ]);

        $payments = Payment::query()
            ->when($data['from'] ?? null, fn ($q, $date) => $q->where('created_at', '>=', $date))
            ->when($data['to'] ?? null, fn ($q, $date) => $q->where('created_at', '<=', $date.' 23:59:59'))
            ->orderBy('id')->get();

        return response()->stream(function () use ($payments) {
            $out = fopen('php://output', 'w');
            fputcsv($out, ['reference', 'provider', 'amount_xof', 'status', 'created_at']);

            foreach ($payments as $payment) {
                fputcsv($out, [
                    $payment->reference,
                    $payment->provider,
                    $payment->amount_xof,
                    $payment->status,
                    $payment->created_at?->toIso8601String(),
                ]);
            }

            fclose($out);
        }, 200, [
            'Content-Type' => 'text/csv; charset=UTF-8',
            'Content-Disposition' => 'attachment; filename="payments.csv"',
        ]);
    }

    /** POST /admin/payments/{payment}/refund — remboursement (PAI-08). */
    public function refund(Request $request, Payment $payment): JsonResponse
    {
        $data = $request->validate([
            'amount_xof' => ['required', 'integer', 'min:1'],
            'reason' => ['nullable', 'string', 'max:255'],
        ]);

        $refund = $this->payments->refund(
            $payment, $data['amount_xof'], $data['reason'] ?? null, $request->user()->id
        );

        return $this->created([
            'id' => $refund->id,
            'amount_xof' => $refund->amount_xof,
            'status' => $refund->status,
        ]);
    }

    private function payload(Payment $p): array
    {
        return [
            'id' => $p->id,
            'reference' => $p->reference,
            'provider' => $p->provider,
            'status' => $p->status,
            'amount_xof' => $p->amount_xof,
            'provider_reference' => $p->provider_reference,
            'initiated_at' => $p->initiated_at?->toIso8601String(),
            'confirmed_at' => $p->confirmed_at?->toIso8601String(),
        ];
    }
}
