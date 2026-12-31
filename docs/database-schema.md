# Schéma de base de données — Pléchap

Base : **PostgreSQL + PostGIS** (SQLite compatible pour les tests).
Toutes les migrations sont dans `backend/database/migrations/` et couvertes par les seeders.

Montants : entiers en **FCFA (XOF)**, colonnes `*_xof`. Coordonnées : `latitude`/`longitude` `decimal(10,7)` ; colonne `geom geography(Point,4326)` ajoutée sur PostgreSQL uniquement.

## Identité et accès (CPT)

| Table | Contenu |
|---|---|
| `users` | Téléphone (auth OTP), email facultatif, `pin_hash`, `status`, `reliability_score`, soft delete |
| `roles` / `permissions` / `role_permission` / `user_role` | Un seul rôle par utilisateur (`client`, `merchant`, `courier`, `admin`), permissions granulaires, `user_role.user_id` unique |
| `otp_codes` | Codes OTP hachés, expiration, tentatives max, `purpose` (login/register/phone_change/pin_reset) |
| `devices` | Appareils, jetons FCM, version app, dernière vue |
| `consents` | Consentements historisés (localisation, pièces, photos, affichage public) |
| `audit_logs` | Journal d'audit : qui, quoi, quand, anciennes/nouvelles valeurs, `request_id` |
| `personal_access_tokens` | Jetons Sanctum (accès 15 min, refresh rotatif) |

## Boutiques (BOU)

`shops` (slug unique, `owner_id` UNIQUE : un commerçant = une boutique, statuts pending/active/suspended/temporarily_closed, badge vérifié, horaires json, soft delete) · `shop_hours` · `shop_settings` (paiements acceptés, payeur frais de livraison, seuil livraison offerte, politique retour, zones, livreurs privés) · `relay_points` (capacité, horaires, commission, gestionnaire).

## Catalogue (ART)

`categories` (auto-référencées) · `products` (statuts draft/published/hidden/sold_out/archived, promo avec dates, condition neuf/occasion, taille colis, compteurs vues/ventes) · `product_photos` (max 8) · `product_variants` (attributs json, prix/stock propres) · `tags` + `product_tag` · `stock_movements` (entry/sale/cancellation/correction/return, stock_after) · `promo_codes` · `favorites` (favoris + wishlist).

## Commandes (CMD)

`carts` (user ou `guest_token`) · `cart_items` (snapshot prix, `shop_id` dénormalisé) · `orders` (une par boutique, `order_number` unique, machine à états, 3 modes de paiement, `idempotency_key`, deadline confirmation commerçant) · `order_items` (snapshots titre/prix) · `order_status_histories`.

Machine à états commande : `pending_merchant → confirmed|rejected → preparing → ready → picked_up → in_transit → delivered` ; `cancelled`, `failed`, `returned`.

## Adresses et zones (ADR)

`cities` · `neighborhoods` · `landmarks` (repères : marchés, écoles, stations…) · `zones` (boundary GeoJSON ou centre+rayon) · `delivery_tariffs` (par zone/boutique/méthode, seuil livraison offerte, payeur) · `addresses` (carnet client, repère, précisions, GPS, `place_code`, position confirmée, note vocale, photo façade).

## Livraison et livreurs (LIV/LVR/SUI)

`couriers` (statuts, véhicule, plaque, note, taux d'acceptation, zones, consentement affichage public) · `courier_documents` (pièces privées, validation admin) · `courier_availabilities` (online/offline/on_break + position) · `deliveries` (tracking_number + short_code, statuts, modes d'attribution, adresses pickup/dropoff, COD, créneau, point relais) · `delivery_status_histories` · `delivery_offers` (offres 60 s par rounds, score) · `gps_positions` (historique positions) · `delivery_proofs` (photos, code remise, géofence 150 m, dérogation) · `incidents` (motifs normalisés, tentatives de contact, photos, résolution).

## Paiements et finances (PAI)

`payments` (référence unique, provider tmoney/flooz/card/cash, `idempotency_key`, payload) · `webhook_events` (signature, idempotence provider+event_id) · `escrows` (séquestre → release/refund/disputed) · `wallets` + `wallet_transactions` (immuables) · `courier_cashboxes` (espèces, plafond) · `remittances` (reversements avec preuve) · `commissions` · `refunds` · `ledger_accounts` + `ledger_transactions` + `ledger_entries` (**écritures équilibrées, aucune modification/suppression** — corrections par écritures inverses).

## Abonnements (ABO)

`subscription_plans` (audience merchant/courier, prix, commission, limites json, essai) · `subscriptions` (trialing/active/past_due/grace_period/cancelled/expired, grâce 7 j) · `subscription_invoices` (PDF).

## Confiance et litiges (CNF/EVA/INC)

`reviews` (1-5 étoiles, critères json, achat vérifié, réponse commerçant, anti-doublon par contrainte unique) · `disputes` (arbitrage admin, SLA, décision/remboursement/indemnisation) · `dispute_evidences` (privé) · `blacklist_entries` (motif, recours).

## Communication, support, contenu, transverse (COM/SUP/ADM/MOB)

`notifications` · `notification_preferences` · `message_templates` (placeholders `{var}`) · `support_tickets` + `ticket_messages` · `reports` (signalements boutique/article/user) · `banners` · `info_pages` · `feature_flags` (remote config) · `app_versions` (version minimale, force update) · `idempotency_keys`.

## Relations clés

- `user → role` (1-1 via `user_role`, `user_id` UNIQUE : un seul rôle par utilisateur)
- `merchant → shop` (1-1, `shops.owner_id` UNIQUE) ; `shop → products → photos/variants/stock_movements`
- `cart → cart_items` ; panier multi-boutiques → **une `order` par `shop_id`** → une `delivery` par commande (`deliveries.order_id` NOT NULL + FK)
- `delivery → offers → courier` ; `delivery → proofs/incidents/gps_positions`
- `payment → escrow → order` ; `wallet_transactions` alimente `wallets`
- `subscription → invoices` ; `commission` sur order/delivery
- `dispute → order + delivery + evidences`

## Contraintes notables

- Tokens Sanctum : accès 15 min + refresh rotatif (CPT-09).
- OTP : code haché, expiration, max 5 tentatives (CPT-01).
- Stock : décrément à la confirmation, restauration à l'annulation, `stock_movements` historisé (ART-03/10).
- Webhooks : `webhook_events` unique `(provider, event_id)` → rejouable sans double effet (PAI-10).
- Journal comptable : append-only (RF-PAI-10).
- Avis : unicité `(author, delivery/product/shop/courier)` (EVA anti-abus).
