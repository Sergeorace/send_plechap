# Environnement local

## Prérequis

| Outil | Version | Installation |
|---|---|---|
| Flutter | 3.50.x (FVM) | `fvm install` / https://docs.flutter.dev/get-started/install |
| Dart | livré avec Flutter | — |
| PHP | 8.3+ | https://www.php.net |
| Composer | 2.x | https://getcomposer.org |
| Docker + Compose | récent | https://docs.docker.com |
| Melos | dernière | `dart pub global activate melos` |

## Option A — Docker (recommandé)

Voir [Docker](docker.md). `docker compose up -d` démarre API, PostgreSQL/PostGIS,
Redis, Nginx, Reverb, workers et MinIO.

## Option B — Services locaux

1. **Base de données** : PostgreSQL 16 avec PostGIS (`CREATE EXTENSION postgis;`).
2. **Redis** : `redis-server` local.
3. **Backend** :

```bash
cd backend
composer install
cp .env.example .env
php artisan key:generate
php artisan migrate
php artisan serve
```

4. **Frontend** :

```bash
cd frontend
melos bootstrap
cd apps/plechap_app && flutter run
```

## Points d'attention

- Depuis un émulateur Android, `localhost` désigne l'émulateur : utiliser
  `10.0.2.2` ou l'IP LAN via `--dart-define=API_BASE_URL=...`.
- Sur mobile physique, utiliser l'IP locale de la machine hôte.
