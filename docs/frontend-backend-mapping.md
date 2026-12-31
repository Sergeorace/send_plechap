# Mapping frontend ↔ backend

Référence de correspondance entre les écrans/fonctionnalités des applications
Flutter (monorepo `frontend/`) et les endpoints Laravel (`backend/`, préfixe
`/api/v1`). Spec OpenAPI complète : [`api/openapi.yaml`](api/openapi.yaml).

## Conventions de l'API

| Aspect | Convention |
|---|---|
| Base URL | `{API_BASE_URL}` = `http://localhost:8000/api/v1` (déjà le défaut de `ApiConfig.baseUrl`) |
| Auth | `Authorization: Bearer <access_token>` — obtenu via OTP (`POST /auth/otp/*`) |
| Succès | Enveloppe `{ "data": ... }` ; listes paginées : `data: { data: [...], links, meta }` |
| Erreur | `{ "error": { "code": "...", "message": "...", "details": {...} } }` |
| Montants | Entiers en FCFA (`*_xof`) — jamais de flottants |
| Dates | ISO 8601 (`created_at`, `*_at`) |
| Idempotence | `Idempotency-Key` ou champ `idempotency_key` sur les mutations sensibles (checkout, paiements) |
| Temps réel | Laravel Reverb / broadcasting sur les canaux livraison (événements `DeliveryStatusChanged`, `DeliveryOfferCreated`) |

## Authentification (CPT)

| Écran / action | Endpoint |
|---|---|
| Saisie numéro → demande OTP | `POST /auth/otp/request` `{phone}` |
| Vérification code → tokens | `POST /auth/otp/verify` `{phone, code, device_name}` → `{access_token, refresh_token}` |
| Renouvellement token | `POST /auth/refresh` `{refresh_token}` |
| Déconnexion / tout déconnecter | `POST /auth/logout` · `POST /auth/logout-all` |
| Profil courant | `GET /me` · `PATCH /me` · `DELETE /me` |
| Rôles disponibles / choix | `GET /me/roles` · `POST /me/roles/{role}` |
| PIN de confirmation | `PUT /me/pin` `{pin}` |
| Changement de téléphone | `POST /me/phone/change` → `POST /me/phone/confirm` |
| Consentements (CGU, données) | `GET /me/consents` · `POST /me/consents` |
| Appareils enregistrés | `GET /me/devices` · `DELETE /me/devices/{device}` |

## Vitrine publique (VIT)

| Écran | Endpoint |
|---|---|
| Page d'accueil (bannières, catégories, boutiques, produits à la une) | `GET /home` |
| Recherche catalogue | `GET /catalog/products?search=&category_id=&shop_id=&sort=` |
| Détail produit | `GET /catalog/products/{product}` |
| Liste des boutiques | `GET /shops?search=&category_id=` |
| Fiche boutique publique | `GET /shops/{slug}` (aussi `GET /boutique/{slug}`) |
| Avis boutique | `GET /shops/{shop}/reviews` |
| Avis produit | `GET /products/{product}/reviews` |
| Avis livreur | `GET /couriers/{courier}/reviews` |
| Catégories | `GET /categories` |
| Suivi de commande par code (invité) | `GET /track/{code}` |
| Tarifs de livraison | `GET /delivery-pricing` |
| Pages d'information (CGU, aide…) | `GET /info-pages` · `GET /info-pages/{slug}` |
| Géographie (villes, quartiers, repères, zones) | `GET /geo/cities` · `GET /geo/cities/{city}/neighborhoods` · `GET /geo/landmarks` · `GET /geo/zones` |
| Config app (versions, feature flags) | `GET /app/config` |

## Adresses & panier (ADR)

| Écran | Endpoint |
|---|---|
| Carnet d'adresses | `GET/POST /addresses` · `GET/PATCH/DELETE /addresses/{address}` |
| Confirmer position GPS | `POST /addresses/{address}/confirm-position` |
| Panier (groupé par boutique) | `GET /cart` · `DELETE /cart` |
| Ajouter / modifier / retirer article | `POST /cart/items` · `PATCH/DELETE /cart/items/{item}` |

