# Pléchap

Plateforme de livraison et de commerce de proximité : application mobile pour les clients, application dédiée aux livreurs (coursiers) et expérience Web riche, adossée à une API REST Laravel.

## Structure du dépôt

```
send_plechap/
├── frontend/          # Monorepo Flutter (Melos) : apps + packages
├── backend/           # API REST Laravel (architecture modulaire)
├── infrastructure/    # Docker, Nginx, variables d'environnement
├── docs/              # Documentation technique et décisions d'architecture
└── .github/           # Workflows CI/CD
```

## Prérequis

- Flutter 3.x (recommandé : via FVM, voir `frontend/.fvmrc`)
- Dart 3.x
- PHP 8.3+ et Composer
- Docker & Docker Compose (pour l'environnement complet)
- Melos (`dart pub global activate melos`)

## Démarrage rapide

### Backend (API Laravel)

```bash
cd backend
composer install
cp .env.example .env
php artisan key:generate
php artisan migrate
php artisan serve
```

L'API est alors disponible sur `http://localhost:8000/api/v1`.

### Frontend (Flutter)

```bash
cd frontend
dart pub global activate melos   # une seule fois
melos bootstrap                   # installe les dépendances de tout le monorepo
cd apps/plechap_app
flutter run
```

## Documentation

Toute la documentation se trouve dans [`docs/`](docs/README.md).

## Sécurité

Aucun secret (clés, mots de passe, tokens) n'est versionné. Copiez les fichiers `.env.example` fournis et renseignez vos propres valeurs.
