# EveryPay Payment Gateway

A payment gateway service built in PHP that lets merchants charge customers through different payment providers. Built as part of a technical challenge — but written the way I'd write it for a real project.

---

## What it does

Merchants can send a charge request to the API, and the system will route it to the correct payment provider (Stripe or PayPal) based on how that merchant is configured. Every charge is recorded, even if it fails. There's also a CLI command that generates a report of all charges for a merchant over a given time period and "sends" it to them by email.

---

## Getting started

You'll need Docker Desktop installed and running. That's it.
```bash
# 1. Clone the repo
git clone <your-repo-url>
cd everypay

# 2. Start the containers
docker-compose up --build -d

# 3. Run the database migrations
docker-compose exec app php database/migrations.php
docker-compose exec app chmod 777 /var/www/database/everypay.db
```

The API is now running at `http://localhost:8888`.

There's also a browser-based tester at `http://localhost:8888/test.html` if you don't want to use curl. It has buttons for all the happy path and error scenarios.

---

## How the API works

Every request needs an `X-API-Key` header. The key identifies which merchant is making the request and determines which payment provider gets used.

Two test merchants are seeded automatically:

| Merchant | API Key | Payment Provider |
|---|---|---|
| Merchant One | `test_key_merchant1` | FakeStripe |
| Merchant Two | `test_key_merchant2` | FakePaypal |

---

### Charging a card

**FakeStripe** (card-based):
```bash
curl -X POST http://localhost:8888/api/charges \
  -H "Content-Type: application/json" \
  -H "X-API-Key: test_key_merchant1" \
  -d '{
    "amount": 1000,
    "currency": "EUR",
    "card_number": "4532015112830366",
    "cvv": "123",
    "expiry_month": "12",
    "expiry_year": "2027"
  }'
```

**FakePaypal** (email-based):
```bash
curl -X POST http://localhost:8888/api/charges \
  -H "Content-Type: application/json" \
  -H "X-API-Key: test_key_merchant2" \
  -d '{
    "amount": 2000,
    "currency": "EUR",
    "email": "customer@example.com",
    "password": "secret123"
  }'
```

Amounts are in cents — so 1000 means €10.00.

A successful response looks like this:
```json
{
    "success": true,
    "data": {
        "charge_id": 1,
        "status": "success",
        "amount": 1000,
        "currency": "EUR",
        "psp": "fakeStripe",
        "idempotency_key": "abc123",
        "created_at": "2026-03-22 14:00:00"
    }
}
```

The `status` field can be `success`, `failed`, or `pending`. A `failed` status means the PSP declined the charge — the API itself worked fine. The fake PSPs simulate a random 10% decline rate to mimic real-world behaviour.

You can also pass your own `idempotency_key` in the request body. If you send the same key twice, the second request returns the original charge without processing it again — so there's no risk of double charging.

---

### Viewing charges
```bash
curl http://localhost:8888/api/charges \
  -H "X-API-Key: test_key_merchant1"
```

Returns the last 30 days of charges for that merchant.

---

### Error responses

The API always returns JSON, even for errors:
```json
{
    "success": false,
    "error": "Card has expired"
}
```

| Status Code | When it happens |
|---|---|
| 401 | API key is missing or wrong |
| 415 | Request isn't `application/json` |
| 422 | Validation failed (bad card number, expired card, etc.) |
| 500 | Something unexpected went wrong on our end |

---

## Sending a charge report

The CLI command collects all charges for a merchant within a time period and sends a report to their email address.
```bash
# Last 7 days
docker-compose exec app php console.php report --merchant=1 --days=7

# Last 30 days
docker-compose exec app php console.php report --merchant=2 --days=30

# Specific date range
docker-compose exec app php console.php report --merchant=1 --from=2026-01-01 --to=2026-03-22
```

Since this is a development environment, emails aren't actually sent — instead they're written to files in `storage/logs/`. Each run creates a new file named with the timestamp and merchant email so nothing gets overwritten.

---

## Running the tests
```bash
# All tests
docker-compose exec app vendor/bin/phpunit

# Just unit tests
docker-compose exec app vendor/bin/phpunit --testsuite Unit

# Just integration tests
docker-compose exec app vendor/bin/phpunit --testsuite Integration
```

31 tests, 61 assertions. The integration tests use an in-memory SQLite database so they don't touch the real data.

---

## How a charge is processed

When a charge request comes in, it goes through a middleware pipeline before it reaches the controller:

1. **JsonMiddleware** — rejects anything that isn't `application/json`
2. **AuthMiddleware** — validates the API key and attaches the merchant to the request
3. **ChargeController** — validates the request fields
4. **ChargeService** — handles the actual charge logic

Inside the service, the charge is processed in two phases:

- **Phase 1** — the charge is saved to the database as `pending` in its own transaction. This happens first, before anything else, so there's always a record of the attempt even if something crashes later.
- **Phase 2** — the PSP is called, and the charge is updated to `success` or `failed`. If this phase fails for any reason, the charge is saved as `failed` in a separate transaction so the record is never lost.

---

## Decisions I made and why

**SQLite over MySQL** — For a project this size, SQLite is perfectly fine and means one fewer Docker container to manage. The storage layer is fully abstracted behind repository interfaces, so swapping to PostgreSQL or MySQL later is straightforward — you'd just write a new repository implementation.

**Nginx + PHP-FPM over the built-in server** — The built-in PHP server is single-threaded and not suitable for anything beyond local development. Nginx + PHP-FPM is how PHP applications are actually deployed, so it felt wrong to cut that corner.

**LogMailer over a real SMTP mailer** — There's also a `SmtpMailer` implementation in the codebase that uses PHPMailer. Swapping it in just requires changing one line in `console.php`. For this environment, logging to files is more practical.

**No caching layer** — Merchant API key lookups hit the database on every request. For the traffic levels this is designed for, that's fine. In a production system with high throughput, you'd add a Redis cache in front of those lookups.

---

## Things I'd add with more time

- A `charge_attempts` table to keep a full audit log of every PSP call, including retries
- Rate limiting per API key
- A queue for sending reports asynchronously instead of running them manually
- Real PSP integrations to replace the fake ones
- More granular error codes to distinguish between different failure reasons from the PSP