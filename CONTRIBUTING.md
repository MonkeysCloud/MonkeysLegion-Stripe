# Contributing to MonkeysLegion Stripe

First off, thank you for considering contributing! 🎉

This is a community-driven project and we welcome all forms of contributions — whether it's a new feature, a bug fix, documentation improvement, or a feature request.

## 📋 Table of Contents

- [Code of Conduct](#code-of-conduct)
- [Getting Started](#getting-started)
- [Development Environment](#development-environment)
- [PHP Version & Standards](#php-version--standards)
- [Architecture Overview](#architecture-overview)
- [Testing](#testing)
- [Static Analysis](#static-analysis)
- [Code Style](#code-style)
- [Pull Request Process](#pull-request-process)
- [Questions?](#questions)

---

## Code of Conduct

This project and everyone participating in it is governed by the [Code of Conduct](CODE_OF_CONDUCT.md). By participating, you are expected to uphold this code. Please report unacceptable behavior by opening a [GitHub Issue](https://github.com/monkeyscloud/monkeyslegion-stripe/issues).

---

## Getting Started

1. **Fork** the repository on GitHub.
2. **Clone** your fork locally:

   ```bash
   git clone https://github.com/your-username/monkeyslegion-stripe.git
   cd monkeyslegion-stripe
   ```

3. **Install dependencies**:

   ```bash
   composer install
   ```

4. **Create a branch** for your changes:

   ```bash
   git checkout -b feature/my-feature
   ```

---

## Development Environment

- **PHP 8.4+** is required
- **Composer 2.x** is required
- **Docker** (optional) — for integration tests with Stripe CLI

### Quick validation

Run all quality checks with a single command:

```bash
composer check
```

This runs:

1. `composer phpstan` — PHPStan static analysis
2. `composer test` — PHPUnit test suite

---

## PHP Version & Standards

| Requirement | Standard |
| ------------- | ---------- |
| **PHP Version** | 8.4+ only |
| **Code Style** | [PSR-12](https://www.php-fig.org/psr/psr-12/) |
| **Autoloading** | [PSR-4](https://www.php-fig.org/psr/psr-4/) |
| **Static Analysis** | PHPStan Level 5 |
| **Testing** | PHPUnit 12.x |
| **Type System** | Strict types everywhere, PHP 8.4 features preferred |

---

## Architecture Overview

```
┌─────────────────────────────────────────────────────────────┐
│                    Service Provider Layer                    │
│   StripeServiceProvider (DI registration, getDefinitions)   │
└──────────────────────────┬──────────────────────────────────┘
                           │
┌──────────────────────────▼──────────────────────────────────┐
│                    Client Layer                              │
│   StripeGateway · CheckoutSession · Subscription · Product  │
│   SetupIntentService · StripeWrapper (base)                 │
└──────────────────────────┬──────────────────────────────────┘
                           │
┌──────────────────────────▼──────────────────────────────────┐
│                    Webhook Layer                             │
│   WebhookMiddleware · WebhookController                     │
└──────────────────────────┬──────────────────────────────────┘
                           │
┌──────────────────────────▼──────────────────────────────────┐
│                    Storage Layer                             │
│   MemoryIdempotencyStore · MySQLStore · SQLiteStore         │
└─────────────────────────────────────────────────────────────┘
```

---

## Testing

- **All tests must pass** before a PR is merged
- Run tests with: `composer test`
- Tests live in `tests/Unit/` (no external services) and `tests/Integration/` (requires Stripe CLI)
- **Edge cases are highly valued**: invalid inputs, error handling, retry logic

### Test conventions

- Unit tests: `tests/Unit/*Test.php`; integration tests: `tests/Integration/*Test.php`
- Feature tests requiring external services must skip unless `RUN_INTEGRATION_TESTS=1` is set
- Add a regression test with every bug fix

### Integration tests

Integration tests exercise real Stripe API calls via the Stripe CLI. Run them locally with:

```bash
composer test:integration:docker
```

See [TESTING.md](TESTING.md) for the full testing guide.

---

## Static Analysis

We enforce **PHPStan** — no exceptions. Run before submitting:

```bash
composer phpstan
```

---

## Code Style

We follow **PSR-12** with the following additional conventions:

- **Strict types**: `declare(strict_types=1)` at the top of every file
- **No `echo` or `var_dump`** in library code
- **Named arguments** preferred for clarity in method calls with 3+ parameters
- **`match` expressions** preferred over `switch` statements

Auto-fix code style with:

```bash
composer cs-fix
```

---

## Pull Request Process

1. **Before submitting**, run `composer check` and ensure everything passes.
2. **Keep PRs focused** — one feature or fix per PR. Large PRs are harder to review.
3. **Update documentation** — if you change behavior, update the README and relevant docblocks.
4. **Add tests** — new features require tests. Bug fixes require a regression test.
5. **Describe your changes** — provide a clear summary and motivation in the PR description.

### PR checklist

- [ ] I have run `composer check` and all checks pass
- [ ] I have added/updated tests to cover my changes
- [ ] I have updated documentation (README, docblocks) as needed
- [ ] My code follows PSR-12 and project conventions

---

## Questions?

- Open a [Discussion](https://github.com/monkeyscloud/monkeyslegion-stripe/discussions) for questions
- Open an [Issue](https://github.com/monkeyscloud/monkeyslegion-stripe/issues) for bug reports or feature requests

Thank you for contributing! 🚀
