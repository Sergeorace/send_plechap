# Pléchap Features

Feature-first Clean Architecture modules shared by the Pléchap applications.

## Conventions

Each feature is self-contained under `lib/src/<feature_name>/`:

```
lib/src/<feature_name>/
├── data/
│   ├── datasources/     # Remote (Retrofit/Dio) and local (Drift) sources
│   ├── models/          # DTOs / JSON models (Freezed + json_serializable)
│   └── repositories/    # Repository implementations
├── domain/
│   ├── entities/        # Pure business objects
│   ├── repositories/    # Repository contracts (abstract classes)
│   └── usecases/        # Single-responsibility use cases
└── presentation/
    ├── controllers/     # Riverpod providers / notifiers
    ├── providers/       # Additional providers
    ├── pages/           # Screens
    └── widgets/         # Feature-specific widgets
```

## Rules

- A feature must not import another feature's internals; share code through
  `plechap_core`, `plechap_domain`, `plechap_data` or `plechap_design_system`.
- `domain/` must stay pure Dart — no Flutter, Dio or Drift imports.
- Keep layers proportional to the feature's real complexity; do not add
  empty abstractions.
