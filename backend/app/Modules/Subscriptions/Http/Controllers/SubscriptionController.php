<?php

namespace App\Modules\Subscriptions\Http\Controllers;

use App\Models\User;
use App\Modules\Subscriptions\Models\Subscription;
use App\Modules\Subscriptions\Models\SubscriptionInvoice;
use App\Modules\Subscriptions\Models\SubscriptionPlan;
use App\Modules\Subscriptions\Services\SubscriptionService;
use App\Shared\Http\Controllers\ApiController;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/**
 * Abonnements commerçant / livreur (ABO) : offres, souscription,
 * changement, résiliation, historique des factures.
 */
class SubscriptionController extends ApiController
{
    public function __construct(private SubscriptionService $subscriptions) {}

    /** GET /subscriptions/plans?audience=merchant — offres publiques. */
    public function plans(Request $request): JsonResponse
    {
        $data = $request->validate(['audience' => ['required', Rule::in(['merchant', 'courier'])]]);

        return $this->ok($this->subscriptions->plans($data['audience'])->map(fn (SubscriptionPlan $p) => [
            'id' => $p->id,
            'name' => $p->name,
            'slug' => $p->slug,
            'price_xof' => $p->price_xof,
            'billing_period' => $p->billing_period,
            'commission_rate' => $p->commission_rate,
            'trial_days' => $p->trial_days,
            'benefits' => $p->benefits,
            'limits' => $p->limits,
            'is_free_tier' => $p->is_free_tier,
        ]));
    }

    /** GET /subscriptions/mine — mes abonnements (commerçant: ses boutiques). */
    public function mine(Request $request): JsonResponse
    {
        $subscriptions = Subscription::where(function ($q) use ($request) {
            $q->where(fn ($s) => $s->where('subscriber_type', 'user')->where('subscriber_id', $request->user()->id))
                ->orWhere(fn ($s) => $s->where('subscriber_type', 'shop')
                    ->whereIn('subscriber_id', $request->user()->shops()->select('id')));
        })
            ->with(['plan', 'invoices' => fn ($q) => $q->latest()->limit(12)])
            ->latest()->get()
            ->map(fn (Subscription $s) => $this->payload($s));

        return $this->ok($subscriptions);
    }

    /** POST /subscriptions — souscription (essai 30 j ou paiement). */
    public function simulator(Request $request): JsonResponse
    {
        $data = $request->validate([
            'audience' => ['required', Rule::in(['merchant', 'courier'])],
            'monthly_orders' => ['required', 'integer', 'min:0'],
            'avg_ticket_xof' => ['nullable', 'integer', 'min:0'],
        ]);

        $options = \App\Modules\Subscriptions\Models\SubscriptionPlan::query()
            ->where('audience', $data['audience'])
            ->where('is_active', true)
            ->get()
            ->map(fn ($plan) => [
                'plan' => $plan->name,
                'slug' => $plan->slug,
                'price_xof' => $plan->price_xof,
                'commission_rate' => $plan->commission_rate,
                'estimated_cost_xof' => $plan->price_xof + (int) round(
                    $data['monthly_orders'] * ($data['avg_ticket_xof'] ?? 0) * $plan->commission_rate / 100
                ),
            ])
            ->sortBy('estimated_cost_xof')
            ->values();

        return $this->ok([
            'audience' => $data['audience'],
            'monthly_orders' => $data['monthly_orders'],
            'avg_ticket_xof' => $data['avg_ticket_xof'] ?? 0,
            'options' => $options,
            'recommended' => $options->first(),
        ]);
    }

    public function store(Request $request): JsonResponse
    {
        $data = $request->validate([
            'plan_id' => ['required', 'integer', 'exists:subscription_plans,id'],
            'shop_id' => ['nullable', 'integer', 'exists:shops,id'],
            'launch_code' => ['nullable', 'string', 'max:40'],
        ]);

        $plan = SubscriptionPlan::findOrFail($data['plan_id']);
        abort_unless($plan->is_active, 422, 'Offre indisponible.');

        $subscription = $this->subscriptions->subscribe(
            $request->user(), $plan, $data['shop_id'] ?? null, $data['launch_code'] ?? null
        );

        return $this->created($this->payload($subscription->load('plan', 'invoices')));
    }

    /** POST /subscriptions/{subscription}/cancel — résiliation en fin de période. */
    public function cancel(Request $request, Subscription $subscription): JsonResponse
    {
        $this->authorizeOwnership($request->user(), $subscription);

        return $this->ok($this->payload(
            $this->subscriptions->cancel($subscription)->load('plan')
        ));
    }

    /** POST /subscriptions/{subscription}/change — changement d'offre. */
    public function change(Request $request, Subscription $subscription): JsonResponse
    {
        $this->authorizeOwnership($request->user(), $subscription);

        $data = $request->validate(['plan_id' => ['required', 'integer', 'exists:subscription_plans,id']]);

        return $this->ok($this->payload(
            $this->subscriptions->changePlan($subscription, SubscriptionPlan::findOrFail($data['plan_id']))->load('plan')
        ));
    }

    /** GET /subscriptions/{subscription}/invoices — factures et reçus. */
    public function invoices(Request $request, Subscription $subscription): JsonResponse
    {
        $this->authorizeOwnership($request->user(), $subscription);

        return $this->ok($subscription->invoices()->latest()->get()->map(fn (SubscriptionInvoice $i) => [
            'id' => $i->id,
            'reference' => $i->reference,
            'amount_xof' => $i->amount_xof,
            'status' => $i->status,
            'period_start' => $i->period_start,
            'period_end' => $i->period_end,
            'paid_at' => $i->paid_at?->toIso8601String(),
            'pdf_url' => $i->pdf_path, // PDF généré à la demande (phase facturation)
        ]));
    }

    // ------------------------------------------------------------------

    private function authorizeOwnership(User $user, Subscription $subscription): void
    {
        $owns = ($subscription->subscriber_type === 'user' && $subscription->subscriber_id === $user->id)
            || ($subscription->subscriber_type === 'shop'
                && $user->shops()->whereKey($subscription->subscriber_id)->exists())
            || $user->isAdmin();

        abort_unless($owns, 403);
    }

    private function payload(Subscription $s): array
    {
        return [
            'id' => $s->id,
            'status' => $s->status,
            'plan' => $s->plan ? [
                'id' => $s->plan->id, 'name' => $s->plan->name,
                'price_xof' => $s->plan->price_xof, 'commission_rate' => $s->plan->commission_rate,
            ] : null,
            'pending_plan_id' => $s->pending_plan_id,
            'trial_ends_at' => $s->trial_ends_at?->toIso8601String(),
            'current_period_ends_at' => $s->current_period_ends_at?->toIso8601String(),
            'grace_ends_at' => $s->grace_ends_at?->toIso8601String(),
            'cancel_at_period_end' => $s->cancel_at_period_end === 'true',
            'auto_renew' => $s->auto_renew,
            'invoices' => $s->relationLoaded('invoices')
                ? $s->invoices->map(fn (SubscriptionInvoice $i) => [
                    'id' => $i->id, 'reference' => $i->reference,
                    'amount_xof' => $i->amount_xof, 'status' => $i->status,
                    'paid_at' => $i->paid_at?->toIso8601String(),
                ])->values()
                : null,
        ];
    }
}
