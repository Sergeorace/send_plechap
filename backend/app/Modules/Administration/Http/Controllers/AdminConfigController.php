<?php

namespace App\Modules\Administration\Http\Controllers;

use App\Models\User;
use App\Modules\Addresses\Models\DeliveryTariff;
use App\Modules\Addresses\Models\Zone;
use App\Modules\Administration\Models\AppVersion;
use App\Modules\Administration\Models\FeatureFlag;
use App\Modules\Administration\Services\AuditService;
use App\Modules\Reviews\Models\BlacklistEntry;
use App\Modules\Shops\Models\RelayPoint;
use App\Modules\Subscriptions\Models\SubscriptionPlan;
use App\Shared\Http\Controllers\ApiController;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

/**
 * Administration de la configuration (ADM-03/08/09) : zones et tarifs,
 * points relais, plans d'abonnement, liste noire, versions applicatives,
 * interrupteurs de fonctionnalités.
 */
class AdminConfigController extends ApiController
{
    // ---------------- Zones & tarifs (ADM-03) ----------------

    /** GET /admin/zones — zones avec tarifs. */
    public function zones(): JsonResponse
    {
        return $this->ok(Zone::with(['city:id,name', 'tariffs' => fn ($q) => $q->where('is_active', true)])
            ->orderBy('name')->get()
            ->map(fn (Zone $z) => [
                'id' => $z->id, 'name' => $z->name, 'slug' => $z->slug,
                'city' => $z->city?->name, 'is_active' => $z->is_active,
                'tariffs' => $z->tariffs->map(fn (DeliveryTariff $t) => [
                    'id' => $t->id, 'method' => $t->method, 'fee_xof' => $t->fee_xof,
                    'free_delivery_threshold_xof' => $t->free_delivery_threshold_xof,
                    'fee_payer' => $t->fee_payer,
                ])->values(),
            ]));
    }

    /** POST /admin/zones — créer une zone. */
    public function storeZone(Request $request): JsonResponse
    {
        $data = $request->validate([
            'city_id' => ['required', 'integer', 'exists:cities,id'],
            'name' => ['required', 'string', 'max:100'],
            'center_latitude' => ['nullable', 'numeric', 'between:-90,90'],
            'center_longitude' => ['nullable', 'numeric', 'between:-180,180'],
            'radius_meters' => ['nullable', 'integer', 'min:0'],
        ]);

        $zone = Zone::create([
            ...$data,
            'slug' => Str::slug($data['name']),
        ]);

        return $this->created(['id' => $zone->id, 'slug' => $zone->slug]);
    }

    /** PATCH /admin/zones/{zone} — modifier / activer-désactiver. */
    public function updateZone(Request $request, Zone $zone): JsonResponse
    {
        $data = $request->validate([
            'name' => ['sometimes', 'string', 'max:100'],
            'center_latitude' => ['nullable', 'numeric', 'between:-90,90'],
            'center_longitude' => ['nullable', 'numeric', 'between:-180,180'],
            'radius_meters' => ['nullable', 'integer', 'min:0'],
            'is_active' => ['sometimes', 'boolean'],
        ]);

        $zone->update($data);

        return $this->ok(['id' => $zone->id, 'is_active' => $zone->is_active]);
    }

    /** POST /admin/tariffs — créer ou mettre à jour un tarif de livraison. */
    public function storeTariff(Request $request): JsonResponse
    {
        $data = $request->validate([
            'zone_id' => ['required', 'integer', 'exists:zones,id'],
            'shop_id' => ['nullable', 'integer', 'exists:shops,id'],
            'method' => ['required', Rule::in(['standard', 'express', 'relay'])],
            'fee_xof' => ['required', 'integer', 'min:0'],
            'free_delivery_threshold_xof' => ['nullable', 'integer', 'min:0'],
            'fee_payer' => ['sometimes', Rule::in(['client', 'shop', 'split'])],
            'is_active' => ['sometimes', 'boolean'],
        ]);

        $tariff = DeliveryTariff::updateOrCreate(
            ['zone_id' => $data['zone_id'], 'shop_id' => $data['shop_id'] ?? null, 'method' => $data['method']],
            [
                'fee_xof' => $data['fee_xof'],
                'free_delivery_threshold_xof' => $data['free_delivery_threshold_xof'] ?? null,
                'fee_payer' => $data['fee_payer'] ?? 'client',
                'is_active' => $data['is_active'] ?? true,
            ]
        );

        return $this->created(['id' => $tariff->id, 'fee_xof' => $tariff->fee_xof]);
    }

    // ---------------- Points relais (ADM-08) ----------------

