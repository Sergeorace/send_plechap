<?php

namespace App\Modules\Subscriptions\Services;

use App\Models\User;
use App\Modules\Couriers\Models\Courier;
use App\Modules\Payments\Models\Payment;
use App\Modules\Payments\Services\PaymentService;
use App\Modules\Shops\Models\Shop;
use App\Modules\Subscriptions\Models\Subscription;
use App\Modules\Subscriptions\Models\SubscriptionInvoice;
use App\Modules\Subscriptions\Models\SubscriptionPlan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/**
 * Abonnements commerçant / livreur (ABO) : offres, essai 30 j,
 * renouvellement, grâce 7 j, commissions et limites par offre.
 */
class SubscriptionService
{
    private const GRACE_DAYS = 7;

    public function __construct(private PaymentService $payments) {}

    /** Offres actives pour une audience (merchant|courier). */
    public function plans(string $audience)
    {
        return SubscriptionPlan::where('audience', $audience)
            ->where('is_active', true)
            ->orderBy('position')->orderBy('price_xof')->get();
    }

    /**
     * Souscription : essai 30 j à la première inscription (ABO-03),
     * sinon facture + paiement immédiat (sandbox `manual` = payé).
     */
    public function subscribe(User $user, SubscriptionPlan $plan, ?int $shopId = null, ?string $launchCode = null): Subscription
    {
        [$subscriberType, $subscriberId] = $this->resolveSubscriber($user, $plan->audience, $shopId);

        $existing = Subscription::where('subscriber_type', $subscriberType)
            ->where('subscriber_id', $subscriberId)
            ->whereNotIn('status', [Subscription::STATUS_EXPIRED, Subscription::STATUS_CANCELLED])
            ->latest()->first();

        if ($existing) {
            throw ValidationException::withMessages([
                'plan_id' => 'Un abonnement est déjà en cours — utilisez le changement d\'offre.',
            ]);
        }

        $isFirstEver = ! Subscription::where('subscriber_type', $subscriberType)
            ->where('subscriber_id', $subscriberId)->exists();

        return DB::transaction(function () use ($plan, $subscriberType, $subscriberId, $isFirstEver, $launchCode) {
            $trialDays = $isFirstEver ? (int) $plan->trial_days : 0;

            $subscription = Subscription::create([
                'subscriber_type' => $subscriberType,
                'subscriber_id' => $subscriberId,
                'plan_id' => $plan->id,
                'status' => $trialDays > 0 ? Subscription::STATUS_TRIALING : Subscription::STATUS_ACTIVE,
                'started_at' => now(),
                'trial_ends_at' => $trialDays > 0 ? now()->addDays($trialDays) : null,
                'current_period_ends_at' => $trialDays > 0
                    ? now()->addDays($trialDays)->addMonth()
                    : now()->addMonth(),
                'launch_code' => $launchCode,
            ]);

            if ($trialDays === 0 && $plan->price_xof > 0) {
                $this->invoiceAndPay($subscription, $plan->price_xof);
            }

            return $subscription;
        });
    }

    /** Résiliation : effet en fin de période payée (ABO-05). */
    public function cancel(Subscription $subscription): Subscription
    {
        abort_unless($subscription->isActive(), 422, 'Abonnement déjà terminé.');

        $subscription->update(['cancel_at_period_end' => 'true', 'auto_renew' => false]);

        return $subscription;
    }

    /**
     * Changement d'offre (ABO-05) : hausse immédiate, baisse à fin de période.
     */
    public function changePlan(Subscription $subscription, SubscriptionPlan $newPlan): Subscription
    {
        abort_unless($subscription->isActive(), 422);
        abort_unless($newPlan->audience === $subscription->plan?->audience, 422);

        // Retour sur l'offre courante : annule une baisse planifiée.
        if ($newPlan->id === $subscription->plan_id) {
            if ($subscription->pending_plan_id) {
                $subscription->update(['pending_plan_id' => null]);
            } else {
                throw ValidationException::withMessages(['plan_id' => 'Déjà sur cette offre.']);
            }

            return $subscription;
        }

        $upgrade = $newPlan->price_xof > ($subscription->plan?->price_xof ?? 0);

        if ($upgrade) {
            // Hausse immédiate : prorata ignoré, nouvelle période facturée.
            $subscription->update([
                'plan_id' => $newPlan->id,
                'pending_plan_id' => null, // annule une éventuelle baisse planifiée
            ]);
            if ($newPlan->price_xof > 0) {
                $this->invoiceAndPay($subscription, $newPlan->price_xof);
            }
        } else {
            $subscription->update(['pending_plan_id' => $newPlan->id]);
        }

        return $subscription;
    }

