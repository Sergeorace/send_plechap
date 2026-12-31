# Règles métier fondamentales — Pléchap

Ces quatre règles sont contraintes obligatoires. Priment sur toute documentation,
ancien code ou hypothèse contraire. Elles sont appliquées dans les migrations, les
modèles, les relations, les services, les contrôleurs, les Form Requests, les
middlewares/polices, les seeders, les tests et la documentation OpenAPI.

## 1. Un utilisateur possède un seul rôle

Rôles autorisés : `client`, `merchant`, `courier`, `admin`. Aucun cumul, aucune
bascule simultanée.

- Schéma : `user_role.user_id` est **UNIQUE** (au plus une ligne par utilisateur).
- Modèle : `User::roles()` est une relation `belongsToMany` vers `user_role` sans
  pivot `shop_id`.
- Métier : `MerchantShopController::store` refuse un changement de rôle avec
  `409 role_conflict` si l'utilisateur a déjà un autre rôle.
- Aucune route `POST /me/roles/{role}` n'existe : le rôle n'est jamais choisi par
  le client.
- Seeders : 4 rôles seulement (plus de `shop_employee`, plus de `relay_manager`).

Tests : `FundamentalRulesTest::test_user_cannot_gain_a_second_role_through_the_api`,
`test_database_enforces_a_single_role_per_user`.

## 2. Un commerçant possède au maximum une boutique

- Schéma : `shops.owner_id` est **UNIQUE** (contrainte d'intégrité référentielle).
- Modèle : `User::shops()` est un `hasOne`.
- Métier : `MerchantShopController::store` renvoie `409 shop_already_exists` si
  une boutique existe déjà pour l'utilisateur.
- Un commerçant peut modifier sa boutique existante (PATCH/status/horaires/
  settings), pas en créer une deuxième.

Tests : `FundamentalRulesTest::test_merchant_cannot_own_a_second_shop`,
`test_database_enforces_one_shop_per_merchant`,
`MerchantCatalogTest::test_second_shop_is_rejected`.

## 3. Une boutique n'a aucun employé

Le propriétaire est le seul gestionnaire. Aucun système d'employés, d'invitations
ou de comptes rattachés à une boutique.

- Aucune table `shop_employees` (supprimée par la migration), aucun modèle
  `ShopEmployee`, aucune relation `employees()` / `shopEmployments()`.
- Aucune route `/merchant/shops/{shop}/employees` (retirées) : elles renvoient
  `404`.
- `ShopAccess` n'autorise que le propriétaire (`shops.owner_id`) ou l'administrateur.

Tests : `FundamentalRulesTest::test_no_shop_employee_entity_or_endpoints_exist`,
`MerchantCatalogTest::test_non_owner_cannot_manage_shop_and_employee_endpoints_removed`.

## 4. Une livraison ne peut jamais exister sans commande

- Schéma : `deliveries.order_id` est **NOT NULL** avec une clé étrangère vers
  `orders` (suppression en cascade pour conserver l'intégrité logique).
- Création exclusivement via `DeliveryService::createForOrder(Order)` à partir d'une
  commande existante et confirmée. La méthode `createSimple` a été supprimée.
- `POST /merchant/shops/{shop}/deliveries` exige `order_id` (exists + commande de
  la boutique + statut confirmée) ; sans commande ou commande inconnue : `422` ;
  commande déjà livrée : `409 delivery_already_exists`.
- Une commande manuelle (téléphone/WhatsApp) doit d'abord être créée dans le
  système, puis sa livraison peut être créée à partir de cette commande.

Tests : `FundamentalRulesTest::test_delivery_cannot_exist_without_an_order`,
`test_delivery_is_created_from_an_existing_confirmed_order`,
`DeliveriesFlowTest`.

## Migration et base de données

Les migrations ont été modifiées pour refléter le schéma final. Pour une base de
développement existante, reconstruire le schéma (`php artisan migrate:fresh`) ou
appliquer un nettoyage manuel : supprimer `shop_employees`, dédupliquer
`user_role`/`shops` puis ajouter les contraintes uniques, et renseigner
`deliveries.order_id` avant de passer la colonne en `NOT NULL`.

## Matrice de vérification

| Règle | Contrainte DB | Contrôle métier | Endpoint | Test |
|---|---|---|---|---|
| Rôle unique | `unique(user_id)` | 409 `role_conflict` | `POST /merchant/shops` | FundamentalRulesTest |
| Boutique unique | `unique(owner_id)` | 409 `shop_already_exists` | `POST /merchant/shops` | FundamentalRulesTest |
| Aucun employé | absence de table | 404 routes | `/employees` | FundamentalRulesTest + MerchantCatalogTest |
| Livraison liée | `order_id` NOT NULL + FK | 422/409 | `POST /merchant/shops/{shop}/deliveries` | FundamentalRulesTest + DeliveriesFlowTest |
> Les offres d’abonnement n’appliquent aucune limite d’employés ou de boutiques : les limites mentionnées au cahier des charges (ABO-09) sont remplacées par les règles 3.1 à 3.3. Seule la limite d’articles reste contrôlée (`max_products`).
