<?php

namespace App\Modules\Administration\Http\Controllers;

use App\Models\User;
use App\Modules\Administration\Services\AuditService;
use App\Modules\Couriers\Models\Courier;
use App\Modules\Couriers\Models\CourierDocument;
use App\Modules\Shops\Models\Shop;
use App\Modules\Users\Models\AuditLog;
use App\Shared\Http\Controllers\ApiController;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/**
 * Administration des acteurs (ADM-01/05) : utilisateurs, boutiques,
 * livreurs et leurs dossiers — validation, suspension, réactivation.
 */
class AdminActorController extends ApiController
{
    // ---------------- Utilisateurs ----------------

    /** GET /admin/users — recherche et liste des utilisateurs. */
    public function users(Request $request): JsonResponse
    {
        $data = $request->validate([
            'q' => ['sometimes', 'string', 'max:100'],
            'status' => ['sometimes', Rule::in(['active', 'suspended', 'deleted'])],
            'role' => ['sometimes', 'string', 'max:30'],
        ]);

        $users = User::query()
            ->when($data['q'] ?? null, function ($q, $term) {
                $q->where(fn ($w) => $w->where('name', 'like', "%{$term}%")
                    ->orWhere('phone', 'like', "%{$term}%")
                    ->orWhere('email', 'like', "%{$term}%"));
            })
            ->when($data['status'] ?? null, fn ($q, $s) => $q->where('status', $s))
            ->when($data['role'] ?? null, fn ($q, $r) => $q->whereHas('roles', fn ($r2) => $r2->where('name', $r)))
            ->latest()->paginate(30);

        return $this->ok($users->through(fn (User $u) => [
            'id' => $u->id,
            'name' => $u->name,
            'phone' => $u->phone,
            'email' => $u->email,
            'status' => $u->status,
            'roles' => $u->roles->pluck('name'),
            'created_at' => $u->created_at?->toIso8601String(),
        ]));
    }

    /** POST /admin/users/{user}/status — suspension / réactivation (ADM-01). */
    public function updateUserStatus(Request $request, User $user): JsonResponse
    {
        $data = $request->validate([
            'status' => ['required', Rule::in(['active', 'suspended'])],
            'reason' => ['nullable', 'string', 'max:500'],
        ]);

        $old = ['status' => $user->status];
        $user->update(['status' => $data['status']]);

        // Suspension : révocation des tokens actifs.
        if ($data['status'] === 'suspended') {
            $user->tokens()->delete();
        }

        AuditService::log('user.'.$data['status'], $user, $old, ['status' => $data['status'], 'reason' => $data['reason'] ?? null]);

        return $this->ok(['id' => $user->id, 'status' => $user->status]);
    }

    // ---------------- Boutiques ----------------

    /** GET /admin/shops — boutiques par statut (validation, suspension). */
    public function shops(Request $request): JsonResponse
    {
        $data = $request->validate([
            'status' => ['sometimes', Rule::in(['pending', 'active', 'suspended', 'temporarily_closed'])],
            'q' => ['sometimes', 'string', 'max:100'],
        ]);

        $shops = Shop::with('owner:id,name,phone')
            ->when($data['status'] ?? null, fn ($q, $s) => $q->where('status', $s))
            ->when($data['q'] ?? null, fn ($q, $t) => $q->where('name', 'like', "%{$t}%"))
            ->latest()->paginate(30);

        return $this->ok($shops->through(fn (Shop $s) => [
            'id' => $s->id,
            'name' => $s->name,
            'slug' => $s->slug,
            'status' => $s->status,
            'owner' => $s->owner ? ['id' => $s->owner->id, 'name' => $s->owner->name, 'phone' => $s->owner->phone] : null,
            'created_at' => $s->created_at?->toIso8601String(),
        ]));
    }

    /** POST /admin/shops/{shop}/status — valider, suspendre, fermer (ADM-01). */
    public function updateShopStatus(Request $request, Shop $shop): JsonResponse
    {
        $data = $request->validate([
            'status' => ['required', Rule::in(['active', 'suspended', 'temporarily_closed', 'pending'])],
        ]);

        $old = ['status' => $shop->status];
        $shop->update(['status' => $data['status']]);

        AuditService::log('shop.'.$data['status'], $shop, $old, ['status' => $data['status']]);

        return $this->ok(['id' => $shop->id, 'status' => $shop->status]);
    }

    // ---------------- Livreurs ----------------