    /**
     * Traitement planifié (quotidien) : fins d'essai, renouvellements,
     * grâce 7 j puis expiration (ABO-06).
     */
    public function processDue(): array
    {
        $stats = ['invoiced' => 0, 'expired' => 0, 'downgraded' => 0];

        // Fin d'essai ou de période → facture de renouvellement.
        $due = Subscription::whereIn('status', [
            Subscription::STATUS_TRIALING, Subscription::STATUS_ACTIVE,
        ])->where(function ($q) {
            $q->where('trial_ends_at', '<=', now())
                ->orWhere(fn ($q2) => $q2->whereNull('trial_ends_at')
                    ->where('current_period_ends_at', '<=', now()));
        })->get();

        foreach ($due as $subscription) {
            if ($subscription->status === Subscription::STATUS_ACTIVE && ! $subscription->auto_renew) {
                $this->expire($subscription);
                $stats['expired']++;

                continue;
            }

            // Applique le changement d'offre planifié (baisse).
            if ($subscription->pending_plan_id) {
                $subscription->update([
                    'plan_id' => $subscription->pending_plan_id,
                    'pending_plan_id' => null,
                ]);
                $stats['downgraded']++;
            }

            $invoice = $this->invoiceAndPay($subscription->fresh(), $subscription->plan->price_xof);
            $subscription->update([
                'status' => $invoice->status === 'paid'
                    ? Subscription::STATUS_ACTIVE
                    : Subscription::STATUS_PAST_DUE,
                'trial_ends_at' => null,
                'current_period_ends_at' => now()->addMonth(),
                'grace_ends_at' => $invoice->status === 'paid' ? null : now()->addDays(self::GRACE_DAYS),
            ]);
            $stats['invoiced']++;
        }

        // Grâce épuisée → expiration (retour offre gratuite / suspension livreur).
        Subscription::whereIn('status', [Subscription::STATUS_PAST_DUE, Subscription::STATUS_GRACE_PERIOD])
            ->where('grace_ends_at', '<=', now())
            ->each(function (Subscription $s) use (&$stats) {
                $this->expire($s);
                $stats['expired']++;
            });

        // Période expirée sans renouvellement (auto_renew=false géré plus haut).
        Subscription::where('status', Subscription::STATUS_CANCELLED)
            ->where('current_period_ends_at', '<=', now())
            ->each(function (Subscription $s) use (&$stats) {
                $this->expire($s);
                $stats['expired']++;
            });

        return $stats;
    }

    /** Commission applicable à une boutique (ABO-08) : offre active sinon tarif public. */
    public function commissionRateForShop(?int $shopId): float
    {
        if (! $shopId) {
            return (float) config('plechap.commission.default_rate', 10);
        }

        $subscription = Subscription::where('subscriber_type', 'shop')
            ->where('subscriber_id', $shopId)
            ->whereIn('status', [
                Subscription::STATUS_TRIALING, Subscription::STATUS_ACTIVE,
                Subscription::STATUS_PAST_DUE, Subscription::STATUS_GRACE_PERIOD,
            ])
            ->with('plan')
            ->latest()->first();

        if ($subscription?->plan) {
            return (float) $subscription->plan->commission_rate;
        }

        // Offre gratuite : commission majorée.
        $free = SubscriptionPlan::where('audience', 'merchant')
            ->where('is_free_tier', true)->where('is_active', true)->first();

        return $free ? (float) $free->commission_rate
            : (float) config('plechap.commission.default_rate', 10);
    }

