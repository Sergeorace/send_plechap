<?php

namespace App\Modules\Shops\Support;

use App\Models\User;
use App\Modules\Shops\Models\Shop;
use Illuminate\Auth\Access\AuthorizationException;

/**
 * Contrôle d'accès aux ressources d'une boutique (espace commerçant).
 *
 * Seules deux autorisations existent :
 * - administrateur : accès complet ;
 * - propriétaire de la boutique (owner_id) : accès complet.
 *
 * Il n'existe aucun employé de boutique : le propriétaire gère directement
 * sa boutique (règle métier BOU).
 */
final class ShopAccess
{
    public static function authorize(User $user, Shop $shop): void
    {
        abort_unless(static::isMember($user, $shop), 403, 'Accès refusé à cette boutique.');
    }

    public static function isMember(User $user, Shop $shop): bool
    {
        return $user->isAdmin() || (int) $shop->owner_id === (int) $user->id;
    }
}