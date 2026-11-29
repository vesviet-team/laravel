# Laravel E-Commerce Storefront

A production-grade server-rendered e-commerce storefront built with Laravel 13, Filament 5, and Livewire 4. Deployed on K3s via GitOps CI/CD with MySQL 8.4 and Redis 7.

---

## Tech Stack

| Layer | Technology |
|-------|-----------|
| Runtime | PHP 8.5 (`^8.4.1\|^8.5`, Docker `php:8.5.13-fpm`) |
| Framework | Laravel 13 (`^13.44`) |
| Admin & Seller Panels | Filament 5 (`^5.0`) + Filament Shield 4 (`^4.0`) + Spatie Permission 8 (`^8.0`) |
| Frontend | Blade + Livewire 4 (`^4.0`) + Vite 8 + Tailwind CSS 4 (Node 22+) |
| Auth | Custom customer guard + Filament `web` guard (2FA + concurrent session control) |
| Database | MySQL 8.4 LTS (production & CI parity), SQLite (fast local dev/CI) |
| Queue & Cache | Redis 7 (`redis:7-alpine` in Docker/K3s; DB fallback locally) |
| Shipping | Goship API (COD + shipping calculation) |
| PDF | `barryvdh/laravel-dompdf` (`^3.1`) |
| Quality & Testing | Pest PHP 5 (`^5.0` / PHPUnit 13) + Larastan 3 (PHPStan 2, level 5) + Laravel Pint |

---

## Project Structure

```
app/
  Actions/           # Transaction owners (ADR-S2) — ProcessCheckoutAction, CancelOrderAction
  Enums/             # Typed value objects — OrderStatus, CustomerTier
  Filament/          # Admin & Seller panel resources, pages, widgets (Filament 5 Schema API)
  Http/Controllers/  # Storefront + Admin + Webhook controllers (thin layer only)
  Livewire/          # Interactive storefront & seller components (Livewire 4)
  Models/            # Eloquent models
  Services/          # Business logic services (called inside Actions)
    Promotions/      # Core PromotionEngine + strategies + DTOs
    CustomerTierResolver.php  # ADR-B1: tier computation service
  Observers/         # Model observers (cache invalidation)
```

## Architecture Decisions

See [ARCHITECTURE.md](ARCHITECTURE.md) for ADR details. Key decisions:

- **ADR-S2 (Transaction Boundary)**: `DB::transaction()` is only permitted inside `app/Actions/`. Services must be called from within an active transaction. Enforced by CI fitness function.
- **ADR-S3 (Structural Trust Zones)**: `.env` and `database/*.sqlite` must never be committed to git. Pre-commit patterns enforced via CI.
- **ADR-S5 (Vite Manifest Coverage)**: Every CSS/JS entry passed to `viteTheme()` or `registerRenderHook()` must be registered in `vite.config.js`. Enforced by CI.
- **ADR-B1 (Customer Tier Ownership)**: Tier computation lives exclusively in `CustomerTierResolver`. `PromotionRule` consumes `CustomerTier` enum values — it does not compute tiers.
- **ADR-B2 (Legacy Combo Rule)**: The 5% two-item combo discount is being migrated from hardcoded logic to a `PromotionRule` DB record. See `database/seeders/PromotionSeeder.php`.

---

## Local Development Setup

### Prerequisites

- PHP 8.4.1+ / 8.5 (`^8.4.1|^8.5`)
- Composer 2.x
- Node.js 22+ (for Vite 8 & Tailwind CSS 4)
- MySQL 8.4 or SQLite (local only)
- Redis 7 (optional locally, used in Docker/K3s)

### Setup

```bash
# 1. Clone and install
git clone <repo-url>
cd laravel
composer install
npm install

# 2. Environment
cp .env.example .env
php artisan key:generate

# 3. Database — SQLite for local dev
# In .env: DB_CONNECTION=sqlite
php artisan migrate
php artisan db:seed

# 4. Build frontend assets & start dev server
npm run build
php artisan serve
npm run dev
```

### Admin & Seller Panels

Access Admin at `/admin` and Seller Center at `/seller`. Grant an existing user admin access:

```bash
php artisan admin:grant user@example.com
php artisan shield:generate --all --panel=admin
```

---

## Running Tests & Quality Checks

```bash
# Full test suite
php -d memory_limit=512M ./vendor/bin/pest --compact

# Specific suite
php artisan test --filter CustomerAuthTest
php artisan test --filter ProcessCheckoutActionTest

# Static analysis (Larastan level 5) & style check
./vendor/bin/phpstan analyse --memory-limit=1G
./vendor/bin/pint --test
composer audit --locked
```

---

## Key Environment Variables

See `.env.example` for the full reference. Critical production variables:

| Variable | Production Value |
|----------|-----------------|
| `APP_DEBUG` | `false` |
| `LOG_LEVEL` | `error` |
| `SESSION_ENCRYPT` | `true` |
| `SESSION_SECURE_COOKIE` | `true` |
| `GOSHIP_TOKEN` | Required for shipping rates |
| `BANK_WEBHOOK_SECRET` | Required for VietQR webhook HMAC verification |
| `MAIL_MAILER` | SMTP provider credentials |

---

## CI/CD

GitHub Actions workflow (`.github/workflows/ci-cd.yml`) runs on self-hosted K3s runners:

1. **Quality Gate & Architectural Fitness (`lint`)** — `composer audit --locked`, Laravel Pint, Larastan (PHPStan level 5), ADR-S2, ADR-S3, ADR-S5
2. **Automated Testing (`test` & `test-mysql`)** — Full Pest 5 suite on SQLite and MySQL 8.4 parity (including `migrate:fresh`, `migrate:rollback`, `migrate`)
3. **Docker Build & Security Scan (`build`)** — Vite build + `docker/php/Dockerfile.prod` (`php:8.5.13-fpm`) + Anchore SBOM vulnerability gate + GHCR push (`main` only)
4. **GitOps Write-Back Deploy (`deploy`)** — Updates `vesviet-team/gitops` (`apps/laravel/kustomization.yaml`) for ArgoCD sync

---

## Deployment

See [DEPLOY.md](DEPLOY.md) for Docker Compose (`mysql:8.4`, `redis:7-alpine`, `nginx:1.27-alpine`) and [CPANEL_SETUP.md](CPANEL_SETUP.md) for cPanel hosting setup.

---

## Operational Runbook

See [RUNBOOK.md](RUNBOOK.md) for on-call response procedures for checkout failures, queue worker down, and Goship API unavailability.
