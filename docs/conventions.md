# Conventions de développement

## Nommage

- **Dart** : `lowerCamelCase` pour variables/fonctions, `PascalCase` pour
  classes, `snake_case` pour fichiers.
- **PHP** : PSR-12 (Laravel Pint), namespaces `App\Modules\<Module>\...`.
- **Branches** : `feat/`, `fix/`, `chore/`, `docs/` + description courte.

## Git & branches

Stratégie : **trunk-based légère**.

- `main` : branche principale, toujours déployable.
- Branches de travail : une fonctionnalité = une branche
  (`feat/orders-api`, `feat/tracking-map`…), jamais de mélange.
- Commits : Conventional Commits (`feat:`, `fix:`, `chore:`, `docs:`, `ci:`).
- Pull Requests obligatoires vers `main`, revues avant fusion.
- Pas de push direct sur `main`.

## API

- Préfixe `/api/v1` obligatoire pour les routes métier.
- Réponses via `ApiResponse` : `{ data, meta? }` ou `{ error: {...} }`.
- Validation via Form Requests ; formatage via API Resources.
- Toute route protégée utilise `auth:sanctum` (ou policy dédiée).

## Frontend

- Feature-first dans `packages/features` ; pas d'import croisé entre features.
- `domain/` pur Dart ; `data/` dépend de l'infrastructure ; `presentation/`
  ne connaît que domain + providers.
- État via Riverpod ; navigation via GoRouter ; HTTP via datasources Retrofit.

## Qualité

- Tests attendus pour toute logique métier (unitaire) et tout endpoint
  (Feature).
- `melos run analyze` et `vendor/bin/pint` doivent passer avant merge.
- Pas d'abstraction prématurée : créer les couches au fur et à mesure du
  besoin réel.

## Sécurité

- Secrets uniquement via variables d'environnement.
- Validation systématique des entries API (Form Requests côté backend,
  schémas côté frontend).
- Autorisation via Policies Laravel par ressource.
