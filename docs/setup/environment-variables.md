# Variables d'environnement

Aucun secret n'est versionné. Chaque environnement fournit ses propres valeurs.

## Backend (`backend/.env`, depuis `.env.example`)

| Variable | Rôle |
|---|---|
| `APP_ENV` | `local` / `staging` / `production` |
| `APP_KEY` | `php artisan key:generate` |
| `DB_*` | PostgreSQL (+ PostGIS) |
| `REDIS_*` | Redis (cache, queue, session) |
| `BROADCAST_CONNECTION` | `reverb` |
| `REVERB_*` | App id/key/secret, host, port |
| `QUEUE_CONNECTION` | `redis` |
| `FILESYSTEM_DISK` | `s3` |
| `AWS_*` | Bucket S3 + endpoint (MinIO en local) |
| `MAIL_*` | Transport mail |

## Docker (`infrastructure/.env`, depuis `.env.example`)

Ports exposés (`NGINX_PORT`, `POSTGRES_PORT`, `REDIS_PORT`, `MINIO_*_PORT`),
identifiants DB et MinIO.

## Frontend (dart-define, pas de fichier .env)

| Clé | Défaut | Rôle |
|---|---|---|
| `API_BASE_URL` | `http://localhost:8000/api/v1` | Base URL de l'API |

Exemple :

```bash
flutter run --dart-define=API_BASE_URL=https://api-staging.plechap.example.com/api/v1
```

Pour les builds de production, préférer une configuration par `--dart-define`
ou un fichier de config injecté au build (jamais commité avec des secrets).

## Règles

- Jamais de secret dans Git (vérifié par revue et `.gitignore`).
- `.env.example` documente les clés sans valeurs sensibles.
- Les environnements `staging`/`production` utilisent leurs propres secrets
  (gestionnaire de secrets ou variables d'hébergement).
