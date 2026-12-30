# Module Administration

Module métier Pléchap — Administration.

## Structure

- `Http/Controllers` — Contrôleurs API REST (versionnés sous `/api/v1`)
- `Http/Requests` — Form Requests (validation des entrées)
- `Http/Resources` — API Resources (formatage des réponses JSON)
- `Services` — Services applicatifs et règles métier
- `Actions` — Actions unitaires à responsabilité unique
- `Domain` — Entités et objets de valeur du domaine
- `Repositories` — Accès aux données (contrats et implémentations)

## Règles

- Les modules communiquent via des contrats/interfaces, jamais par imports
  directs des implémentations internes d'un autre module.
- Les migrations restent dans `backend/database/migrations`.
- Toute nouvelle route doit être préfixée par le groupe `api/v1`.
