# Docker

## Fichiers

- `docker-compose.yml` (racine) — orchestration complète.
- `infrastructure/docker/php/Dockerfile` — image PHP 8.3-FPM (extensions
  pgsql, redis, gd, intl, zip…).
- `infrastructure/docker/nginx/default.conf` — reverse proxy vers PHP-FPM.
- `infrastructure/docker/postgres/init/01-extensions.sql` — active PostGIS.
- `infrastructure/.env.example` — variables du compose.

## Services

| Service | Rôle | Port |
|---|---|---|
| `nginx` | Reverse proxy HTTP → API | 80 |
| `app` | PHP-FPM (Laravel) | interne |
| `postgres` | PostgreSQL 16 + PostGIS | 5432 |
| `redis` | Cache, sessions, queues | 6379 |
| `reverb` | WebSockets temps réel | 8080 |
| `queue` | Worker Laravel Queue | — |
| `minio` | Stockage S3 compatible | 9000 (API), 9001 (console) |
| `minio-init` | Crée le bucket au démarrage | — |

## Utilisation

```bash
cp infrastructure/.env.example infrastructure/.env   # optionnel
docker compose up -d --build

# Premier démarrage : migrations
docker compose exec app php artisan migrate --seed

# Shell dans le conteneur
docker compose exec app php artisan tinker

# Logs
docker compose logs -f app nginx

# Arrêt
docker compose down          # conserve les volumes
docker compose down -v       # supprime aussi les données
```

L'API est alors accessible sur `http://localhost/api/v1`.
Reverb écoute sur `ws://localhost:8080` (adapter `REVERB_HOST` côté frontend).
MinIO console : `http://localhost:9001`.
