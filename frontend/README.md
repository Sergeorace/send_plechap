# Pléchap — Frontend (Flutter monorepo)

Monorepo Flutter géré avec [Melos](https://melos.invertase.dev/).

## Applications

| Application | Cible | Description |
|---|---|---|
| `apps/plechap_app` | Android, iOS | Application principale (clients) |
| `apps/plechap_courier` | Android, iOS | Application livreurs (coursiers) |
| `apps/plechap_web` | Web | Expérience Web riche de Pléchap |

## Packages

| Package | Rôle |
|---|---|
| `packages/core` | Primitives partagées (Result, Failures, utilitaires) |
| `packages/design_system` | Thème Material 3, tokens, widgets partagés |
| `packages/domain` | Entités et contrats du domaine (pur Dart) |
| `packages/data` | Client API (Dio/Retrofit), stockage sécurisé, Drift |
| `packages/features` | Modules métier en feature-first Clean Architecture |
| `packages/l10n` | Internationalisation (ARB, fr/en) |

## Installation

```bash
# Une seule fois
dart pub global activate melos

# Installer les dépendances de tout le workspace
melos bootstrap
```

## Commandes utiles

```bash
melos run analyze   # dart analyze sur tous les packages
melos run format    # dart format
melos run test      # flutter test
```

## Lancer une application

```bash
cd apps/plechap_app
flutter run                     # mobile
flutter run -d chrome           # web (depuis plechap_web)

# Avec une URL d'API personnalisée :
flutter run --dart-define=API_BASE_URL=https://api.plechap.example.com/api/v1
```

## Versions Flutter

Le projet utilise FVM pour figer la version de Flutter. Voir `frontend/.fvmrc`.
