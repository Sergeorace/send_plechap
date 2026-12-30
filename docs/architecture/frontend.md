# Frontend — monorepo Flutter

## Organisation

```
frontend/
├── apps/
│   ├── plechap_app/        # Application principale (clients) — Android/iOS
│   ├── plechap_courier/    # Application livreurs — Android/iOS
│   └── plechap_web/        # Expérience Web riche — Web
├── packages/
│   ├── core/               # Result/Failure, utilitaires partagés
│   ├── design_system/      # Thème Material 3, tokens, widgets
│   ├── domain/             # Entités et contrats du domaine
│   ├── data/               # Dio/Retrofit, stockage sécurisé, Drift
│   ├── features/           # Modules métier feature-first
│   └── l10n/               # Internationalisation (ARB fr/en)
├── melos.yaml              # Configuration Melos
├── pubspec.yaml            # Workspace racine
└── .fvmrc                  # Version Flutter figée (FVM)
```

## Applications

- **plechap_app** : parcours client (recherche, commande, suivi, paiement).
- **plechap_courier** : parcours livreur (missions, navigation, gains).
- **plechap_web** : vitrine et pages publiques. Les pages publiques critiques
  pour le SEO (accueil, boutiques, suivi de commande) doivent être servies de
  manière indexable : privilégier des routes stables et pré-rendues côté web
  (SSR/SEO Flutter Web ou pages statiques dédiées), avec des URLs partageables
  (`/order/:id`, `/shop/:slug`) gérées par GoRouter.

Les applications ne doivent pas dépendre les unes des autres ; tout partage se
fait via `packages/`.

## Architecture interne — Clean Architecture feature-first

Chaque fonctionnalité vit dans `packages/features/lib/src/<feature>/` :

```
<feature>/
├── data/
│   ├── datasources/   # API (Retrofit/Dio) + local (Drift)
│   ├── models/        # DTOs (Freezed + json_serializable)
│   └── repositories/  # Implémentations des contrats domain
├── domain/
│   ├── entities/
│   ├── repositories/  # Contrats abstraits
│   └── usecases/
└── presentation/
    ├── controllers/   # Notifiers Riverpod
    ├── providers/
    ├── pages/
    └── widgets/
```

Règles :

- `domain/` est du Dart pur (pas d'imports Flutter/Dio/Drift).
- Les couches sont proportionnées à la complexité réelle de la feature.
- La navigation est centralisée par application via **GoRouter**.
- L'état est géré par **Riverpod** (`flutter_riverpod`).

## Stack frontend

| Besoin | Package |
|---|---|
| État | `flutter_riverpod` |
| Navigation | `go_router` |
| HTTP | `dio` + `retrofit` |
| Modèles | `freezed` + `json_serializable` |
| Stockage local | `drift` (+ `drift_flutter`) |
| Secrets | `flutter_secure_storage` |
| Cartes | `flutter_map` (OpenStreetMap) |
| Géolocalisation | `geolocator` |
| Push | `firebase_messaging` + `firebase_core` |
| Notifications locales | `flutter_local_notifications` |
| i18n | `flutter_localizations` + `intl` (ARB) |
| Monorepo | `melos` |
| Version Flutter | `fvm` |

## Commandes

```bash
cd frontend
melos bootstrap        # installe toutes les dépendances
melos run analyze      # analyse statique
melos run test         # tests
melos run format       # formatage
cd apps/plechap_app && flutter run
```
