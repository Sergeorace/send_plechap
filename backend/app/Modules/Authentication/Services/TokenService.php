<?php

namespace App\Modules\Authentication\Services;

use App\Models\User;
use Laravel\Sanctum\PersonalAccessToken;

/**
 * Jetons d'accès courts (15 min) + refresh rotatif (RF-CPT-09).
 * Le refresh token est à usage unique : chaque renouvellement l'invalide
 * et en émet un nouveau (rotation).
 */
class TokenService
{
    public const ABILITY_ACCESS = 'access';

    public const ABILITY_REFRESH = 'refresh';

    /**
     * Émet une paire access + refresh pour un utilisateur/appareil.
     *
     * @return array{access_token: string, refresh_token: string, expires_in: int, token_type: string}
     */
    public function issue(User $user, string $deviceName, array $abilities = ['*']): array
    {
        $access = $user->createToken(
            "access:{$deviceName}",
            $abilities,
            now()->addMinutes((int) config('plechap.tokens.access_ttl_minutes', 15)),
        );

        $refresh = $user->createToken(
            "refresh:{$deviceName}",
            [self::ABILITY_REFRESH],
            now()->addDays((int) config('plechap.tokens.refresh_ttl_days', 30)),
        );

        return [
            'access_token' => $access->plainTextToken,
            'refresh_token' => $refresh->plainTextToken,
            'token_type' => 'Bearer',
            'expires_in' => (int) config('plechap.tokens.access_ttl_minutes', 15) * 60,
        ];
    }

    /**
     * Renouvellement rotatif : consomme le refresh token et émet une nouvelle paire.
     */
    public function rotate(PersonalAccessToken $refreshToken): ?array
    {
        if (! $refreshToken->can(self::ABILITY_REFRESH)) {
            return null;
        }

        $user = $refreshToken->tokenable;
        $deviceName = preg_replace('/^refresh:/', '', $refreshToken->name) ?: 'unknown';

        // Révocation immédiate de l'ancien refresh (usage unique).
        $refreshToken->delete();

        // Révoque aussi l'access token associé au même appareil.
        $user->tokens()
            ->where('name', 'access:'.$deviceName)
            ->delete();

        return $this->issue($user, $deviceName);
    }

    /** Révoque tous les jetons d'un utilisateur (déconnexion globale). */
    public function revokeAll(User $user): void
    {
        $user->tokens()->delete();
    }

    /** Révoque les jetons d'un appareil précis. */
    public function revokeDevice(User $user, string $deviceName): int
    {
        return $user->tokens()
            ->where('name', 'like', '%:'.$deviceName)
            ->delete();
    }
}
