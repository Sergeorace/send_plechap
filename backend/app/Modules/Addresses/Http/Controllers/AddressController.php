<?php

namespace App\Modules\Addresses\Http\Controllers;

use App\Modules\Addresses\Models\Address;
use App\Shared\Http\Controllers\ApiController;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

/**
 * Carnet d'adresses du client (ADR-01 à ADR-09).
 */
class AddressController extends ApiController
{
    /** GET /addresses — adresses du client connecté. */
    public function index(Request $request): JsonResponse
    {
        $addresses = $request->user()->addresses()
            ->with(['city:id,name,slug', 'neighborhood:id,name,slug'])
            ->latest()
            ->get();

        return $this->ok($addresses);
    }

    /** POST /addresses — nouvelle adresse (domicile, bureau, autre). */
    public function store(Request $request): JsonResponse
    {
        $data = $request->validate($this->rules());

        $address = DB::transaction(function () use ($request, $data) {
            if ($data['is_default'] ?? false) {
                $request->user()->addresses()->update(['is_default' => false]);
            }

            $address = $request->user()->addresses()->create($data);
            $this->storeMedia($request, $address);

            // Première adresse = adresse par défaut implicite.
            if ($request->user()->addresses()->count() === 1) {
                $address->update(['is_default' => true]);
            }

            return $address;
        });

        return $this->created($address->load(['city:id,name,slug', 'neighborhood:id,name,slug'])->toArray());
    }

    /** GET /addresses/{address} */
    public function show(Request $request, Address $address): JsonResponse
    {
        $this->authorizeOwnership($request, $address);

        return $this->ok($address->load(['city', 'neighborhood']));
    }

    /** PATCH /addresses/{address} */
    public function update(Request $request, Address $address): JsonResponse
    {
        $this->authorizeOwnership($request, $address);

        $data = $request->validate($this->rules(partial: true));

        DB::transaction(function () use ($request, $address, $data) {
            if ($data['is_default'] ?? false) {
                $request->user()->addresses()->where('id', '!=', $address->id)
                    ->update(['is_default' => false]);
            }
            $address->update($data);
            $this->storeMedia($request, $address);
        });

        return $this->ok($address->fresh(['city', 'neighborhood']));
    }

    /** DELETE /addresses/{address} */
    public function destroy(Request $request, Address $address): JsonResponse
    {
        $this->authorizeOwnership($request, $address);

        $address->delete();

        return $this->ok(['deleted' => true]);
    }

    /** POST /addresses/{address}/confirm-position — confirmation de position (ADR-04). */
    public function confirmPosition(Request $request, Address $address): JsonResponse
    {
        $this->authorizeOwnership($request, $address);

        $data = $request->validate([
            'latitude' => ['required', 'numeric', 'between:-90,90'],
            'longitude' => ['required', 'numeric', 'between:-180,180'],
            'place_code' => ['nullable', 'string', 'max:30'],
        ]);

        $address->update($data + ['position_confirmed' => true]);

        return $this->ok($address->fresh(['city', 'neighborhood']));
    }

    private function storeMedia(Request $request, Address $address): void
    {
        $updates = [];
        if ($request->hasFile('voice_note')) {
            $updates['voice_note_path'] = $request->file('voice_note')->store('addresses/voice', 'public');
        }
        if ($request->hasFile('facade_photo')) {
            $updates['facade_photo_path'] = $request->file('facade_photo')->store('addresses/facades', 'public');
        }
        if ($updates) {
            $address->update($updates);
        }
    }

    private function authorizeOwnership(Request $request, Address $address): void
    {
        abort_unless($address->user_id === $request->user()->id || $request->user()->isAdmin(), 403);
    }

    private function rules(bool $partial = false): array
    {
        $req = $partial ? 'sometimes' : 'required';

        return [
            'label' => ['sometimes', Rule::in(['home', 'work', 'other'])],
            'city_id' => [$req, 'integer', 'exists:cities,id'],
            'neighborhood_id' => ['nullable', 'integer', 'exists:neighborhoods,id'],
            'landmark' => ['nullable', 'string', 'max:150'],
            'details' => ['nullable', 'string', 'max:1000'],
            'latitude' => ['nullable', 'numeric', 'between:-90,90'],
            'longitude' => ['nullable', 'numeric', 'between:-180,180'],
            'place_code' => ['nullable', 'string', 'max:30'],
            'position_confirmed' => ['sometimes', 'boolean'],
            'is_default' => ['sometimes', 'boolean'],
            'voice_note' => ['nullable', 'file', 'max:10240'],
            'facade_photo' => ['nullable', 'image', 'max:8192'],
        ];
    }
}
