<?php

namespace App\Modules\Reviews\Http\Controllers;

use App\Models\User;
use App\Modules\Deliveries\Models\Delivery;
use App\Modules\Orders\Models\Order;
use App\Modules\Reviews\Models\Dispute;
use App\Modules\Reviews\Models\DisputeEvidence;
use App\Modules\Shops\Support\ShopAccess;
use App\Shared\Http\Controllers\ApiController;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

/**
 * Litiges (INC-06/07) : ouverture par client, commerçant ou livreur
 * avec description, photos et historique automatique ; SLA de traitement.
 */
class DisputeController extends ApiController
{
    private const SLA_HOURS = 72;

    /** POST /disputes — ouverture d'un litige. */
    public function store(Request $request): JsonResponse
    {
        $data = $request->validate([
            'order_id' => ['nullable', 'integer', 'exists:orders,id', 'required_without:delivery_id'],
            'delivery_id' => ['nullable', 'integer', 'exists:deliveries,id'],
            'reason' => ['required', Rule::in([
                'client_unreachable', 'address_not_found', 'client_absent',
                'parcel_refused', 'parcel_damaged', 'payment_refused',
                'security_incident', 'wrong_item', 'late_delivery', 'other',
            ])],
            'description' => ['nullable', 'string', 'max:2000'],
            'photos' => ['nullable', 'array', 'max:5'],
            'photos.*' => ['image', 'max:8192'],
        ]);

        [$order, $delivery] = $this->resolveContext($request->user(), $data);

        $dispute = Dispute::create([
            'reference' => $this->reference(),
            'order_id' => $order?->id,
            'delivery_id' => $delivery?->id,
            'opened_by' => $request->user()->id,
            'opened_by_type' => $this->openerType($request->user(), $order, $delivery),
            'reason' => $data['reason'],
            'description' => $data['description'] ?? null,
            'status' => 'open',
            'sla_due_at' => now()->addHours(self::SLA_HOURS),
        ]);

        foreach ($request->file('photos', []) as $photo) {
            DisputeEvidence::create([
                'dispute_id' => $dispute->id,
                'uploaded_by' => $request->user()->id,
                'file_path' => $photo->store('disputes', 'local'),
                'type' => 'photo',
            ]);
        }

        return $this->created($this->payload($dispute->load('evidences')));
    }

    /** GET /disputes/mine — mes litiges (tous rôles). */
    public function mine(Request $request): JsonResponse
    {
        $user = $request->user();

        $disputes = Dispute::with(['order:id,order_number', 'delivery:id,tracking_number', 'evidences'])
            ->where(function ($q) use ($user) {
                $q->where('opened_by', $user->id)
                    ->orWhereHas('order', fn ($o) => $o->where('user_id', $user->id))
                    ->orWhereHas('delivery.courier', fn ($c) => $c->where('user_id', $user->id));
            })
            ->latest()->paginate(20);

        return $this->ok($disputes->through(fn (Dispute $d) => $this->payload($d)));
    }

    /** GET /disputes/{dispute} — détail + pièces. */
    public function show(Request $request, Dispute $dispute): JsonResponse
    {
        $this->authorizeParty($request->user(), $dispute);

        return $this->ok($this->payload($dispute->load(['order.items', 'delivery', 'evidences', 'opener:id,name', 'arbitrator:id,name'])));
    }

    /** POST /disputes/{dispute}/evidences — ajout de pièces après ouverture. */
    public function addEvidence(Request $request, Dispute $dispute): JsonResponse
    {
        $this->authorizeParty($request->user(), $dispute);
        abort_if($dispute->status === 'closed', 422, 'Litige clôturé.');

        $data = $request->validate([
            'photos' => ['required', 'array', 'min:1', 'max:5'],
            'photos.*' => ['image', 'max:8192'],
        ]);

        foreach ($request->file('photos') as $photo) {
            DisputeEvidence::create([
                'dispute_id' => $dispute->id,
                'uploaded_by' => $request->user()->id,
                'file_path' => $photo->store('disputes', 'local'),
                'type' => 'photo',
            ]);
        }

        return $this->created(['added' => count($data['photos'])]);
    }

    // ------------------------------------------------------------------

    /**
     * Vérifie que l'utilisateur est partie au litige et résout order/delivery.
     */
    private function resolveContext(User $user, array $data): array
    {
        $order = isset($data['order_id']) ? Order::findOrFail($data['order_id']) : null;
        $delivery = isset($data['delivery_id']) ? Delivery::findOrFail($data['delivery_id']) : null;

        if (! $order && $delivery?->order_id) {
            $order = $delivery->order;
        }
        if (! $delivery && $order?->delivery_id) {
            $delivery = Delivery::find($order->delivery_id);
        }

        $this->authorizeParty($user, new Dispute([
            'order_id' => $order?->id, 'delivery_id' => $delivery?->id,
        ]));

        return [$order, $delivery];
    }

    private function authorizeParty(User $user, Dispute $dispute): void
    {
        $owns = $user->isAdmin()
            || $dispute->opened_by === $user->id
            || ($dispute->order_id && Order::whereKey($dispute->order_id)->where('user_id', $user->id)->exists())
            || ($dispute->order?->shop && ShopAccess::isMember($user, $dispute->order->shop))
            || ($dispute->delivery?->courier?->user_id === $user->id);

        abort_unless($owns, 403);
    }

    private function openerType(User $user, ?Order $order, ?Delivery $delivery): string
    {
        if ($order?->user_id === $user->id || $delivery?->client_id === $user->id) {
            return 'client';
        }
        if ($delivery?->courier?->user_id === $user->id) {
            return 'courier';
        }
        if ($order?->shop && ShopAccess::isMember($user, $order->shop)) {
            return 'merchant';
        }

        return 'client';
    }

    private function payload(Dispute $d): array
    {
        return [
            'id' => $d->id,
            'reference' => $d->reference,
            'status' => $d->status,
            'reason' => $d->reason,
            'description' => $d->description,
            'opened_by_type' => $d->opened_by_type,
            'decision' => $d->decision,
            'resolution' => $d->resolution,
            'refund_amount_xof' => $d->refund_amount_xof,
            'compensation_xof' => $d->compensation_xof,
            'sla_due_at' => $d->sla_due_at?->toIso8601String(),
            'decided_at' => $d->decided_at?->toIso8601String(),
            'order' => $d->order ? ['id' => $d->order->id, 'order_number' => $d->order->order_number] : null,
            'delivery' => $d->delivery ? ['id' => $d->delivery->id, 'tracking_number' => $d->delivery->tracking_number] : null,
            'evidences' => $d->relationLoaded('evidences')
                ? $d->evidences->map(fn (DisputeEvidence $e) => [
                    'id' => $e->id, 'type' => $e->type, 'uploaded_by' => $e->uploaded_by,
                ])->values()
                : [],
            'created_at' => $d->created_at?->toIso8601String(),
        ];
    }

    private function reference(): string
    {
        do {
            $ref = 'DSP-'.now()->format('Ym').'-'.strtoupper(Str::random(6));
        } while (Dispute::where('reference', $ref)->exists());

        return $ref;
    }
}
