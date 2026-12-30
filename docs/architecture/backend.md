# Backend — API REST Laravel

## Principes

- API **REST JSON** versionnée : toutes les routes métier sous `/api/v1`
  (`backend/routes/api.php`).
- Architecture **modulaire** inspirée de la Clean Architecture / DDD, sans
  complexité artificielle : chaque module expose contrôleurs, services, actions,
  domaine et repositories selon ses besoins réels.
- Réponses JSON homogènes via `App\Shared\Support\ApiResponse`
  (`{ data, meta? }` / `{ error: { code, message, details? } }`).
- Erreurs métier via `App\Shared\Exceptions\ApiException`.
- Contrôleurs API héritent de `App\Shared\Http\Controllers\ApiController`.

## Arborescence

```
backend/
├── app/
│   ├── Modules/           # Modules métier (voir backend-modules.md)
│   └── Shared/            # Code transverse (API, exceptions, DTO)
├── bootstrap/
├── config/
├── database/
│   ├── migrations/        # Migrations centralisées (convention Laravel)
│   ├── factories/
│   └── seeders/
├── routes/
│   ├── api.php            # Point d'entrée /api/v1
│   ├── channels.php       # Canaux Reverb
│   └── web.php
├── tests/
├── storage/
├── composer.json
└── artisan
```

## Stack backend

| Besoin | Technologie |
|---|---|
| Framework | Laravel 13 (PHP 8.3+) |
| Base de données | PostgreSQL + PostGIS |
| Cache / queues | Redis |
| Temps réel | Laravel Reverb (WebSockets) |
| Files/médias | Stockage S3 compatible (MinIO en local) |
| Auth API | Laravel Sanctum (tokens) |
| File d'attente | Laravel Queue (driver Redis) |
| Qualité | Laravel Pint, PHPUnit 12 |
| Doc API | OpenAPI (`docs/api/openapi.yaml`) |

## Commandes

```bash
cd backend
composer install
cp .env.example .env
php artisan key:generate
php artisan migrate
php artisan serve          # http://localhost:8000
php artisan reverb:start   # WebSockets (si hors Docker)
php artisan queue:work     # Workers asynchrones
php artisan test           # Tests (sqlite :memory: en CI/local)
./vendor/bin/pint          # Formatage PSR-12
```
