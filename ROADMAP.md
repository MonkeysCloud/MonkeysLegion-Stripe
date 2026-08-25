# Roadmap

## Completed

- ✅ **Payment Intents** — Create, retrieve, confirm, cancel, capture, refund, list, update, search
- ✅ **Checkout Sessions** — Create, retrieve, list, expire, get URL, validate
- ✅ **Subscriptions** — Create, retrieve, update, cancel, list, resume, search
- ✅ **Products** — Create, retrieve, update, delete, list, search
- ✅ **Setup Intents** — Create, retrieve, confirm, cancel, list, update, validate
- ✅ **Customers** — Create, retrieve, update, delete, list, search, list payment methods
- ✅ **Bank Accounts** — Create, retrieve, update, delete, list, verify (via Customer sources)
- ✅ **Invoices** — Create, retrieve, update, delete, list, search, finalize, pay, void, send, mark uncollectible, preview
- ✅ **Payment Methods** — Create, retrieve, update, list, attach, detach
- ✅ **Webhook Processing** — Signature verification, idempotency, retry logic
- ✅ **DI Integration** — Service provider with `getDefinitions()` pattern
- ✅ **MLC Configuration** — Environment variable support via MLC format
- ✅ **Database Storage** — Idempotency store with MySQL, SQLite, InMemory backends

## Completed (v2 continued)

- ✅ **Coupons** — Create, retrieve, update, delete, list
- ✅ **Promotion Codes** — Create, retrieve, update, list (requires coupon)
- ✅ **Payouts** — Create, retrieve, update, list, cancel, reverse
- ✅ **Connect** — Account, Account Link, Transfer, Application Fee
- ✅ **Webhook Events** — Event types enum, typed handler interface, dispatcher

## Planned
- **Idempotency Keys** — Generate and manage idempotency keys for API requests
- **Rate Limiting** — Built-in rate limiting for Stripe API calls
- **Logging** — Structured logging for all Stripe API interactions
- **Metrics** — Track API call success rates, latency, error rates
- **CLI Commands** — Artisan-style commands for key management and webhook testing
- **Event Dispatcher** — Fire events for payment success, failure, subscription changes
- **Multi-Currency** — Enhanced multi-currency support with automatic conversion
- **Webhooks Dashboard** — Admin UI for webhook event history and retry management
