# Copilot guidance for CarRentalApp

Purpose: help AI coding agents make small, safe, and idiomatic changes in this Symfony 7 app.

- **Quick Start:** Clone, install deps, create DB, run migrations, start server.
  - `git clone <repo>`
  - `composer install`
  - Create `.env.local` with `DATABASE_URL` and `APP_SECRET`.
  - `symfony console doctrine:database:create`
  - `symfony console doctrine:migrations:migrate`
  - `symfony server:start`

- **Runtime / Tools:** PHP 8.3+; Symfony 7; MySQL/MariaDB. Tests: run `.\bin\phpunit` (PowerShell) or `./bin/phpunit` on Linux.

- **Project Overview:**
  - MVC Symfony app. Key folders: `src/Controller`, `src/Service`, `src/Entity`, `src/Repository`, `templates/`, `migrations/`, `assets/`.
  - Controllers are grouped by responsibility (`Admin/`, `Client/`) and use PHP attribute routes (`#[Route]`). See `src/Controller/AuthController.php`.
  - Business logic lives in services under `src/Service` (e.g. `VehicleService.php`, `ReservationService.php`). Prefer updating services for cross-cutting logic.

- **Conventions & Patterns (do not invent):**
  - Services are `autowire`/`autoconfigure` via `config/services.yaml` — register new classes under `src/` and rely on autowiring.
  - Use Doctrine entities in `src/Entity` and repositories in `src/Repository` for DB access. Prefer repositories for queries used by multiple consumers.
  - Forms are in `src/Form` (e.g. `VehicleType.php`, `RegistrationFormType.php`). Use form types for request validation and mapping.
  - Templates mirror controller structure in `templates/` (e.g. `templates/admin/`, `templates/client/`). Use Twig and extend `templates/base.html.twig`.
  - Security: roles `ROLE_USER` and `ROLE_ADMIN` (see `config/packages/security.yaml`). Access control rules for `/admin` and `/profile` enforced in config.

- **Common Workflows to Automate or Edit:**
  - Database changes: `symfony console make:migration` then `symfony console doctrine:migrations:migrate`.
  - Fixtures: `symfony console doctrine:fixtures:load` (optional test data).
  - Clear cache after environment changes: `symfony console cache:clear`.

- **Tests & Debugging:**
  - Unit / integration tests live in `tests/`. Use `.\bin\phpunit` on Windows PowerShell or `./bin/phpunit` elsewhere. `phpunit.dist.xml` is present.
  - Use Symfony web profiler in `dev` to debug templates, queries, and logs. Logs and cache under `var/log` and `var/cache`.

- **Integration Points & Cautions:**
  - Payment is represented by `src/Entity/Payment.php` but no external payment wiring was found; do not add third-party payment integrations without confirmation.
  - Vehicle images are represented by `VehicleImage` entity — if adding uploads, follow existing `VehicleImageRepository` usage and store paths consistently.

- **Editing Guidelines:**
  - Prefer small, testable changes in `src/Service` and add/update unit tests in `tests/`.
  - Keep controller method signatures stable; add routes using attribute syntax consistent with other controllers.
  - Avoid schema migrations in isolation — coordinate schema changes with migrations and update fixtures when needed.

- **Key references to inspect when changing behavior:**
  - `README.md` (setup & workflows)
  - `src/Controller/AuthController.php`, `src/Service/VehicleService.php`, `src/Entity`, `config/services.yaml`, `config/packages/security.yaml`, `templates/base.html.twig`.

If you want stricter rules (for example: require tests for all changes, or disallow DB schema changes without approval), add a short directive and I will merge it.
