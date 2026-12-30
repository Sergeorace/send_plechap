# Communication Flutter ↔ Laravel

## Configuration centralisée

- `packages/data/lib/src/api/api_config.dart` : `ApiConfig.baseUrl`, injectable
  via `--dart-define=API_BASE_URL=...`. Défaut local :
  `http://localhost:8000/api/v1` (ou `http://10.0.2.2:8000/api/v1` depuis un
  émulateur Android).
- `dioProvider` (`packages/data/lib/src/api/api_client.dart`) : instance Dio
  unique, timeouts centralisés, en-tête `Accept: application/json`.

## Requêtes HTTP

- **Retrofit** pour déclarer les endpoints typés dans chaque datasource de
  feature (`data/datasources/`).
- **Intercepteur d'authentification** à brancher sur `dioProvider` lors de
  l'implémentation du module Authentication : injection du Bearer token lu
  depuis `SecureTokenStorage` + refresh automatique sur 401.

## Erreurs

- Le backend renvoie `{ error: { code, message, details } }`.
- `plechap_core` fournit `Result<T>` / `Failure` : les repositories convertissent
  les `DioException` en `Failure` typées (`NetworkFailure`, `ServerFailure`,
  `ValidationFailure`, `UnauthorizedFailure`).

## Authentification

- Tokens via **Laravel Sanctum** (Bearer token dans `Authorization`).
- Les tokens sont stockés dans `flutter_secure_storage`
  (`SecureTokenStorage` dans `packages/data`).
- Web : même mécanisme Bearer (pas de cookie de session pour l'API mobile) ;
  le frontend web utilise les mêmes packages.

## Temps réel

- **Laravel Reverb** expose des canaux privés (`routes/channels.php`).
- Côté Flutter, souscription WebSocket (package `laravel_echo`/`pusher_channels`
  ou client Reverb dédié) depuis les providers de la feature Tracking.
- Événements métier typés (ex. `delivery.location.updated`) broadcastés par
  les modules `Deliveries`/`Tracking`.

## Notifications push

- **Firebase Cloud Messaging** (`firebase_messaging`) pour les apps mobiles.
- `flutter_local_notifications` pour l'affichage local.
- Le backend envoie via le provider FCM (module `Notifications`).

## Offline-first

- **Drift** (SQLite) comme cache local par feature (catalogue, commandes en
  cours, positions).
- Repositories : remote d'abord, fallback local ; file de synchronisation pour
  les écritures hors-ligne (commandes, statuts coursier).
- `SecureTokenStorage` pour les secrets ; Drift pour les données non sensibles.

## SEO & partage de liens (plechap_web)

- URLs stables et partageables via GoRouter (`/shop/:slug`, `/order/:trackingCode}`).
- Pages publiques indexables : évaluer le rendu côté serveur ou le pré-rendu
  pour les routes publiques critiques.
