<?php

namespace App\Modules\Authentication\Http\Controllers;

use App\Models\User;
use App\Modules\Authentication\Http\Resources\UserResource;
use App\Modules\Authentication\Services\OtpService;
use App\Modules\Users\Models\Consent;
use App\Modules\Users\Models\Device;
use App\Modules\Users\Models\Role;
use App\Shared\Http\Controllers\ApiController;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;

class MeController extends ApiController
{
    public function __construct(private readonly OtpService $otp) {}

    /** GET /me — profil complet. */
    public function show(Request $request): JsonResponse
    {
        $user = $request->user()->load('roles');

        return $this->ok(new UserResource($user));
    }

    /** PATCH /me — mise à jour du profil. */
    public function update(Request $request): JsonResponse
    {
        $data = $request->validate([
            'name' => ['sometimes', 'string', 'max:120'],
            'email' => ['sometimes', 'nullable', 'email', 'max:190'],
            'preferred_locale' => ['sometimes', 'string', 'in:fr,ee,kab'],
        ]);

        $request->user()->update($data);

        return $this->ok(new UserResource($request->user()->fresh('roles')));
    }

    /** GET /me/roles — rôles de l'utilisateur. */
    public function roles(Request $request): JsonResponse
    {
        return $this->ok($request->user()->roles->map(fn ($r) => [
            'id' => $r->id, 'name' => $r->name, 'slug' => $r->slug, 'audience' => $r->audience,
            'shop_id' => $r->pivot->shop_id,
        ]));
    }

    /** POST /me/roles/{role} — active un rôle (bascule, RF-CPT-02). */
    public function switchRole(Request $request, Role $role): JsonResponse
    {
        $user = $request->user();

        $membership = $user->roles()->where('roles.id', $role->id)->first();
        if (! $membership) {
            return $this->error('role_not_held', 'Vous ne possédez pas ce rôle.', 403);
        }

        // La bascule est côté client (token d'accès) ; le serveur enregistre
        // le rôle actif dans la session via un claim custom si besoin.
        session(['active_role' => $role->slug]);

        return $this->ok(['active_role' => $role->slug]);
    }

    /** GET /me/devices — appareils connectés. */
    public function devices(Request $request): JsonResponse
    {
        return $this->ok($request->user()->devices()->latest('last_seen_at')->get());
    }

    /** DELETE /me/devices/{device} — déconnexion à distance d'un appareil. */
    public function revokeDevice(Request $request, Device $device): JsonResponse
    {
        abort_unless($device->user_id === $request->user()->id, 404);
        $request->user()->tokens()
            ->where('name', 'like', '%:'.$device->device_id)
            ->delete();
        $device->delete();

        return $this->ok(['message' => 'Appareil déconnecté.']);
    }

    /** GET /me/consents — historique des consentements. */
    public function consents(Request $request): JsonResponse
    {
        return $this->ok($request->user()->consents()->latest()->get());
    }

    /** POST /me/consents — enregistre un consentement. */
    public function storeConsent(Request $request): JsonResponse
    {
        $data = $request->validate([
            'type' => ['required', 'string', 'max:60'],
            'granted' => ['required', 'boolean'],
            'version' => ['sometimes', 'string', 'max:10'],
        ]);

        $consent = Consent::create([
            'user_id' => $request->user()->id,
            'type' => $data['type'],
            'granted' => $data['granted'],
            'version' => $data['version'] ?? '1.0',
            'ip_address' => $request->ip(),
        ]);

        return $this->created($consent);
    }

    /** PUT /me/pin — définit ou change le PIN (6 chiffres). */
    public function setPin(Request $request): JsonResponse
    {
        $data = $request->validate([
            'pin' => ['required', 'string', 'regex:/^[0-9]{4,8}$/'],
            'current_pin' => ['sometimes', 'string'],
        ]);

        $user = $request->user();

        if ($user->pin_hash && (! $data['current_pin'] || ! Hash::check($data['current_pin'], $user->pin_hash))) {
            throw ValidationException::withMessages(['current_pin' => ['PIN actuel incorrect.']]);
        }

        $user->update(['pin_hash' => Hash::make($data['pin'])]);

        return $this->ok(['message' => 'PIN enregistré.']);
    }

    /** POST /me/phone/change — change de numéro avec nouvelle vérification OTP. */
    public function requestPhoneChange(Request $request): JsonResponse
    {
        $data = $request->validate([
            'phone' => ['required', 'string', 'regex:/^\+?[0-9]{8,15}$/'],
        ]);

        if (User::where('phone', $data['phone'])->exists()) {
            throw ValidationException::withMessages(['phone' => ['Ce numéro est déjà utilisé.']]);
        }

        $this->otp->send($data['phone'], 'phone_change', $request->ip());

        return $this->ok(['message' => 'Code envoyé au nouveau numéro.'], null, 202);
    }

    /** POST /me/phone/confirm — confirme le changement après OTP. */
    public function confirmPhoneChange(Request $request): JsonResponse
    {
        $data = $request->validate([
            'phone' => ['required', 'string'],
            'code' => ['required', 'string', 'size:'.config('plechap.otp.length', 6)],
        ]);

        $this->otp->verify($data['phone'], $data['code'], 'phone_change');

        $request->user()->update([
            'phone' => $data['phone'],
            'phone_verified_at' => now(),
        ]);

        return $this->ok(new UserResource($request->user()->fresh('roles')));
    }

    /** DELETE /me — suppression du compte (données anonymisées). */
    public function destroy(Request $request): JsonResponse
    {
        $user = $request->user();

        // Anonymisation plutôt que suppression dure : les données financières
        // et commandes restent rattachées à un compte anonymisé.
        $user->update([
            'name' => 'Compte supprimé',
            'phone' => 'deleted:'.$user->id,
            'email' => null,
            'pin_hash' => null,
            'status' => 'deleted',
        ]);
        $user->tokens()->delete();

        return $this->ok(['message' => 'Compte supprimé.']);
    }
}
