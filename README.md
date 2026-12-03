<div align="center">

# Massah · مساحة

**An Arabic-first marketplace for surveying equipment in Egypt.**

Engineers, contractors, engineering offices and traders can buy, sell and rent total stations,
GNSS/GPS receivers, levels and drones, and contact each other directly on WhatsApp.

![PHP](https://img.shields.io/badge/PHP-8.4-777BB4?logo=php&logoColor=white)
![Laravel](https://img.shields.io/badge/Laravel-13-FF2D20?logo=laravel&logoColor=white)
![Vue](https://img.shields.io/badge/Vue-3-4FC08D?logo=vuedotjs&logoColor=white)
![Inertia](https://img.shields.io/badge/Inertia.js-3-9553E9)
![TypeScript](https://img.shields.io/badge/TypeScript-5-3178C6?logo=typescript&logoColor=white)
![Tailwind CSS](https://img.shields.io/badge/Tailwind_CSS-4-06B6D4?logo=tailwindcss&logoColor=white)
![MySQL](https://img.shields.io/badge/MySQL-8-4479A1?logo=mysql&logoColor=white)
[![CI](https://github.com/ahmedsanad666/massah/actions/workflows/tests.yml/badge.svg)](https://github.com/ahmedsanad666/massah/actions/workflows/tests.yml)
![Tests](https://img.shields.io/badge/tests-Pest-F28D1A)

</div>

---

## Table of contents

- [About](#about)
- [Features](#features)
- [Tech stack](#tech-stack)
- [Architecture](#architecture)
- [Getting started](#getting-started)
- [Development workflow](#development-workflow)
- [Testing and code quality](#testing-and-code-quality)
- [Project structure](#project-structure)
- [Roadmap](#roadmap)
- [License](#license)

## About

In Egypt, surveying equipment is mostly traded through scattered Facebook groups and word of mouth.
Massah gives that community one dedicated place to do it, with:

- **Structured listings**: category, brand, model, condition, governorate, and sale or rent.
- **Both directions**: post what you _offer_ or what you _need_.
- **Trust signals**: admin-verified accounts and moderated listings.
- **No middleman**: buyers and sellers contact each other directly on WhatsApp.

The interface is **Arabic-first and right-to-left (RTL)**. Reference data such as categories and
governorates is stored in both Arabic and English.

## Features

| Area            | Capabilities                                                                                                                                                            |
| --------------- | ----------------------------------------------------------------------------------------------------------------------------------------------------------------------- |
| **Public site** | Browse and search equipment with filters (category, brand, governorate, deal type, condition); listing pages with photo galleries; individual and organization profiles |
| **Accounts**    | Two account types (individual or organization), email verification, verified badge                                                                                      |
| **Listings**    | Offer or request, sale or rent, up to 10 photos with automatic thumbnails, moderation (active / closed / hidden)                                                        |
| **Admin panel** | Separate login, roles and permissions (RBAC), catalog management, listing moderation, account verification, audit log of admin actions                                  |
| **SEO**         | Clean URLs (`/equipment/{slug}-{ulid}`), server-rendered meta and Open Graph tags, structured data (JSON-LD)                                                            |

> **Status:** in active development. See the [Roadmap](#roadmap) for what is already built.

## Tech stack

| Layer         | Technology                                                                                                             |
| ------------- | ---------------------------------------------------------------------------------------------------------------------- |
| Backend       | **Laravel 13**, PHP 8.4 (`declare(strict_types=1)` in every file)                                                      |
| Frontend      | **Vue 3** (Composition API, `<script setup lang="ts">`) through **Inertia.js 3**                                       |
| Styling       | **Tailwind CSS 4**, with design tokens and RTL-safe logical properties                                                 |
| Routing to JS | **Laravel Wayfinder**: typed route and action helpers generated for TypeScript                                         |
| Database      | **MySQL 8** in production; SQLite for local development and tests                                                      |
| Packages      | `spatie/laravel-permission` (RBAC), `spatie/laravel-medialibrary` (images), `spatie/laravel-activitylog` (audit trail) |
| Quality       | **Pest** (tests), **Larastan / PHPStan** (static analysis), **Pint** (code style), `vue-tsc` (type checking)           |
| CI            | **GitHub Actions**: lint, type checks and tests on every push and pull request                                         |

## Architecture

Massah is a **modular monolith**: one deployable app, split into business modules with clear boundaries.
Each module lives in `Modules/{Name}/`, has its own namespace and service provider, and is divided into **four layers**:

```mermaid
flowchart LR
    R[Route] --> C["Controller<br/>(Presentation)"]
    C --> FR[FormRequest<br/>validate + authorize]
    FR --> D[DTO]
    D --> A["Action / Service<br/>(Business logic)"]
    A --> I["RepositoryInterface<br/>(Data access)"]
    I --> E[Eloquent repository]
    E --> M["Model<br/>(Data)"]
```

| Layer              | Contains                                                   | Rule                                                             |
| ------------------ | ---------------------------------------------------------- | ---------------------------------------------------------------- |
| **Presentation**   | Web/API controllers, FormRequests, API Resources, routes   | Thin: build a DTO, call one Action, return a response            |
| **Business logic** | Actions (writes), Services (reads), DTOs, Policies, Events | Depends on repository **interfaces**, never on Eloquent directly |
| **Data access**    | `{Noun}RepositoryInterface` + `Eloquent{Noun}Repository`   | Reads and writes data only; no side effects or events            |
| **Data**           | Models, backed enums, migrations, seeders, factories       | No business logic in models                                      |

**Modules:** `Core` (shared contracts, used by all) · `Auth` · `Accounts` · `Catalog` · `Listings` · `Calibration` · `Admins` · `Settings` · `Dashboard`

**Key design decisions**

- **Module boundaries:** a module never writes to another module's tables. Changes across modules go through that module's Actions or through domain events. Reading across modules (Eloquent relationships) is allowed.
- **Public IDs:** internal auto-increment IDs are never exposed. Every URL and API response uses a ULID `public_id`.
- **Two auth guards:** `web` for marketplace accounts, `admin` for staff. Admin access uses Spatie roles with `resource.action` permissions, and Super Admin is granted through `Gate::before`.
- **Same logic for web and API:** the Inertia controllers and the future mobile API controllers call the same Actions.

## Getting started

### Requirements

| Tool     | Version                                                                                       |
| -------- | --------------------------------------------------------------------------------------------- |
| PHP      | **8.4+** with `pdo_mysql` / `pdo_sqlite`, `mbstring`, `intl`, `gd` (or `imagick`), `fileinfo` |
| Composer | 2.x                                                                                           |
| Node.js  | **22+** (with npm)                                                                            |
| Database | MySQL 8, **or** SQLite for a quick local setup                                                |

### Installation

```bash
# 1. Clone
git clone https://github.com/ahmedsanad666/massah.git
cd massah

# 2. Install, configure and build in one step:
#    composer install → copy .env → generate key → migrate → npm install → npm run build
composer setup
```

<details>
<summary>Or run each step by hand</summary>

```bash
composer install
cp .env.example .env
php artisan key:generate
php artisan migrate
npm install
npm run build
```

</details>

### Database

The default `.env.example` uses **SQLite**, so you can run the app without setting up a database server.
To use **MySQL**, edit `.env`:

```dotenv
DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=massah
DB_USERNAME=root
DB_PASSWORD=
```

Then run the migrations and seed the reference data (governorates, permissions, roles):

```bash
php artisan migrate --seed
```

### Local admin account

The local admin seeder only runs when `APP_ENV=local`. It reads its password from `ADMIN_PASSWORD` in `.env`.

```bash
php artisan db:seed --class="Modules\Admins\Data\database\seeders\LocalAdminSeeder"
```

| Email               | Password                                           |
| ------------------- | -------------------------------------------------- |
| `admin@massah.test` | value of `ADMIN_PASSWORD` (default `massah-local`) |

### Run it

```bash
composer dev
```

This starts the Laravel server, the queue worker and the Vite dev server together.
Open **http://localhost:8000**.

## Development workflow

| Command                               | What it does                                            |
| ------------------------------------- | ------------------------------------------------------- |
| `composer dev`                        | Laravel server + queue worker + Vite (hot reload)       |
| `composer lint`                       | Fixes PHP code style with Pint                          |
| `composer test`                       | Pint check → PHPStan → Pest test suite                  |
| `composer ci:check`                   | Everything CI runs (frontend lint, TS types, PHP tests) |
| `npm run check` / `npm run check:fix` | Frontend lint and format                                |
| `npm run types:check`                 | Vue/TypeScript type check (`vue-tsc`)                   |
| `npm run build`                       | Production asset build                                  |

**Commit convention:** [Conventional Commits](https://www.conventionalcommits.org/), with the module name as the scope:

```text
feat(listings): add governorate filter to listing index
fix(auth): block login for deactivated accounts
refactor(catalog): move category tree query into repository
```

See [CONTRIBUTING.md](CONTRIBUTING.md) for the branching model and pull request checklist.

## Testing and code quality

```bash
composer test          # Pint + PHPStan + Pest
php artisan test       # tests only
```

- Tests use **Pest** and run on SQLite. Each module keeps its own tests in `Modules/{Name}/tests/`.
- **PHPStan (Larastan)** runs static analysis. See [`phpstan.neon`](phpstan.neon).
- **GitHub Actions** runs the full `composer ci:check` on every push to `main` and on every pull request. See [`.github/workflows/tests.yml`](.github/workflows/tests.yml).

## Project structure

```text
massah/
├── Modules/                    # Business modules (modular monolith)
│   ├── Core/                   #   shared contracts, Permission enum
│   ├── Catalog/                #   categories, brands, models, accessories, governorates
│   ├── Admins/                 #   admin users, roles, permissions, audit log
│   └── {Module}/
│       ├── Presentation/       #   controllers, requests, resources, routes
│       ├── Business/           #   actions, services, DTOs, policies, events
│       ├── DataAccess/         #   repository interfaces + Eloquent implementations
│       ├── Data/               #   models, enums, migrations, seeders, factories
│       ├── tests/
│       └── {Module}ServiceProvider.php
├── resources/js/
│   ├── pages/                  # Inertia pages: Admin/, Public/, Auth/
│   ├── types/                  # shared TypeScript types
│   └── app.ts
├── Theme/                      # Static HTML design mockups (design system reference)
├── app/                        # Laravel framework glue (base controller, middleware)
├── tests/                      # Application-wide tests
└── .github/workflows/          # CI pipeline
```

## Roadmap

- [x] **Phase 1 — Foundation**
    - [x] Project setup, modular structure, PSR-4 module autoloading, CI pipeline
    - [x] Core contracts and `Permission` enum
    - [x] Catalog data layer (governorates, brands, categories) and Admins data layer (admins, RBAC seeding, activity log)
    - [x] Accounts data layer (accounts, individual / organization profiles, organization types; `web` guard)
    - [x] Listings data layer (equipment listings with direction, deal type, condition and status enums; ULID `public_id`, soft deletes)
    - [x] Settings data layer
    - [x] Base layouts (Auth, Admin, Public) and RTL design system
- [x] **Phase 2 — Auth:** admin login (separate guard), account registration (individual / organization), email verification
- [ ] **Phase 3 — Admin core** _(in progress)_
    - [x] Catalog CRUD (categories, brands, equipment models, accessories, governorates)
    - [x] Calibration centers directory (admin)
    - [x] Site settings
    - [ ] Dashboard stats (layout shell in place)
- [ ] **Phase 4 — Listings and users** _(in progress)_
    - [x] Admin listing management backend: create/edit, moderation, soft delete and restore, photo upload/reorder/remove
    - [x] Admin listing pages (Vue), with catalog models, accessories, serial number and warranty / calibration flags
    - [x] Account management (verify, deactivate), organization types, admins and roles UI
    - [ ] Activity log viewer
- [ ] **Phase 5 — Public site** _(in progress)_
    - [x] Home page with live data and server-rendered SEO tags
    - [ ] Search and filters, listing detail, profiles
- [ ] **Phase 6 — SEO and polish:** SSR, JSON-LD, Open Graph, sitemap, caching
- [ ] **Phase 7 — API:** versioned REST API (`/api/v1`) for a future mobile app

## License

Copyright © 2026 Ahmed Sanad. **All rights reserved.**
You may view the source code for evaluation. Copying, modifying, distributing or using it
commercially requires written permission. See [LICENSE](LICENSE).
