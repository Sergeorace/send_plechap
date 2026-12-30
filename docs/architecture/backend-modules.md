# Modules Laravel

Les modules sont dans `backend/app/Modules/`. Chaque module est autonome et
peut contenir, selon ses besoins :

```
app/Modules/<Module>/
├── Http/
│   ├── Controllers/   # Contrôleurs API
│   ├── Requests/      # Form Requests (validation)
│   └── Resources/     # API Resources (formatage JSON)
├── Services/          # Services applicatifs / règles métier
├── Actions/           # Actions unitaires (responsabilité unique)
├── Domain/            # Entités, value objects, événements domaine
├── Repositories/      # Contrats d'accès aux données + implémentations
└── README.md          # Responsabilité du module
```

## Modules prévus

`Authentication`, `Users`, `Shops`, `Products`, `Categories`, `Orders`,
`Payments`, `Deliveries`, `Tracking`, `Couriers`, `Wallet`, `Subscriptions`,
`Notifications`, `Reviews`, `Support`, `Administration`.

## Règles d'interdépendance

- Un module ne dépend d'un autre module que via une **interface/contrat**
  (typiquement dans `Domain/` ou un `Contracts/` dédié).
- Pas d'import direct des classes concrètes d'un autre module.
- Les événements domaine (`Domain/Events`) sont le mécanisme privilégié pour
  les réactions inter-modules découplées.
- Les migrations restent centralisées dans `database/migrations/` (convention
  Laravel), nommées par table.

## Ajout d'un endpoint

1. Créer/compléter le contrôleur dans `Modules/<Module>/Http/Controllers`.
2. Ajouter une Form Request dans `Http/Requests` pour la validation.
3. Retourner une API Resource depuis `Http/Resources`.
4. Monter la route dans `routes/api.php` sous le préfixe `v1`, avec le
   middleware d'authentification approprié (`auth:sanctum`, policies, etc.).
5. Écrire un test Feature dans `tests/Feature/`.
