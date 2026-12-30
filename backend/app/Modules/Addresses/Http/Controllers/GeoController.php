<?php

namespace App\Modules\Addresses\Http\Controllers;

use App\Modules\Addresses\Models\City;
use App\Modules\Addresses\Models\Landmark;
use App\Modules\Addresses\Models\Neighborhood;
use App\Modules\Addresses\Models\Zone;
use App\Shared\Http\Controllers\ApiController;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * Référentiel géographique public : villes, quartiers, repères, zones (ADR).
 */
class GeoController extends ApiController
{
    /** GET /geo/cities — villes actives. */
    public function cities(): JsonResponse
    {
        return $this->ok(City::where('is_active', true)
            ->orderBy('position')->get(['id', 'name', 'slug', 'region']));
    }

    /** GET /geo/cities/{city}/neighborhoods — quartiers d'une ville (autocomplétion locale). */
    public function neighborhoods(City $city): JsonResponse
    {
        abort_unless($city->is_active, 404);

        return $this->ok(Neighborhood::where('city_id', $city->id)
            ->where('is_active', true)
            ->orderBy('position')
            ->get(['id', 'name', 'slug', 'latitude', 'longitude']));
    }

    /** GET /geo/landmarks — repères connus (recherche par ville/quartier/texte). */
    public function landmarks(Request $request): JsonResponse
    {
        $data = $request->validate([
            'city_id' => ['sometimes', 'integer', 'exists:cities,id'],
            'neighborhood_id' => ['sometimes', 'integer', 'exists:neighborhoods,id'],
            'type' => ['sometimes', 'string', 'max:40'],
            'q' => ['sometimes', 'string', 'max:120'],
        ]);

        $landmarks = Landmark::where('is_active', true)
            ->when($data['city_id'] ?? null, fn (Builder $q, $v) => $q->where('city_id', $v))
            ->when($data['neighborhood_id'] ?? null, fn (Builder $q, $v) => $q->where('neighborhood_id', $v))
            ->when($data['type'] ?? null, fn (Builder $q, $v) => $q->where('type', $v))
            ->when($data['q'] ?? null, function (Builder $q, $term) {
                $term = '%'.str_replace(['%', '_'], '', $term).'%';
                $q->whereRaw('LOWER(name) LIKE LOWER(?)', [$term]);
            })
            ->orderBy('name')
            ->limit(30)
            ->get(['id', 'name', 'type', 'city_id', 'neighborhood_id', 'latitude', 'longitude']);

        return $this->ok($landmarks);
    }

    /** GET /geo/zones — zones de livraison actives (avec centre et rayon). */
    public function zones(Request $request): JsonResponse
    {
        $data = $request->validate(['city_id' => ['sometimes', 'integer', 'exists:cities,id']]);

        return $this->ok(Zone::where('is_active', true)
            ->when($data['city_id'] ?? null, fn (Builder $q, $v) => $q->where('city_id', $v))
            ->orderBy('name')
            ->get(['id', 'name', 'slug', 'city_id', 'center_latitude', 'center_longitude', 'radius_meters']));
    }
}
