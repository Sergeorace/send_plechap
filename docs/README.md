# Documentation Pléchap

## Architecture

- [Vue d'ensemble](architecture/overview.md) — architecture globale du système
- [Frontend Flutter](architecture/frontend.md) — monorepo, applications, packages, Clean Architecture
- [Backend Laravel](architecture/backend.md) — API REST, modules, conventions
- [Modules Laravel](architecture/backend-modules.md) — organisation des modules métier
- [Communication Flutter ↔ Laravel](architecture/communication.md) — API, auth, temps réel, offline-first

## Exploitation

- [Environnement local](setup/local-environment.md) — prérequis et installation
- [Docker](setup/docker.md) — lancer l'environnement complet
- [Tests](setup/tests.md) — tests frontend et backend
- [Variables d'environnement](setup/environment-variables.md) — configuration par environnement

## Référence

- [Conventions de développement](conventions.md) — nommage, Git, workflow
- [API](api/openapi.yaml) — spécification OpenAPI de l'API `/api/v1`
- [Mapping frontend ↔ backend](frontend-backend-mapping.md) — correspondance écrans ↔ endpoints
- [Suivi des exigences](requirements-tracking.md) — traçabilité du cahier des charges

## Règles métier fondamentales

- [Règles et garanties](business-rules.md) — les quatre règles obligatoires (rôle unique, boutique unique, aucun employé, livraison liée à une commande) avec leurs contraintes de schéma, contrôles et tests.