## Commandes (CMD)

| Écran | Endpoint |
|---|---|
| Passer commande (tunnel adresses → livraison → paiement) | `POST /orders/checkout` — voir `CheckoutPayload` dans openapi.yaml |
| Mes commandes | `GET /orders?status=` |
| Détail commande | `GET /orders/{order}` |
| Annuler | `POST /orders/{order}/cancel` |
| Payer une commande | `POST /orders/{order}/pay` · `GET /orders/{order}/payment` |
| Reçu | `GET /orders/{order}/receipt` |
| Recommander | `POST /orders/{order}/reorder` |

## Paiements, livraison & avis (PAI/LIV/EVA/INC)

| Écran | Endpoint |
|---|---|
| Suivi livraison temps réel | `GET /orders/{order}` (delivery + statuts) + broadcasting Reverb |
| Noter une commande livrée | `POST /orders/{order}/reviews` (livraison + article + boutique) |
| Avis libres (livreur→boutique…) | `POST /reviews` · `GET /reviews/mine` |
| Réponse commerçant à un avis | `POST /reviews/{review}/reply` |
| Ouvrir un litige | `POST /disputes` (multipart : description + photos) |
| Mes litiges | `GET /disputes/mine` · `GET /disputes/{dispute}` |
| Ajouter des pièces | `POST /disputes/{dispute}/evidences` |

## Notifications (COM)

| Écran | Endpoint |
|---|---|
| Centre de notifications | `GET /notifications?unread_only=` |
| Marquer lu / tout lire | `POST /notifications/{id}/read` · `POST /notifications/read-all` |
| Préférences par catégorie | `GET /notifications/preferences` · `PUT /notifications/preferences` |

## Support & signalement (SUP)

| Écran | Endpoint |
|---|---|
| FAQ par profil | `GET /support/faq?profile=client\|merchant\|courier` |
| Contact rapide | `GET /support/contact` |
| Créer un ticket | `POST /support/tickets` (multipart : pièces jointes) |
| Mes tickets / détail / réponse | `GET /support/tickets` · `GET /support/tickets/{id}` · `POST /support/tickets/{id}/messages` |
| Signaler un abus | `POST /reports` `{target_type, target_id, reason}` · `GET /reports/mine` |

## Espace commerçant (BOU/ART)

| Écran | Endpoint |
|---|---|
| Mes boutiques / créer | `GET/POST /merchant/shops` |
| Fiche boutique (édition, horaires, partage, statut) | `GET/PATCH /merchant/shops/{shop}` · `PUT /merchant/shops/{shop}/hours` · `PUT /merchant/shops/{shop}/settings` · `GET /merchant/shops/{shop}/share` · `PATCH /merchant/shops/{shop}/status` |
| Tableau de bord boutique | `GET /merchant/shops/{shop}/dashboard` |
| Produits (CRUD, photos, variantes, stock, duplication, import) | `GET/POST /merchant/shops/{shop}/products` · `GET/PATCH/DELETE /merchant/products/{product}` · `POST /merchant/products/{product}/photos` · `POST/PATCH/DELETE /merchant/products/{product}/variants/{variant}` · `PUT /merchant/products/{product}/stock` · `GET /merchant/products/{product}/stock-movements` · `POST /merchant/products/{product}/duplicate` · `POST /merchant/shops/{shop}/products/bulk` |
| Commandes reçues | `GET /merchant/shops/{shop}/orders` · `GET /merchant/orders/{order}` |
| Confirmer / rejeter / changer statut | `POST /merchant/orders/{order}/confirm` · `POST /merchant/orders/{order}/reject` · `POST /merchant/orders/{order}/status` |
| Commande manuelle | `POST /merchant/shops/{shop}/orders/manual` |
| Livraisons boutique | `GET /merchant/shops/{shop}/deliveries` · `POST /merchant/shops/{shop}/deliveries` (depuis un `order_id` existant et confirmé) · `GET /merchant/deliveries/{delivery}` · `POST /merchant/deliveries/{delivery}/assign` · `POST /merchant/deliveries/{delivery}/cancel` · `GET /merchant/deliveries/{delivery}/label` |
| Employés | *Non conforme au cahier des charges* : aucun modèle, table ni endpoint d’employés de boutique. Le propriétaire gère sa boutique. |
| Rapports & export | `GET /merchant/shops/{shop}/reports?from=&to=` · `GET /merchant/shops/{shop}/reports/orders.csv` |