    /** GET /admin/relay-points */
    public function relayPoints(): JsonResponse
    {
        return $this->ok(RelayPoint::with(['city:id,name', 'neighborhood:id,name'])->orderBy('name')->get()
            ->map(fn (RelayPoint $p) => [
                'id' => $p->id, 'name' => $p->name, 'address' => $p->address,
                'city' => $p->city?->name, 'neighborhood' => $p->neighborhood?->name,
                'capacity' => $p->capacity, 'opening_hours' => $p->opening_hours,
                'commission_xof' => $p->commission_xof, 'status' => $p->status,
            ]));
    }

    /** POST /admin/relay-points */
    public function storeRelayPoint(Request $request): JsonResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:150'],
            'address' => ['required', 'string', 'max:300'],
            'city_id' => ['nullable', 'integer', 'exists:cities,id'],
            'neighborhood_id' => ['nullable', 'integer', 'exists:neighborhoods,id'],
            'latitude' => ['nullable', 'numeric', 'between:-90,90'],
            'longitude' => ['nullable', 'numeric', 'between:-180,180'],
            'capacity' => ['nullable', 'integer', 'min:0'],
            'opening_hours' => ['nullable', 'array'],
            'commission_xof' => ['nullable', 'integer', 'min:0'],
            'manager_id' => ['nullable', 'integer', 'exists:users,id'],
        ]);

        $point = RelayPoint::create($data);

        return $this->created(['id' => $point->id]);
    }

    /** PATCH /admin/relay-points/{relayPoint} */
    public function updateRelayPoint(Request $request, RelayPoint $relayPoint): JsonResponse
    {
        $data = $request->validate([
            'name' => ['sometimes', 'string', 'max:150'],
            'address' => ['sometimes', 'string', 'max:300'],
            'capacity' => ['nullable', 'integer', 'min:0'],
            'opening_hours' => ['nullable', 'array'],
            'commission_xof' => ['nullable', 'integer', 'min:0'],
            'status' => ['sometimes', Rule::in(['active', 'inactive', 'maintenance'])],
        ]);

        $relayPoint->update($data);

        return $this->ok(['id' => $relayPoint->id, 'status' => $relayPoint->status]);
    }

    // ---------------- Plans d'abonnement (ADM-03) ----------------

    /** GET /admin/subscription-plans */
    public function plans(): JsonResponse
    {
        return $this->ok(SubscriptionPlan::orderBy('position')->get()
            ->map(fn (SubscriptionPlan $p) => [
                'id' => $p->id, 'audience' => $p->audience, 'name' => $p->name, 'slug' => $p->slug,
                'price_xof' => $p->price_xof, 'billing_period' => $p->billing_period,
                'commission_rate' => $p->commission_rate, 'trial_days' => $p->trial_days,
                'benefits' => $p->benefits, 'limits' => $p->limits,
                'is_free_tier' => $p->is_free_tier, 'is_active' => $p->is_active,
            ]));
    }

    /** POST /admin/subscription-plans — créer / mettre à jour par slug. */
    public function storePlan(Request $request): JsonResponse
    {
        $data = $request->validate([
            'audience' => ['required', Rule::in(['merchant', 'courier'])],
            'name' => ['required', 'string', 'max:100'],
            'slug' => ['required', 'string', 'max:60', 'alpha_dash'],
            'price_xof' => ['required', 'integer', 'min:0'],
            'billing_period' => ['required', Rule::in(['monthly', 'yearly'])],
            'commission_rate' => ['nullable', 'numeric', 'min:0', 'max:1'],
            'trial_days' => ['nullable', 'integer', 'min:0'],
            'benefits' => ['nullable', 'array'],
            'limits' => ['nullable', 'array'],
            'is_free_tier' => ['sometimes', 'boolean'],
            'is_active' => ['sometimes', 'boolean'],
            'position' => ['nullable', 'integer', 'min:0'],
        ]);

        $plan = SubscriptionPlan::updateOrCreate(['slug' => $data['slug']], $data);

        return $this->created(['id' => $plan->id, 'slug' => $plan->slug]);
    }

    /** PATCH /admin/subscription-plans/{plan} */
    public function updatePlan(Request $request, SubscriptionPlan $plan): JsonResponse
    {
        $data = $request->validate([
            'name' => ['sometimes', 'string', 'max:100'],
            'price_xof' => ['sometimes', 'integer', 'min:0'],
            'billing_period' => ['sometimes', Rule::in(['monthly', 'yearly'])],
            'commission_rate' => ['nullable', 'numeric', 'min:0', 'max:1'],
            'trial_days' => ['nullable', 'integer', 'min:0'],
            'benefits' => ['nullable', 'array'],
            'limits' => ['nullable', 'array'],
            'is_active' => ['sometimes', 'boolean'],
            'position' => ['nullable', 'integer', 'min:0'],
        ]);

        $plan->update($data);

        return $this->ok(['id' => $plan->id, 'is_active' => $plan->is_active]);
    }

    // ---------------- Liste noire (ADM-02) ----------------

    /** GET /admin/blacklist */
    public function blacklist(): JsonResponse
    {
        return $this->ok(BlacklistEntry::with(['user:id,name,phone'])->latest()->paginate(50)
            ->through(fn (BlacklistEntry $b) => [
                'id' => $b->id, 'user' => $b->user ? ['id' => $b->user->id, 'name' => $b->user->name, 'phone' => $b->user->phone] : null,
                'type' => $b->type, 'reason' => $b->reason, 'status' => $b->status,
                'created_at' => $b->created_at?->toIso8601String(),
            ]));
    }

    /** POST /admin/blacklist — exclure un utilisateur. */
    public function storeBlacklist(Request $request): JsonResponse
    {
        $data = $request->validate([
            'user_id' => ['required', 'integer', 'exists:users,id'],
            'type' => ['required', Rule::in(['ban', 'warning', 'restriction'])],
            'reason' => ['required', 'string', 'max:500'],
            'details' => ['nullable', 'array'],
        ]);

        $entry = BlacklistEntry::create([
            ...$data,
            'created_by' => $request->user()->id,
            'status' => 'active',
        ]);

        // Exclusion ferme : suspension du compte.
        if ($data['type'] === 'ban') {
            User::whereKey($data['user_id'])->update(['status' => 'suspended']);
        }

        AuditService::log('blacklist.add', $entry, null, $data);

        return $this->created(['id' => $entry->id, 'status' => $entry->status]);
    }

    /** POST /admin/blacklist/{entry}/lift — lever une exclusion. */
    public function liftBlacklist(Request $request, BlacklistEntry $entry): JsonResponse
    {
        $entry->update([
            'status' => 'lifted',
            'lifted_at' => now(),
            'lifted_by' => $request->user()->id,
        ]);

        if ($entry->type === 'ban' && $entry->user) {
            $entry->user->update(['status' => 'active']);
        }

        AuditService::log('blacklist.lift', $entry, null, ['status' => 'lifted']);

        return $this->ok(['id' => $entry->id, 'status' => $entry->status]);
    }

    // ---------------- Versions & feature flags (ADM-09) ----------------

    /** GET /admin/app-versions */
    public function appVersions(): JsonResponse
    {
        return $this->ok(AppVersion::orderBy('platform')->get()
            ->map(fn (AppVersion $v) => [
                'id' => $v->id, 'platform' => $v->platform, 'min_version' => $v->min_version,
                'latest_version' => $v->latest_version, 'store_url' => $v->store_url,
                'force_update' => $v->force_update,
            ]));
    }

    /** POST /admin/app-versions — contrôle de version minimale (ADM-09). */
    public function storeAppVersion(Request $request): JsonResponse
    {
        $data = $request->validate([
            'platform' => ['required', Rule::in(['android', 'ios'])],
            'min_version' => ['required', 'string', 'max:20'],
            'latest_version' => ['required', 'string', 'max:20'],
            'store_url' => ['nullable', 'url', 'max:500'],
            'force_update' => ['sometimes', 'boolean'],
        ]);

        $version = AppVersion::updateOrCreate(['platform' => $data['platform']], $data);

        return $this->created(['id' => $version->id, 'platform' => $version->platform]);
    }

    /** GET /admin/feature-flags */
    public function featureFlags(): JsonResponse
    {
        return $this->ok(FeatureFlag::orderBy('key')->get()
            ->map(fn (FeatureFlag $f) => [
                'id' => $f->id, 'key' => $f->key, 'enabled' => $f->enabled, 'rules' => $f->rules,
            ]));
    }

    /** POST /admin/feature-flags — interrupteur de fonctionnalité (ADM-09). */
    public function storeFeatureFlag(Request $request): JsonResponse
    {
        $data = $request->validate([
            'key' => ['required', 'string', 'max:80'],
            'enabled' => ['required', 'boolean'],
            'rules' => ['nullable', 'array'],
        ]);

        $flag = FeatureFlag::updateOrCreate(['key' => $data['key']], [
            'enabled' => $data['enabled'],
            'rules' => $data['rules'] ?? null,
        ]);

        AuditService::log('feature_flag.set', $flag, null, ['enabled' => $flag->enabled]);

        return $this->created(['id' => $flag->id, 'key' => $flag->key, 'enabled' => $flag->enabled]);
    }
}