    /** GET /admin/couriers — dossiers livreurs par statut. */
    public function couriers(Request $request): JsonResponse
    {
        $data = $request->validate([
            'status' => ['sometimes', Rule::in(['pending', 'active', 'suspended', 'rejected'])],
        ]);

        $couriers = Courier::with(['user:id,name,phone', 'documents'])
            ->when($data['status'] ?? null, fn ($q, $s) => $q->where('status', $s))
            ->latest()->paginate(30);

        return $this->ok($couriers->through(fn (Courier $c) => [
            'id' => $c->id,
            'user' => $c->user ? ['id' => $c->user->id, 'name' => $c->user->name, 'phone' => $c->user->phone] : null,
            'status' => $c->status,
            'vehicle_type' => $c->vehicle_type,
            'documents_pending' => $c->documents->where('status', 'pending')->count(),
            'rating_average' => $c->rating_average,
            'completed_deliveries' => $c->completed_deliveries,
            'created_at' => $c->created_at?->toIso8601String(),
        ]));
    }

    /** POST /admin/couriers/{courier}/status — validation / suspension (ADM-01). */
    public function updateCourierStatus(Request $request, Courier $courier): JsonResponse
    {
        $data = $request->validate([
            'status' => ['required', Rule::in(['pending', 'active', 'suspended', 'rejected'])],
        ]);

        $old = ['status' => $courier->status];
        $courier->update([
            'status' => $data['status'],
            'validated_at' => $data['status'] === 'active' ? now() : $courier->validated_at,
            'validated_by' => $data['status'] === 'active' ? $request->user()->id : $courier->validated_by,
        ]);

        AuditService::log('courier.'.$data['status'], $courier, $old, ['status' => $data['status']]);

        return $this->ok(['id' => $courier->id, 'status' => $courier->status]);
    }

    /** GET /admin/couriers/{courier}/documents — pièces du dossier. */
    public function courierDocuments(Courier $courier): JsonResponse
    {
        return $this->ok($courier->documents->map(fn (CourierDocument $d) => [
            'id' => $d->id,
            'type' => $d->type,
            'status' => $d->status,
            'rejection_reason' => $d->rejection_reason,
            'reviewed_at' => $d->reviewed_at?->toIso8601String(),
        ]));
    }

    /** POST /admin/courier-documents/{document}/review — approuver / rejeter. */
    public function reviewCourierDocument(Request $request, CourierDocument $document): JsonResponse
    {
        $data = $request->validate([
            'status' => ['required', Rule::in(['approved', 'rejected'])],
            'rejection_reason' => ['required_if:status,rejected', 'nullable', 'string', 'max:500'],
        ]);

        $document->update([
            'status' => $data['status'],
            'rejection_reason' => $data['rejection_reason'] ?? null,
            'reviewed_by' => $request->user()->id,
            'reviewed_at' => now(),
        ]);

        AuditService::log('courier_document.'.$data['status'], $document, null, ['status' => $data['status']]);

        return $this->ok(['id' => $document->id, 'status' => $document->status]);
    }

    // ---------------- Journal d'audit ----------------

    /** GET /admin/audit-logs — journal des actions sensibles (ADM-07). */
    public function subscriptionStats(): JsonResponse
    {
        $subscriptions = \App\Modules\Subscriptions\Models\Subscription::with('plan')->get();
        $active = ['trialing', 'active', 'grace_period'];

        return $this->ok([
            'total_subscriptions' => $subscriptions->count(),
            'mrr_xof' => (int) $subscriptions->filter(fn ($s) => in_array($s->status, $active, true))
                ->sum(fn ($s) => (int) ($s->plan?->price_xof ?? 0)),
            'by_status' => $subscriptions->groupBy('status')->map->count()->all(),
            'subscribers_by_plan' => $subscriptions->groupBy(fn ($s) => $s->plan?->name ?? 'Inconnue')
                ->map->count()->all(),
            'unpaid' => $subscriptions->where('status', 'past_due')->count(),
            'cancelled_last_30_days' => $subscriptions->where('status', 'cancelled')
                ->where('updated_at', '>=', now()->subDays(30))->count(),
        ]);
    }

    public function reliability(User $user): JsonResponse
    {
        return $this->ok(app(\App\Modules\Reviews\Services\ReliabilityService::class)->forUser($user));
    }

    public function auditLogs(Request $request): JsonResponse
    {
        $data = $request->validate([
            'user_id' => ['sometimes', 'integer', 'exists:users,id'],
            'action' => ['sometimes', 'string', 'max:100'],
        ]);

        $logs = AuditLog::with('user:id,name')
            ->when($data['user_id'] ?? null, fn ($q, $id) => $q->where('user_id', $id))
            ->when($data['action'] ?? null, fn ($q, $a) => $q->where('action', 'like', "%{$a}%"))
            ->latest()->paginate(50);

        return $this->ok($logs->through(fn ($l) => [
            'id' => $l->id,
            'action' => $l->action,
            'user' => $l->user ? ['id' => $l->user->id, 'name' => $l->user->name] : null,
            'auditable_type' => $l->auditable_type,
            'auditable_id' => $l->auditable_id,
            'old_values' => $l->old_values,
            'new_values' => $l->new_values,
            'ip_address' => $l->ip_address,
            'created_at' => $l->created_at?->toIso8601String(),
        ]));
    }
}
