<?php

namespace App\Modules\Authentication\Http\Controllers;

use App\Models\User;
use App\Modules\Authentication\Http\Requests\RefreshTokenRequest;
use App\Modules\Authentication\Http\Requests\RequestOtpRequest;
use App\Modules\Authentication\Http\Requests\VerifyOtpRequest;
use App\Modules\Authentication\Http\Resources\UserResource;
use App\Modules\Authentication\Services\OtpService;
use App\Modules\Authentication\Services\TokenService;
use App\Modules\Users\Models\Device;
use App\Modules\Users\Models\Role;
use App\Shared\Http\Controllers\ApiController;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Laravel\Sanctum\PersonalAccessToken;

class AuthController extends ApiController
{
    public function __construct(
        private readonly OtpService $otp,
        private readonly TokenService $tokens,
    ) {}

    /** POST /auth/otp/request — envoie un code OTP par SMS. */
    public function requestOtp(RequestOtpRequest $request): JsonResponse
    {
        $data = $request->validated();
        $this->otp->send($data['phone'], $data['purpose'] ?? 'login', $request->ip());

        return $this->ok([
            'phone' => $data['phone'],
            'expires_in_seconds' => (int) config('plechap.otp.ttl_minutes') * 60,
            'resend_after_seconds' => (int) config('plechap.otp.resend_cooldown_seconds'),
        ], null, 202);
    }

    /** POST /auth/otp/verify — vérifie le code et connecte/crée le compte. */
    public function verifyOtp(VerifyOtpRequest $request): JsonResponse
    {
        $data = $request->validated();
        $purpose = $data['purpose'] ?? 'login';

        $this->otp->verify($data['phone'], $data['code'], $purpose);

        $deviceName = $data['device_id'] ?? 'unknown';

        [$user, $created] = DB::transaction(function () use ($data) {
            $user = User::where('phone', $data['phone'])->first();

            if (! $user) {
                // Création du compte (invité ou inscrit — RF-CPT-03).
                $user = User::create([
                    'name' => $data['name'] ?? 'Client Pléchap',
                    'phone' => $data['phone'],
                    'phone_verified_at' => now(),
                    'email' => $data['email'] ?? null,
                    'status' => 'active',
                ]);
                $user->roles()->sync([Role::where('slug', 'client')->value('id')]);
            } elseif ($user->phone_verified_at === null) {
                $user->update([
                    'phone_verified_at' => now(),
                    'name' => $data['name'] ?? $user->name,
                    'email' => $data['email'] ?? $user->email,
                ]);
            }

            if ($user->status === 'suspended' || $user->status === 'banned') {
                abort(403, 'Ce compte est suspendu.');
            }

            return [$user->fresh(['roles']), $user->wasRecentlyCreated];
        });

        $this->registerDevice($user, $data, $deviceName);

        return $this->ok([
            'user' => new UserResource($user),
            'tokens' => $this->tokens->issue($user, $deviceName),
            'account_created' => $created,
        ], null, $created ? 201 : 200);
    }

    /** POST /auth/refresh — renouvellement rotatif du refresh token. */
    public function refresh(RefreshTokenRequest $request): JsonResponse
    {
        $plain = $request->validated('refresh_token');
        $token = PersonalAccessToken::findToken($plain);

        if (! $token || $token->expires_at?->isPast()) {
            return $this->error('invalid_refresh_token', 'Jeton de renouvellement invalide ou expiré.', 401);
        }

        $pair = $this->tokens->rotate($token);

        if (! $pair) {
            return $this->error('invalid_refresh_token', 'Ce jeton ne peut pas être renouvelé.', 401);
        }

        return $this->ok(['tokens' => $pair]);
    }

    /** POST /auth/logout — révoque l'access token courant. */
    public function logout(Request $request): JsonResponse
    {
        $request->user()->currentAccessToken()?->delete();

        return $this->ok(['message' => 'Déconnecté.']);
    }

    /** POST /auth/logout-all — déconnexion de tous les appareils. */
    public function logoutAll(Request $request): JsonResponse
    {
        $this->tokens->revokeAll($request->user());

        return $this->ok(['message' => 'Tous les appareils ont été déconnectés.']);
    }

    private function registerDevice(User $user, array $data, string $deviceName): void
    {
        if (empty($data['device_id'])) {
            return;
        }

        Device::updateOrCreate(
            ['user_id' => $user->id, 'device_id' => $data['device_id']],
            [
                'platform' => $data['platform'] ?? 'android',
                'fcm_token' => $data['fcm_token'] ?? null,
                'last_seen_at' => now(),
            ]
        );
    }
}