## Espace livreur (LVR)

| Écran | Endpoint |
|---|---|
| Profil livreur / candidature | `GET /courier/me` · `PATCH /courier/me` · `POST /courier/apply` |
| Disponibilité & position GPS | `POST /courier/availability` · `POST /courier/location` |
| Offres de course | `GET /courier/offers` · `POST /courier/offers/{offer}/accept` · `POST /courier/offers/{offer}/decline` |
| Mes courses | `GET /courier/deliveries` · `GET /courier/deliveries/{delivery}` |
| Transition de statut + COD | `POST /courier/deliveries/{delivery}/status` · `POST /courier/deliveries/{delivery}/cod` |
| Incidents | `GET/POST /courier/incidents` |
| Portefeuille & reversements | `GET /courier/wallet` · `GET/POST /courier/remittances` |
| Rapports livreur | `GET /courier/reports` |
| Livreurs disponibles (public) | `GET /couriers/available` |

## Abonnements (ABO)

| Écran | Endpoint |
|---|---|
| Offres publiques | `GET /subscriptions/plans?audience=merchant\|courier` |
| Mon abonnement | `GET /subscriptions/mine` · `POST /subscriptions` · `POST /subscriptions/{id}/cancel` · `POST /subscriptions/{id}/change` |
| Factures | `GET /subscriptions/{id}/invoices` |

## Administration (ADM/RAP/modération)

Toutes sous `role:admin`. Voir `docs/api/openapi.yaml` (tags `Administration — *`,
`Modération`, `Rapports — Administration`, `Support — Administration`).

| Domaine | Endpoints |
|---|---|
| Acteurs | `/admin/users`, `/admin/shops`, `/admin/couriers` (+ `/status`), `/admin/couriers/{id}/documents`, `/admin/courier-documents/{id}/review`, `/admin/audit-logs` |
| Contenu | `/admin/categories`, `/admin/banners`, `/admin/info-pages`, `/admin/message-templates` |
| Configuration | `/admin/zones`, `/admin/tariffs`, `/admin/relay-points`, `/admin/subscription-plans`, `/admin/blacklist`, `/admin/app-versions`, `/admin/feature-flags` |
| Modération | `/admin/disputes`, `/admin/reviews`, `/admin/reports` (+ `/resolve`) |
| Support | `/admin/support/tickets` (+ `assign`/`reply`/`close`/`reopen`) |
| Rapports | `/admin/reports/overview?from=&to=` |
| Paiements | `/admin/payments/{payment}/refund` |

## Webhooks & temps réel

| Usage | Détail |
|---|---|
| Webhook paiements | `POST /webhooks/payments/{provider}` — public, idempotent par `(provider, event_id)` ; signature à vérifier côté provider |
| Suivi livraison | Channel broadcasting `delivery.{tracking_number}` (ou channel privé client) — événements `DeliveryStatusChanged`, `DeliveryOfferCreated`, `OfferExpiring` ; config Reverb côté backend |

## Correspondance entités

| Frontend (prévu) | Backend |
|---|---|
| `AppUser` (`packages/domain`) | `User` + `roles[]` — `GET /me` |
| Produit / Boutique / Panier | `Product`, `Shop`, `Cart`/`CartItem` |
| Commande | `Order` + `OrderItem` + `Delivery` |
| Paiement | `Payment` (+ `Escrow` côté serveur) |
| Avis / Litige | `Review`, `Dispute` + `DisputeEvidence` |
| Notification | `AppNotification` (`notifications` table) |
| Ticket support | `SupportTicket` + `TicketMessage` |
| Abonnement | `Subscription` + `SubscriptionPlan` |
