# Retecho REST API

The public endpoints live under `/api/v1`. Use `Accept: application/json` for JSON error responses. Results use the same public scope as the marketplace and omit serial and private buyer information.

| Method | Endpoint | Purpose |
|---|---|---|
| GET | `/api/v1/listings` | Paginated verified, available listings |
| GET | `/api/v1/search/suggestions?q=laptop` | Up to five listing identifiers and titles |
| POST | `/api/v1/payments/webhook` | Accept an authenticated gateway notification |

The catalog accepts `q`, `category`, `condition`, `verification`, `min_price`, `max_price`, `sort`, and `page`. Sorting options are `newest`, `price_asc`, `price_desc`, and `popular`. The result uses Laravel pagination with `data`, `links`, and `meta`. The local catalog may return explicitly labeled demo records.

```sh
curl 'http://127.0.0.1:8000/api/v1/listings?category=battery&sort=price_asc'
curl 'http://127.0.0.1:8000/api/v1/search/suggestions?q=VoltCell'
```

Authenticated buyer, seller, and admin form actions use Laravel session authentication, CSRF protection, and Inertia responses. List these application routes with `php artisan route:list --except-vendor`.

## Gateway contract

Configure a provider-specific adapter only after selecting a payment provider. The included HTTPS adapter targets an approved internal gateway service. It sends `POST /payments` with a unique reference, integer IDR amount, currency, and idempotency key. The gateway returns the provider reference and HTTPS hosted checkout URL. `GET /payments/{reference}` returns the same reference, amount, currency, and authoritative status.

Webhooks include the unique event ID and Retecho reference. The timestamp header `X-Retecho-Timestamp` is Unix seconds. `X-Retecho-Signature` contains lowercase hexadecimal HMAC-SHA256 over timestamp, a period, and the unmodified body. Retecho rejects invalid signatures and old timestamps, then verifies the amount and status server-to-server. Replayed event IDs do not reapply transitions. The app records verified refunds and flags late success for reconciliation. A provider integration must define its refund and late-payment process before activation.
