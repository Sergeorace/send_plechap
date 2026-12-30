<?php

use App\Models\User;
use App\Modules\Couriers\Models\Courier;
use App\Modules\Shops\Models\Shop;
use App\Modules\Shops\Support\ShopAccess;
use Illuminate\Support\Facades\Broadcast;

Broadcast::channel('App.Models.User.{id}', function ($user, $id) {
    return (string) $user->id === (string) $id;
});

// Position et statuts visibles par le client via le code de suivi :
// le canal `track.{tracking_number}` reste public, le numéro fait office de secret.

// Carte en direct de la boutique : membres uniquement (propriétaire, employé, admin).
Broadcast::channel('shop.{shopId}', function (User $user, int $shopId) {
    $shop = Shop::find($shopId);

    return $shop !== null && ShopAccess::isMember($user, $shop);
});

// Canal personnel du livreur : uniquement son propre user_id.
Broadcast::channel('courier.{userId}', function (User $user, int $userId) {
    return (int) $user->id === $userId
        && Courier::where('user_id', $user->id)->exists();
});
