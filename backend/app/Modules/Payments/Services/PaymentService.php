<?php

namespace App\Modules\Payments\Services;

use App\Modules\Orders\Models\Order;
use App\Modules\Payments\Models\Escrow;
use App\Modules\Payments\Models\Payment;
use App\Modules\Payments\Models\Refund;
use App\Modules\Payments\Models\WebhookEvent;
use App\Modules\Subscriptions\Models\SubscriptionInvoice;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Paiements mobile money / carte (PAI-01) : initiation, confirmation webhook
 * idempotente, séquestre, remboursement. Le driver `manual` confirme
 * immédiatement (sandbox de développement).
 */
class PaymentService
{
    /** Délai de contestation après livraison avant libération du séquestre. */
    private const ESCROW_CONTEST_HOURS = 72;

    /**
     * Initie un paiement pour une commande (tmoney, flooz, card…).
     * Un paiement `succeeded` existant non remboursé est renvoyé tel quel.
     */
    public function initiateForOrder(Order $order, string $provider, ?string $phone = null): Payment
    {
        $existing = Payment::where('payable_type', 'order')
            ->where('payable_id', $order->id)
            ->where('status', Payment::STATUS_SUCCEEDED)
            ->latest()->first();

        if ($existing) {
            return $existing;
        }

        $payment = Payment::create([
            'reference' => $this->reference(),
            'provider' => $provider,
            'payable_type' => 'order',
            'payable_id' => $order->id,
            'amount_xof' => $order->total_xof,
            'status' => Payment::STATUS_PENDING,
            'initiated_at' => now(),
            'payload' => ['phone' => $phone, 'order_number' => $order->order_number],
        ]);

        if ($provider === 'manual') {
            $this->confirm($payment, 'MANUAL-'.Str::upper(Str::random(8)));
        }

        return $payment->fresh();
    }

    /** Initie un paiement pour une facture d'abonnement (ABO-04). */
    public function initiateForInvoice(SubscriptionInvoice $invoice, string $provider, ?string $phone = null): Payment
    {
        $payment = Payment::create([
            'reference' => $this->reference(),
            'provider' => $provider,
            'payable_type' => 'subscription_invoice',
            'payable_id' => $invoice->id,
            'amount_xof' => $invoice->amount_xof,
            'status' => Payment::STATUS_PENDING,
            'initiated_at' => now(),
            'payload' => ['phone' => $phone, 'invoice_reference' => $invoice->reference],
        ]);

        if ($provider === 'manual') {
            $this->confirm($payment, 'MANUAL-'.Str::upper(Str::random(8)));
        }

        return $payment->fresh();
    }

    /**
     * Confirme un paiement : succès → séquestre + commande soldée (PAI-02).
     * Idempotent : un paiement déjà confirmé est renvoyé sans effet de bord.
     */
    public function confirm(Payment $payment, ?string $providerReference = null): Payment
    {
        if ($payment->status === Payment::STATUS_SUCCEEDED) {
            return $payment;
        }

        return DB::transaction(function () use ($payment, $providerReference) {
            $payment->update([
                'status' => Payment::STATUS_SUCCEEDED,
                'provider_reference' => $providerReference,
                'confirmed_at' => now(),
            ]);

            if ($payment->payable_type === 'order') {
                $order = Order::find($payment->payable_id);
                if ($order && $order->payment_status !== 'paid') {
                    $order->update(['payment_status' => 'paid']);

                    // Alerte commerçant : paiement reçu (COM-03).
                    if ($order->shop?->owner_id) {
                        app(\App\Modules\Notifications\Services\NotificationService::class)
                            ->notify($order->shop->owner_id, 'payment_received', [
                                'order_number' => $order->order_number,
                                'shop_name' => $order->shop->name,
                                'amount_xof' => $payment->amount_xof,
                            ]);
                    }
                }

                // Séquestre : fonds bloqués jusqu'à livraison + délai de contestation.
                Escrow::firstOrCreate(
                    ['payment_id' => $payment->id],
                    [
                        'order_id' => $payment->payable_id,
                        'amount_xof' => $payment->amount_xof,
                        'status' => 'held',
                        'release_after' => now()->addHours(self::ESCROW_CONTEST_HOURS),
                    ]
                );
            }

            if ($payment->payable_type === 'subscription_invoice') {
                SubscriptionInvoice::whereKey($payment->payable_id)
                    ->update(['status' => 'paid', 'paid_at' => now()]);
            }

            return $payment->fresh();
        });
    }

