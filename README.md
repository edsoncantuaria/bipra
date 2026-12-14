<a id="readme-top"></a>

<div align="center">
  <img src="./design/logo/logo-light.svg" alt="Bipra logo" width="160">
  <h1>Bipra</h1>
  <p><strong>Cash register, fast counter sales, simple inventory and internal receipts — a self-hosted POS in Laravel.</strong></p>
  <p>Built for small Brazilian shops (MEI, kiosks, barbershops). Runs standalone or behind an API. Not a fiscal issuer.</p>
  <p>
    <a href="#quickstart">Quickstart</a> ·
    <a href="#how-to-test">Tests</a> ·
    <a href="./README.pt-BR.md">Documentação completa (pt-BR)</a> ·
    <a href="https://edsondev.com.br">edsondev.com.br</a>
  </p>
  <p>
    <strong>English</strong> · <a href="./README.pt-BR.md">Português (Brasil)</a>
  </p>
  <p>
    <a href="./.github/workflows/ci.yml"><img alt="CI" src="https://img.shields.io/badge/CI-GitHub_Actions-2d6a4f"></a>
    <img alt="License MIT" src="https://img.shields.io/badge/license-MIT-444">
    <img alt="Laravel 13" src="https://img.shields.io/badge/Laravel-13-444">
  </p>
</div>

> [!IMPORTANT]
> Internal sale receipt only — **not a fiscal/tax document** (no NFC-e/SAT/NF-e). Pix is a static BR Code (no automatic confirmation). Demo data is fictional.

<div align="center">
  <img src="./docs/screenshots/landing-desktop.png" alt="Bipra counter cash-register landing on dark counter field with live total display and tactile keys" width="760">
</div>

## Screenshots

| Surface | Capture |
| --- | --- |
| Landing (1440px) | ![Bipra landing desktop](./docs/screenshots/landing-desktop.png) |
| Landing (390px) | ![Bipra landing mobile](./docs/screenshots/landing-mobile.png) |
| Quick sale (POS) | ![Bipra POS screen](./docs/screenshots/pdv-desktop.png) |
| Cash register | ![Bipra cash register screen](./docs/screenshots/caixa-desktop.png) |

<div align="center">
  <img src="./docs/assets/preview.gif" alt="Real Bipra flow: sale, down payment with balance, partial receipt and receivables" width="760">
</div>

## What it is

A self-hosted Point of Sale built with **Laravel 13**, PHP 8.3+, Blade + Alpine.js and SQLite (WAL) (MySQL/PostgreSQL via `.env`). It covers day-to-day counter operation: cash register open/close with per-method conference, printable Z close (thermal 58/80 mm and PDF) and shift history, fast checkout (barcode, discount, mixed payment, change), simple inventory, supplier price comparison (best current price, savings, quote history, drop alerts, pasted/CSV price tables), thermal/A4/public receipt, and a pluggable REST API (`/api/v1`) with HMAC-signed webhooks.

## What it is not

- Not a fiscal issuer (NFC-e/SAT/NF-e). NF-e XML import is read-only stock-in (no SEFAZ query, no signature validation).
- Not an automatic Pix confirmer (static EMV BR Code; PSP driver needed for auto-confirmation).
- Not an ERP/accounting suite. It syncs with Bling (API v3, OAuth2): products, sales orders and stock balances out, product catalog in, with a sync log and retry. Without a connected account it runs in a clearly labeled test mode that records the exact payload as simulated and sends nothing.

## Payments and receivables

- Credit card in 1x-12x installments (leftover cents go to the first one).
- Down payment + balance, or full store credit, as 1-12 receivables. A customer name is required.
- `/a-receber` settles one installment at a time, with its own receipt. The cash shift only counts money actually received, in the shift it arrived.
- A sale with any settled installment cannot be cancelled (refund via cash withdrawal and stock entry).
- A manager or owner can write off the balance of a partial sale that can no longer be cancelled (an installment was settled, or its cash shift is closed, including full store credit). A reason is required and audited; the sale stays in history and reports.

## Quickstart

Requires PHP 8.3+ (`pdo_sqlite`, `mbstring`, `dom`, `xml`), Composer 2, Node 20+.

```sh
composer setup
php artisan db:seed --class=DemoStoreSeeder   # optional fictional demo store
php artisan serve
```

Open `http://localhost:8000`. Expected health check:

```sh
curl -s http://localhost:8000/health
# {"status":"ok","db":"ok","version":"0.2.0"}
```

Demo credential (local/seed only, never shown in the UI): `dono@exemplo.test` / `SenhaForte123!`.

## What it validates

| Rule | Covered by |
| --- | --- |
| NF-e / NFC-e XML parsing with and without the `nfeProc` envelope; items without GTIN; `DOCTYPE` rejected; truncated XML and files over 1 MB rejected with a clear message | `tests/Unit/NfeParserTest.php` |
| NF-e access key: check digit, wrong length, sum mismatch and fractional quantity warnings | `tests/Unit/NfeParserTest.php` |
| NF-e import preview links by EAN, SKU and name; apply creates stock, updates cost and records history; the same key cannot be imported twice; zero quantity is ignored; no cross-store access | `tests/Feature/NfeImportTest.php` |
| CNPJ and CPF check digits | `tests/Unit/CnpjTest.php` |
| Cash register lifecycle: mixed payment, cancellation, closing with difference, idempotent sale, low stock, immutable close | `tests/Feature/CashAndSalesTest.php` |
| Credit installments 1x-12x; balance requires a customer name and matches the schedule; settlement goes to the current shift; cancellation rules; offline sync; ESC/POS balance | `tests/Unit/InstallmentPlanTest.php`, `tests/Feature/InstallmentsAndReceivablesTest.php` |
| Cash close counting: unset method uses the expected value, counted values create a difference, negative counts are rejected | `tests/Unit/CashCloseCounterTest.php` |
| Close detail: closing redirects to the conference screen (expected × counted per method, movements, shift sales), thermal/PDF Z print, history visible with no open shift, receipt PDF amount in words (pt-BR), no cross-store access | `tests/Feature/CashCloseReceiptsTest.php`, `tests/Unit/AmountInWordsTest.php` |
| Pix BR Code CRC16 against the standard vector; BRL money in cents; six-digit TOTP; ESC/POS drawer kick | `tests/Unit/DomainSupportTest.php` |
| API v1: scopes, idempotent sale, signed webhook delivery, health and OpenAPI | `tests/Feature/ApiAndWebhookTest.php` |
| Bling sync: test mode simulates and labels the log without any HTTP call; live mode sends product/sales order/stock, pulls the catalog by SKU, logs API errors and retries; OAuth connect requires app credentials and validates state | `tests/Feature/BlingSyncTest.php` |
| Supplier price comparator: best latest quote per supplier, savings vs. the most expensive, history, price-drop alert, CSV/pasted table import linking products by name, manager-only, no cross-store delete | `tests/Feature/SupplierComparatorTest.php` |
| A user without permission gets 403 on import; password reset flow | `tests/Feature/NfeImportTest.php`, `tests/Feature/PasswordResetTest.php` |

## How to test

```sh
composer check          # Pint + PHPStan (Larastan lvl 5) + PHPUnit (SQLite :memory:)
npm run test:e2e        # Playwright (port 18011, isolated database/e2e.sqlite)
```

Measured result: `72 tests, 447 assertions` passing (`composer check`).

## Documentation

Full Portuguese documentation (features, validations table, screenshots, runbook): [README.pt-BR.md](./README.pt-BR.md).

## License

MIT — see [LICENSE](./LICENSE). Built by [Edson Cantuaria](https://edsondev.com.br).