    /** Limites de l'offre commerçant (ABO-09) : [max_products, max_employees, max_shops]. */
    public function limitsForShop(int $shopId): array
    {
        $subscription = Subscription::where('subscriber_type', 'shop')
            ->where('subscriber_id', $shopId)
            ->whereIn('status', [
                Subscription::STATUS_TRIALING, Subscription::STATUS_ACTIVE,
                Subscription::STATUS_PAST_DUE, Subscription::STATUS_GRACE_PERIOD,
            ])
            ->with('plan')->latest()->first();

        // Sans abonnement : l'offre gratuite permanente s'applique (ABO-02).
        $plan = $subscription?->plan
            ?? SubscriptionPlan::where('audience', 'merchant')
                ->where('is_free_tier', true)->where('is_active', true)->first();

        $limits = $plan?->limits;

        return [
            'max_products' => $limits['max_products'] ?? PHP_INT_MAX,
            'max_employees' => $limits['max_employees'] ?? PHP_INT_MAX,
            'max_shops' => $limits['max_shops'] ?? PHP_INT_MAX,
            'plan' => $plan?->name,
        ];
    }

    /**
     * Le livreur peut-il recevoir de nouvelles offres ? (ABO-06/07)
     * Expiré → non ; en cours ou jamais abonné (accès libre, commission
     * majorée) → oui. Ses missions en cours ne sont pas interrompues.
     */
    public function courierCanReceiveOffers(Courier $courier): bool
    {
        $subscription = Subscription::where('subscriber_type', 'user')
            ->where('subscriber_id', $courier->user_id)
            ->latest()->first();

        if (! $subscription) {
            return true; // accès sans abonnement
        }

        // Expiré → suspension des nouvelles offres ; jamais abonné → accès libre.
        return $subscription->isActive();
    }

    // ------------------------------------------------------------------

    /** Appelé quand une facture d'abonnement est payée (webhook/confirm). */
    public function onInvoicePaid(SubscriptionInvoice $invoice): void
    {
        $subscription = $invoice->subscription;
        if (! $subscription) {
            return;
        }

        $subscription->update([
            'status' => Subscription::STATUS_ACTIVE,
            'current_period_ends_at' => now()->addMonth(),
            'grace_ends_at' => null,
        ]);
    }

    private function resolveSubscriber(User $user, string $audience, ?int $shopId): array
    {
        if ($audience === 'courier') {
            $courier = Courier::where('user_id', $user->id)->firstOrFail();

            return ['user', $courier->user_id];
        }

        $shop = $shopId
            ? Shop::whereKey($shopId)->where('owner_id', $user->id)->firstOrFail()
            : Shop::where('owner_id', $user->id)->latest()->firstOrFail();

        return ['shop', $shop->id];
    }

    private function invoiceAndPay(Subscription $subscription, int $amountXof): SubscriptionInvoice
    {
        $invoice = SubscriptionInvoice::create([
            'subscription_id' => $subscription->id,
            'reference' => $this->invoiceReference(),
            'amount_xof' => $amountXof,
            'status' => 'pending',
            'period_start' => now()->toDateString(),
            'period_end' => now()->addMonth()->toDateString(),
        ]);

        // Facture à 0 (offre gratuite) : soldée directement.
        if ($amountXof <= 0) {
            $invoice->update(['status' => 'paid', 'paid_at' => now()]);
            $this->onInvoicePaid($invoice);

            return $invoice->fresh();
        }

        $payment = $this->payments->initiateForInvoice($invoice, 'manual');
        if ($payment->status === Payment::STATUS_SUCCEEDED) {
            $invoice->update(['status' => 'paid', 'paid_at' => now()]);
            $this->onInvoicePaid($invoice);
        }

        return $invoice->fresh();
    }

    private function expire(Subscription $subscription): void
    {
        $subscription->update([
            'status' => Subscription::STATUS_EXPIRED,
            'auto_renew' => false,
            'cancel_at_period_end' => 'false',
        ]);
    }

    private function invoiceReference(): string
    {
        do {
            $ref = 'INV-'.now()->format('Ym').'-'.strtoupper(Str::random(6));
        } while (SubscriptionInvoice::where('reference', $ref)->exists());

        return $ref;
    }
}
