<?php

namespace App\Modules\Payments\Http\Controllers;

use App\Modules\Payments\Services\PaymentService;
use App\Shared\Http\Controllers\ApiController;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * Webhooks des agrégateurs de paiement (PAI-01/10) :
 * endpoint public, journalisation idempotente (provider + event_id),
 * vérification de signature pour les providers réels.
 */
class PaymentWebhookController extends ApiController
{
    public function __construct(private PaymentService $payments) {}

    /** POST /webhooks/payments/{provider} */
    public function store(Request $request, string $provider): JsonResponse
    {
        abort_unless(in_array($provider, ['tmoney', 'flooz', 'card', 'manual'], true), 404);

        $payload = $request->all();
        abort_if(empty($payload['event_id'] ?? $payload['id'] ?? $payload['reference']), 422,
            'Charge utile invalide.');

        $event = $this->payments->handleWebhook(
            $provider,
            $payload,
            $request->header('X-Webhook-Signature') ?? $request->header('X-Signature')
        );

        return $this->ok([
            'event_id' => $event->event_id,
            'status' => $event->status,
            'signature_valid' => $event->signature_valid,
        ]);
    }
}