    /**
     * Webhook provider (PAI-01/10) : événement journalisé de façon unique
     * (provider + event_id) puis traité — un doublon est acquitté sans effet.
     */
    public function handleWebhook(string $provider, array $payload, ?string $signature = null): WebhookEvent
    {
        $eventId = $payload['event_id'] ?? $payload['id'] ?? hash('sha256', json_encode($payload));

        $event = WebhookEvent::firstOrCreate(
            ['provider' => $provider, 'event_id' => $eventId],
            [
                'event_type' => $payload['type'] ?? $payload['event'] ?? null,
                'payload' => json_encode($payload),
                'signature' => $signature,
                'signature_valid' => $this->verifySignature($provider, $payload, $signature),
            ]
        );

        if ($event->wasRecentlyCreated === false) {
            return $event; // doublon : déjà journalisé
        }

        if (! $event->signature_valid && $provider !== 'manual') {
            $event->update(['status' => 'failed']);

            return $event;
        }

        try {
            $this->processWebhookPayload($provider, $payload);
            $event->update(['status' => 'processed', 'processed_at' => now()]);
        } catch (\Throwable $e) {
            $event->update(['status' => 'failed']);
            throw $e;
        }

        return $event;
    }

    /** Remboursement (PAI-08) : total ou partiel, traçé. */
    public function refund(Payment $payment, int $amountXof, ?string $reason = null, ?int $actorId = null): Refund
    {
        abort_unless(in_array($payment->status, [Payment::STATUS_SUCCEEDED, Payment::STATUS_REFUNDED], true), 422);

        return DB::transaction(function () use ($payment, $amountXof, $reason, $actorId) {
            $refund = Refund::create([
                'payment_id' => $payment->id,
                'order_id' => $payment->payable_type === 'order' ? $payment->payable_id : null,
                'amount_xof' => $amountXof,
                'reason' => $reason,
                'method' => 'original',
                'status' => 'processed',
                'processed_by' => $actorId,
                'processed_at' => now(),
            ]);

            // Séquestre → remboursé.
            Escrow::where('payment_id', $payment->id)->update(['status' => 'refunded']);

            $totalRefunded = Refund::where('payment_id', $payment->id)->sum('amount_xof');
            if ($totalRefunded >= $payment->amount_xof) {
                $payment->update(['status' => Payment::STATUS_REFUNDED]);
            }

            return $refund;
        });
    }

    // ------------------------------------------------------------------

    private function processWebhookPayload(string $provider, array $payload): void
    {
        // Format unifié : { reference|payment_reference, status: succeeded|failed }
        $reference = $payload['reference'] ?? $payload['payment_reference'] ?? $payload['transaction_id'] ?? null;
        $status = $payload['status'] ?? 'succeeded';

        $payment = $reference
            ? Payment::where('reference', $reference)->orWhere('provider_reference', $reference)->first()
            : Payment::where('payload->phone', $payload['phone'] ?? '')->latest()->first();

        if (! $payment) {
            return; // événement non corrélé : journalisé, ignoré
        }

        if ($status === 'succeeded') {
            $this->confirm($payment, $payload['transaction_id'] ?? $payload['provider_reference'] ?? null);
        } elseif ($status === 'failed') {
            $payment->update(['status' => Payment::STATUS_FAILED]);
        }
    }

    private function verifySignature(string $provider, array $payload, ?string $signature): bool
    {
        if ($provider === 'manual') {
            return true; // sandbox : pas de signature réelle
        }

        $secret = config("services.{$provider}.webhook_secret") ?? config('app.key');
        $expected = hash_hmac('sha256', json_encode($payload), $secret);

        return $signature !== null && hash_equals($expected, $signature);
    }

    private function reference(): string
    {
        do {
            $ref = 'PAY-'.now()->format('Ymd').'-'.strtoupper(Str::random(8));
        } while (Payment::where('reference', $ref)->exists());

        return $ref;
    }
}
