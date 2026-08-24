# Testing Documentation

This document outlines all testing workflows for the MonkeysLegion Stripe library.

## Test Suites

The project has two test suites:

| Suite | Location | Description |
|-------|----------|-------------|
| **Unit** | `tests/Unit/` | Client logic, webhook processing, storage — no external services |
| **Integration** | `tests/Integration/` | Real Stripe API calls via Stripe CLI |

Integration tests are skipped by default — they run only when `RUN_INTEGRATION_TESTS=1` is set.

## Quick Test Commands

### Run All Tests (Unit only, integration skipped)

```bash
composer test
```

### Run the Full Suite With Integration Coverage

```bash
docker compose -f docker-compose.stripe.yml up -d --wait
RUN_INTEGRATION_TESTS=1 STRIPE_SECRET_KEY=sk_test_xxx composer test
docker compose -f docker-compose.stripe.yml down
```

Or use the one-shot helper:

```bash
STRIPE_SECRET_KEY=sk_test_xxx composer test:integration:docker
```

### Run Only the Integration Suite

```bash
STRIPE_SECRET_KEY=sk_test_xxx composer test:integration
```

(Requires the Stripe CLI service from `docker-compose.stripe.yml` to be up.)

### Run a Single Test File

```bash
vendor/bin/phpunit tests/Unit/Client/StripeGatewayTest.php
```

### Run a Single Test Method

```bash
vendor/bin/phpunit --filter testCreatePaymentIntent tests/Unit/Client/StripeGatewayTest.php
```

## Static Analysis (PHPStan)

```bash
composer phpstan
```

## Code Style (PHP-CS-Fixer, PSR-12)

```bash
composer cs-check   # dry run — fails on violations
composer cs-fix     # fixes in place
```

## All Quality Gates

```bash
composer check   # phpstan + test
```

## Test Conventions

- Tests live under `tests/Unit/` (no services) or `tests/Integration/` (real Stripe API).
- Assertions must be meaningful — no tautologies like `assertTrue(true)`.
- Integration tests that need an external service must call `markTestSkipped()` unless `RUN_INTEGRATION_TESTS=1` is set.

## Environment Variables

| Variable | Required | Description |
| ---------- | ---------- | ------------- |
| `STRIPE_SECRET_KEY` | Yes (integration) | Stripe test secret key |
| `STRIPE_WEBHOOK_SECRET` | Optional | Webhook signing secret for testing |
| `RUN_INTEGRATION_TESTS` | Optional | Set to `1` to enable integration tests |
| `APP_ENV` | Optional | Environment (`dev`, `test`, `production`) |

## Test Coverage

The idempotency store tests use SQLite in-memory mode for fast, isolated testing:

```php
$store = new SQLiteStore('idempotency_store');  // In-memory by default
```

For production-like testing, use MySQL:

```php
$store = new MySQLStore($connection, 'idempotency_store', $logger);
```
