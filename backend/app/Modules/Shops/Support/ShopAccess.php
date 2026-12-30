<?php

namespace App\Modules\Shops\Support;

use App\Models\User;
use App\Modules\Shops\Models\Shop;
use App\Modules\Shops\Models\ShopEmployee;
use Illuminate\Auth\Access\AuthorizationException;

/**
 * Contrôle d'accès aux ressources d'une boutique (espace commerçant).
 *
 * - administrateur : accès complet ;
 * - propriétaire (owner_id) : accès complet ;
 * - employé actif (shop_employees.status = active) : accès limité aux
 *   permissions de son contrat (RF-CPT-06 — jamais les finances).
 */
final class ShopAccess
{
    public static function employee(User $user, Shop $shop): ?ShopEmployee
    {
        return ShopEmployee::where('shop_id', $shop->id)
            ->where('user_id', $user->id)
            ->where('status', 'active')
            ->first();
    }

    public static function isMember(User $user, Shop $shop): bool
    {
        return $user->isAdmin()
            || $shop->owner_id === $user->id
            || self::employee($user, $shop) !== null;
    }

    public static function can(User $user, Shop $shop, ?string $permission = null): bool
    {
        if ($user->isAdmin() || $shop->owner_id === $user->id) {
            return true;
        }

        $employee = self::employee($user, $shop);

        if (! $employee) {
            return false;
        }

        return $permission === null || $employee->can($permission);
    }

    /**
     * @throws AuthorizationException
     */
    public static function authorize(User $user, Shop $shop, ?string $permission = null): void
    {
        if (! self::can($user, $shop, $permission)) {
            throw new AuthorizationException('Accès refusé à cette boutique.');
        }
    }
}
