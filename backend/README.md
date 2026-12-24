# Pléchap — Backend (API REST Laravel)

API REST JSON versionnée (`/api/v1`) pour la plateforme Pléchap.
Architecture modulaire dans `app/Modules/` — voir `docs/` à la racine du dépôt.

## Stack

Laravel 13 · PHP 8.3 · PostgreSQL + PostGIS · Redis · Laravel Reverb ·
Stockage S3 · Sanctum · Queue (Redis)

## Installation

```bash
composer install
cp .env.example .env
php artisan key:generate
php artisan migrate
php artisan serve
```

Avec Docker (recommandé, depuis la racine du dépôt) :

```bash
docker compose up -d --build
docker compose exec app php artisan migrate
```

## Commandes utiles

```bash
php artisan serve            # API sur :8000 (/api/v1)
php artisan reverb:start     # WebSockets temps réel
php artisan queue:work       # Traitements asynchrones
php artisan test             # Tests (sqlite :memory:)
./vendor/bin/pint            # Formatage du code
php artisan route:list       # Routes enregistrées
```

## Documentation

Voir [`../docs/`](../docs/README.md) — architecture des modules, conventions
API, communication avec le frontend Flutter.
