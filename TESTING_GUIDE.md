# WorkSphere Testing & Verification Guide

WorkSphere uses **Pest** (`^5.0` / PHPUnit 12) for unit, feature, Livewire, billing webhook, API, security, and query-optimization tests, plus **Laravel Pint** for PSR-12 / Laravel style conformance.

## Test Environment

`phpunit.xml` configures isolated test defaults:
- `DB_CONNECTION=mysql` and `DB_DATABASE=worksphere_testing`
- `CACHE_STORE=array`
- `QUEUE_CONNECTION=sync`
- `MAIL_MAILER=array`
- `BROADCAST_CONNECTION=null`
- `TELESCOPE_ENABLED=false`

> **Note:** Stripe checkout and webhook tests simulate Stripe payloads and HMAC signatures locally — no real Stripe network calls or charges are ever made during tests.

## Running Tests

Run the entire suite:

```bash
./vendor/bin/pest
```

Run a specific suite or file:

```bash
./vendor/bin/pest tests/Unit
./vendor/bin/pest tests/Feature/Api/V1ApiTest.php
./vendor/bin/pest tests/Feature/Security/SecurityAndOptimizationTest.php
```

Filter by test description:

```bash
./vendor/bin/pest --filter="cross-tenant"
```

## Coverage Areas

| Test Area | Location | What It Verifies |
|---|---|---|
| **Unit Tests** | `tests/Unit/` | Project progress calculation (`Tasks`, `Milestones`, `Manual`, `withProgressCounts()`), task due/reference helpers |
| **Auth & Profile** | `tests/Feature/Auth/`, `tests/Feature/Profile/` | Registration, login throttling, email verification, password reset, active session inspection, avatar management |
| **Workspaces & Teams** | `tests/Feature/Workspace/` | Workspace creation, RBAC policies, switcher context, signed invitations, expiry scheduler |
| **Projects & Tasks** | `tests/Feature/Project/`, `tests/Feature/Task/` | Project visibility (`workspace` vs `private`), milestones, Kanban drag-and-drop transitions, dependency blocking, `@mention` comments, private attachment downloads |
| **Infrastructure** | `tests/Feature/Infrastructure/` | Redis/cache invalidation, notification bell & read state, broadcast events, scheduled commands |
| **Stripe Billing** | `tests/Feature/Billing/` | Free/Pro/Enterprise plan limits (`PlanLimitExceededException`), Cashier customer creation, webhook signature verification, idempotent duplicate webhook handling |
| **Analytics & Admin** | `tests/Feature/Analytics/`, `tests/Feature/Admin/` | Workspace metrics caching, Chart.js datasets, Dompdf PDF export, tenant-isolated `GlobalSearch`, Platform Admin console |
| **REST API v1** | `tests/Feature/Api/V1ApiTest.php` | Sanctum bearer tokens, revocation, tenant isolation, pagination, dependency checks, rate limiting (`429`) |
| **Security & Performance** | `tests/Feature/Security/SecurityAndOptimizationTest.php` | Cross-tenant & private-project IDOR guards under `preventLazyLoading()`, constant-query N+1 bounds (`ProjectDirectory`, `KanbanBoard`), custom HTML & JSON error responses |

## Code Formatting (Laravel Pint)

Always run Pint before committing PHP changes:

```bash
./vendor/bin/pint --format agent
```
