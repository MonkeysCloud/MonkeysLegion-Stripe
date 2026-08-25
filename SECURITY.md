# Security Policy

## Supported Versions

We release patches for security vulnerabilities in the following versions:

| Version | Supported          |
| ------- | ------------------ |
| 2.x     | ✅ Active development |

## Reporting a Vulnerability

We take the security of **MonkeysLegion Stripe** seriously. If you believe you have found a security vulnerability, please **do not** open a public issue.

Instead, report it privately via one of the following methods:

- **GitHub Security Advisory**: Navigate to the repository's **Security > Advisories** tab and submit a private advisory.
- **Email**: Send your report to **<security@monkeyscloud.com>**.

### What to include

When reporting a vulnerability, please include as much of the following as possible:

- Type of vulnerability (e.g., webhook signature bypass, SSRF, credential leak, SQL injection)
- Affected component(s) (WebhookMiddleware, WebhookController, IdempotencyStore, etc.)
- Steps to reproduce the issue
- Proof of concept or exploit code (if available)
- Potential impact and attack surface

We will acknowledge receipt within **48 hours** and provide an initial assessment within **5 business days**. We will keep you informed throughout the fix and release process.

## Scope

The following are in scope for security reports:

- The webhook signature verification (`WebhookMiddleware`)
- The webhook processing controller (`WebhookController`)
- Idempotency store implementations
- Stripe client wrapper and configuration handling
- DI service provider registration

The following are **out of scope**:

- The PHP runtime or its bundled extensions
- Applications that consume this library
- Third-party dependencies listed in `require-dev`
- The `stripe/stripe-php` SDK itself

## Security Best Practices When Using This Package

### Never hardcode Stripe keys

Always read API keys from environment variables:

```php
$mlc->getString('stripe.secret_key', '');  // Reads from STRIPE_SECRET_KEY env
```

### Validate webhook signatures

Always verify webhook signatures before processing events:

```php
$middleware = new WebhookMiddleware(
    endpointSecrets: [
        'webhook_secret' => getenv('STRIPE_WEBHOOK_SECRET'),
        'webhook_secret_test' => getenv('STRIPE_WEBHOOK_SECRET_TEST'),
    ],
    tolerance: 300,
    idempotencyStore: $store,
);
```

### Use idempotency for webhook processing

Always use the idempotency store to prevent duplicate event processing:

```php
if ($idempotencyStore->isProcessed($eventId)) {
    throw new EventAlreadyProcessedException($eventId);
}
$idempotencyStore->markAsProcessed($eventId, $ttl);
```

### Set appropriate webhook tolerance

The default tolerance is 300 seconds (5 minutes). For production, consider setting a stricter tolerance:

```php
$middleware = new WebhookMiddleware(
    endpointSecrets: $secrets,
    tolerance: 60,  // 1 minute
);
```

## Disclosure Policy

We follow a coordinated disclosure process:

1. **Report received** — acknowledged within 48 hours
2. **Investigation** — initial assessment within 5 business days
3. **Fix preparation** — patch developed and reviewed
4. **Release** — new version published with fix
5. **Public disclosure** — advisory published after release

We aim to complete this process within **14 days** for critical vulnerabilities.

## Recognition

We believe in crediting security researchers who help us improve our security. With your permission, we will acknowledge your contribution in our release notes and security advisories.

---

Thank you for helping keep **MonkeysLegion Stripe** and its community safe.
