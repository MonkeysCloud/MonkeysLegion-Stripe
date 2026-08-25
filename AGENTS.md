# MonkeysLegion Stripe — Agent Instructions

## Project

Stripe integration package for the MonkeysLegion framework.
Namespace: `MonkeysLegion\Stripe\`.

- `src/Client/` — Stripe API client wrappers (Gateway, CheckoutSession, Subscription, Product, SetupIntentService, Customer, Invoice, PaymentMethod, Coupon, PromotionCode, Payout, BankAccount, Connect*)
- `src/Provider/` — DI service provider (`StripeServiceProvider`)
- `src/Middleware/` — Webhook signature verification + Stripe rate limiter
- `src/Webhook/` — Webhook controller with retry logic + event dispatcher
- `src/Storage/` — Idempotency store implementations (MySQL, SQLite, InMemory)
- `src/Interface/` — Contracts/interfaces for all services
- `src/Enum/` — Stages enum (DEV, TEST, PROD), WebhookEventTypes
- `src/Event/` — PSR-14 events (StripeEvent, ApiErrorEvent, Payment*, Subscription*, Webhook*)
- `src/Logging/` — StripeLogger (structured logging), StripeMetrics (API call tracking)
- `src/Currency/` — Currency enum, Money value object, CurrencyConverter
- `src/Cli/` — CLI commands (metrics, webhook testing, idempotency cleanup, event types)
- `src/Exceptions/` — Custom exception classes

## Must Follow

### Code Style

- **PSR-12** enforced by `.php-cs-fixer.php`
- **Strict types**: `declare(strict_types=1);` in every file
- **Native function calls** prefixed with `\` (e.g. `\strlen`, `\json_encode`)
- **Single quotes** for strings, trailing commas in multiline arrays/arguments/parameters
- Ordered imports, no unused imports, no empty phpdoc
- Return types on all methods; `void` on mutators

### PHP 8.4

- `readonly` properties where the value is immutable
- Named arguments in calls with 3+ parameters
- `match` expressions over `switch` statements

### Architecture

- **Service Provider**: Use `getDefinitions()` pattern, not custom containers
- **DI Container**: Expect services via constructor injection
- **Logging**: Use `MonkeysLegion\Logger\LoggerInterface` (v2), not v1 `MonkeysLoggerInterface`
- **Database**: Use `MonkeysLegion\Database\Contracts\ConnectionInterface`, not `QueryBuilder`
- **Configuration**: Use MLC config via `MonkeysLegion\Mlc\Config`

### Testing

- **Unit tests** (`tests/Unit/`) use mocks/fakes — no external services
- **Integration tests** (`tests/Integration/`) need `RUN_INTEGRATION_TESTS=1` + Stripe CLI
- Integration tests that need external services must `markTestSkipped()` when `RUN_INTEGRATION_TESTS` is unset
- No tautological assertions like `assertTrue(true)`

### Quality Gates

Run `composer check` to check everything:

- `phpstan` — static analysis
- `test` — PHPUnit 12.x, all pass

### Commit Style

- No emojis in commit messages
- Present tense imperative: "Add X", "Fix Y", "Refactor Z"
- One logical commit per change

## DI Registration Pattern

Providers use `getDefinitions()` returning an array of factory closures:

```php
final class StripeServiceProvider extends AbstractServiceProvider
{
    public function getDefinitions(): array
    {
        return [
            ServiceInterface::class => static function (ContainerInterface $c): ServiceInterface {
                $mlc = $c->get(MlcConfig::class);
                return new ServiceImplementation($mlc->getString('stripe.key', ''));
            },
        ];
    }
}
```

## Integration Test Notes

Integration tests use Stripe's test mode keys. Never commit real API keys.

```bash
STRIPE_SECRET_KEY=sk_test_xxx vendor/bin/phpunit --testsuite Integration
```
