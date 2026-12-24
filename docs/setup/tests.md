# Tests

## Backend (PHPUnit 12)

```bash
cd backend
php artisan test          # ou ./vendor/bin/phpunit
```

- `phpunit.xml` configure `sqlite :memory:` : aucune base externe requise.
  PHP doit avoir `pdo_sqlite` (activé par défaut ; sinon
  `php -d extension=pdo_sqlite artisan test`).
- Tests Feature dans `tests/Feature/`, Unit dans `tests/Unit/`.
- En CI, la matrice PHP 8.3/8.4 + Laravel test suite tourne sur GitHub Actions.

## Frontend (Flutter test)

```bash
cd frontend
melos run test
# ou par app :
cd apps/plechap_app && flutter test
```

- Tests unitaires Dart dans `test/` de chaque package.
- Tests widget pour les écrans ; tests d'intégration via `integration_test/`
  quand les parcours existeront.
- `melos run analyze` (dart analyze) et `melos run format` font partie des
  contrôles CI.

## Qualité

- Backend : Laravel Pint (`vendor/bin/pint`) — PSR-12.
- Frontend : `flutter_lints` (`analysis_options.yaml` par package).
- CI : `.github/workflows/` — lint, tests, builds de vérification.
