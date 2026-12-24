# Architecture générale — Pléchap

## Vue d'ensemble

Pléchap est une plateforme de livraison et de commerce de proximité composée de :

- **Clients** : application mobile `plechap_app` et expérience Web `plechap_web`.
- **Livreurs** : application mobile dédiée `plechap_courier`.
- **Back-office** : back-office d'administration (module `Administration` côté API,
  interface à définir — l'admin Flutter pourra réutiliser les packages partagés).

Le frontend est un **monorepo Flutter** (Melos) et le backend une **API REST
JSON versionnée** en Laravel, exposée sous `/api/v1`.

## Schéma logique

```
┌──────────────┐  ┌───────────────┐  ┌───────────────┐
│ plechap_app  │  │ plechap_web   │  │ plechap_      │
│ (mobile)     │  │ (web)         │  │ courier       │
└──────┬───────┘  └──────┬────────┘  └──────┬────────┘
       │  HTTPS/JSON     │                   │
       └─────────────────┼───────────────────┘
                         ▼
              ┌────────────────────┐      ┌─────────────┐
              │  Nginx (reverse    │      │  Reverb     │
              │  proxy)            │      │  (WebSocket)│
              └─────────┬──────────┘      └──────┬──────┘
                        ▼                        │
              ┌────────────────────┐             │
              │  Laravel API       │◄────────────┘
              │  /api/v1           │
              └───┬──────┬─────┬───┘
                  │      │     │
        ┌─────────▼┐ ┌───▼──┐ ┌▼───────┐
        │PostgreSQL│ │Redis │ │  S3    │
        │+PostGIS  │ │cache │ │(MinIO) │
        └──────────┘ └──────┘ └────────┘
```

## Principes structurants

1. **Séparation stricte frontend/backend** : aucun code métier Flutter dans
   `backend/`, aucun code PHP dans `frontend/`.
2. **API versionnée** : tout endpoint métier est sous `/api/v1` ; les ruptures
   de compatibilité passent par une nouvelle version.
3. **Feature-first côté Flutter** : chaque fonctionnalité est autonome dans
   `packages/features` (data/domain/presentation).
4. **Modules métier côté Laravel** : chaque domaine (`Orders`, `Deliveries`, …)
   est un module indépendant communiquant via des contrats.
5. **Temps réel** : Laravel Reverb (WebSockets) pour le suivi de livraison et
   les notifications instantanées ; notifications push via FCM.
6. **Offline-first** : le frontend prévoit un cache local (Drift) et une file de
   synchronisation pour les actions critiques (commandes, positions coursier).
7. **Aucun secret versionné** : configuration par variables d'environnement.

## Environnements

| Environnement | Usage |
|---|---|
| `local` | Développement (Docker Compose) |
| `staging` | Pré-production, données de test |
| `production` | Production |

La configuration est portée par les variables d'environnement ; voir
[variables d'environnement](../setup/environment-variables.md).
