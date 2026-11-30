# Receipt & Expense Tracker

A Laravel 13 API for a future Flutter app. Authentication, expense tracking,
receipt attachments, independent personal inventory, and side-income tracking
are implemented; the mobile app is not implemented yet.

- [MVP and personal inventory plan](docs/product-and-api-plan.md)
- [Todos and deliverables](docs/todos-and-deliverables.md)
- [Inventory todos and deliverables](docs/inventory-deliverables.md)
- [Flutter API integration guide](docs/flutter-api-guide.md)

## Local setup

Requires PHP 8.3 or newer with SQLite support and Composer. From the project
root:

```sh
composer install
cp .env.example .env
php artisan key:generate
touch database/database.sqlite
php artisan migrate
php artisan serve
```

Skip the copy and key generation if you already have an `.env` and application
key. SQLite is the default local database; configure the environment for a
different database if needed. Receipt images use the private local disk at
`storage/app/receipts`. The built-in server is for local development only.
The server process must have write access to `storage` and `bootstrap/cache`.

Run tests with `php artisan test`; they use an isolated in-memory SQLite
database. Run PHP formatting checks with `vendor/bin/pint --test`.

## Authentication API

Routes are prefixed with `/api/v1` and return JSON. Registration accepts
`name`, `email`, `password` (at least 8 characters and at most 72 bytes),
and `device_name`; login accepts `email`, `password`, and `device_name`.
Both return `user`, `token`, and `token_type`. Send the token as
`Authorization: Bearer <token>` on subsequent requests:

| Method | Route | Result |
| --- | --- | --- |
| POST | `/register` | Create an account and token (`201`). |
| POST | `/login` | Issue a token (`200`). |
| GET | `/me` | Return the authenticated user (`200`). |
| POST | `/logout` | Revoke the current token (`204`). |

Validation errors return `422`, unauthenticated requests return `401`, and
authentication requests are limited to 10 per minute per IP (`429` when
exceeded). Store tokens securely on the client and use HTTPS in production.
There is no password recovery or email verification yet.

## Expense API

All routes below require a bearer token. Responses contain a `data` object or,
for lists, a `data` array. List responses for expenses also include Laravel
pagination `links` and `meta`.

| Method | Route | Result |
| --- | --- | --- |
| GET, POST | `/categories`, `/contexts` | List or create a grouping. |
| GET, PATCH, DELETE | `/categories/{id}`, `/contexts/{id}` | View, rename, or delete a grouping. |
| GET, POST | `/expenses` | List or create expenses. |
| GET, PATCH, DELETE | `/expenses/{id}` | View, update, or delete an expense. |
| GET, POST, DELETE | `/expenses/{id}/receipt` | Download, replace, or delete the original receipt. |

Categories describe what an expense is for; a single optional context
describes where it belongs, such as Home or Travel. Create or rename either
with `{"name":"Home"}`. Names must be unique within the user's grouping type.
Deleting a grouping used by an expense returns `409`; first reassign or clear
it. Other users' resources return `404`.

Create an expense with JSON, for example:

```json
{
  "amount": "12.50",
  "currency": "EUR",
  "purchased_on": "2026-11-30",
  "category_id": 1,
  "context_id": 1,
  "note": "Groceries"
}
```

Amount, currency, and purchase date are required. Amount is a decimal string
with exactly two decimal places from `0.01` to `9999999999.99`; currency is
one of `EUR`, `USD`, `GBP`, `UAH`, or `PLN`. Group IDs and note are optional
and may be `null`; note is limited to 10,000 characters. PATCH accepts any
subset of those fields. Responses include `has_receipt` rather than a storage
path. Expense lists are sorted by purchase date and ID, newest first, with 15
per page. Optional query parameters are `page`, `category_id`, `context_id`,
`from`, and `to`; date bounds are inclusive `YYYY-MM-DD` dates.

For an expense with a receipt, send `POST /expenses` as multipart form data
with the same fields and a `receipt` file. Alternatively, upload or replace
the image using multipart `POST /expenses/{id}/receipt`. Metadata PATCH does
not accept receipt files. Download uses `GET /expenses/{id}/receipt` and
requires authentication. Only JPEG and PNG are accepted, and the original is
stored unchanged; it may contain embedded metadata.

For example, after setting `API_TOKEN` to a token in your shell:

```sh
curl --fail-with-body \
  -H "Accept: application/json" \
  -H "Authorization: Bearer $API_TOKEN" \
  -F "amount=12.50" \
  -F "currency=EUR" \
  -F "purchased_on=2026-11-30" \
  -F "receipt=@/path/to/receipt.jpg" \
  http://localhost:8000/api/v1/expenses
```

Omit `receipt` to submit JSON instead. Successful expense responses wrap the
expense in `data`; validation failures return `422` with `message` and an
`errors` object keyed by field name. Do not log or commit your token.

Set `RECEIPT_MAX_SIZE_MB` in `.env` to the desired maximum in MiB (1024 KiB
per MB); it defaults to 5. PHP's `upload_max_filesize` and `post_max_size`
and any web-server request limits must also allow the configured size.

Receipt removal is recorded in the database before the file is deleted. If
storage deletion fails, the request returns an error, but the expense change
may already have committed; run `php artisan receipts:cleanup` to retry
pending deletions and inspect logs for errors. Configure a scheduled cleanup
and monitor failures in production. A simultaneous database failure and
failure to discard a newly uploaded file is logged and requires operator
cleanup. Back up the database and receipt storage together.

## Inventory API

Inventory uses the same bearer authentication but is independent of expenses,
categories, contexts, and receipts. Routes are prefixed with `/api/v1`:

| Method | Route | Result |
| --- | --- | --- |
| GET, POST | `/inventory/items` | List or create items. |
| GET, PATCH, DELETE | `/inventory/items/{id}` | View, edit, or delete an item. |

Create an item with JSON such as:

```json
{
  "name": "Camera",
  "description": "Mirrorless camera",
  "location": "Office"
}
```

`name` is required. Items also support quantity, per-unit purchase price and
current value with separate currencies, purchase and warranty dates, condition,
brand, model, serial number, notes, description, and free-text location.
Quantity defaults to 1; other details are optional. PATCH accepts a subset of
fields; optional values can be cleared with `null`. Prices and their
currencies must both be set or both be null. See the
[Flutter API guide](docs/flutter-api-guide.md#personal-inventory) for field
limits and examples. Lists use `page`, 15 items per page, sorted by descending
ID, with `links` and `meta`.

Creation returns `201`, deletion `204`, validation errors `422`, missing or
invalid authentication `401`, and missing or other users' items `404`.
Run `php artisan migrate` on existing installations to create the inventory
table. Photos and links to expenses are not supported.

### Moving inventory

In the portal's inventory list, select **Move** to choose a quantity and a
destination. A full move changes the existing item's location; a partial move
reduces its quantity and creates a separate item at the destination with the
same details, including any serial number and per-unit prices. Items are not
automatically merged. Leave the destination empty to mark it unassigned.
Review the copied details if individual units differ.

The **Move history** page records each move and location changes made through
item editing, including the quantity after an edit. History remains available
when items are deleted, but it is not a complete audit of quantity or other
edits. Earlier changes made before this feature cannot be reconstructed.
Locations remain free text. Run `php artisan migrate` on existing installations
to create the move history table. See the [Flutter guide](docs/flutter-api-guide.md#moving-inventory)
for the mobile endpoints and response format.

The inventory movement report is available from the portal, inventory list,
and move history. It filters recorded movements by inclusive dates, exact item
name and origin/destination snapshots, unassigned locations, and method.
The report includes movement counts and units moved across events; moving the
same units twice counts twice. It is not a current stock or valuation report.
HTML and PDF are available in the portal, and authenticated API clients can
request JSON and PDF. Reports load the complete matching period into memory;
use narrower ranges for large histories and protect downloaded reports.

## Side income

The independent side-income ledger records expected and received checks, cash,
gift cards, transfers, and other amounts. It does not determine whether an
entry is taxable or calculate taxes. For the API contract, see the
[Flutter integration guide](docs/flutter-api-guide.md#side-income).

Run `php artisan migrate` after updating. Visit `/side-incomes` for a simple
browser table with add, edit, delete, and filters. Sign in with an existing
account; account registration currently uses `POST /api/v1/register`. The
browser uses a session separate from mobile bearer tokens. Date filters apply
to receipt dates and therefore exclude expected entries.

Evidence links are HTTPS references only; the application does not access
email or store attachments. Links and notes may contain sensitive personal
information: use HTTPS and protect backups and access. Avoid storing gift-card
redemption codes or secrets.

## User portal and reports

After running `composer install`, sign in at `/login` and open `/portal`.
The portal provides browser management for expenses, expense categories and
contexts, inventory items, and side-income entries. Expenses can be filtered
by category, context, and inclusive purchase dates. Attach, download, replace,
or remove an original JPEG or PNG receipt when managing an expense; the same
size limit and private storage rules described above apply. Inventory remains
independent of expenses and has no photos.

The received-income report defaults to January 1 through today in the server's configured
timezone; both dates are editable and inclusive. It lists all received entries
in the period and totals each currency separately. Expected entries are not
included, and amounts are not converted between currencies.

Download a server-generated PDF from the report page. Authenticated Flutter
clients can request JSON or PDF using the report endpoints in the
[integration guide](docs/flutter-api-guide.md#received-side-income-report).
Reports are not tax advice and do not determine taxable income or tax year.
PDFs and JSON can contain sensitive notes and evidence links; store and share
them carefully. These reports load the full matching period into memory, so
use a narrower date range for large datasets.

The expense report uses the same default and inclusive date range, listing all
matching expenses with totals by currency and separate breakdowns by category
and context. Expenses without a category or context appear as unassigned.
Grouping names reflect their current names. Currencies are not converted.
The portal offers HTML and PDF; authenticated API clients can request JSON
or PDF as described in the [Flutter guide](docs/flutter-api-guide.md#expense-report).
Reports include potentially sensitive notes and load the full matching period
into memory; protect downloads and use narrower date ranges for large datasets.

## Production prerequisites

This application has not been configured or verified for a particular hosting
provider. Before deploying:

- Set `APP_ENV=production` and `APP_DEBUG=false`, use HTTPS, and configure
  `APP_URL` for the public origin. Generate an application key once, store it
  securely, and preserve it across deploys. Never commit `.env` or secrets.
- Configure and migrate a persistent production database. Protect and back up
  both the database and `storage/app/receipts`; test restoration of both
  together. The `receipts` disk is currently a private **local** disk and is
  not selected by `FILESYSTEM_DISK`: its volume must persist across deploys
  and be accessible to every application instance and cleanup process.
- Make only `public/` web-accessible; do not serve receipt storage directly.
  Configure PHP and the reverse proxy for the chosen receipt upload size.
- Schedule `php artisan receipts:cleanup` using your process scheduler and
  alert on failures. A nonzero exit indicates cleanup failed; inspect logs and
  retry. Set up log monitoring and protect logs from unauthorized access.
- Use a persistent shared cache if multiple instances need consistent
  authentication rate limiting; configure trusted proxies correctly so the
  per-IP limiter sees the real client IP. Restrict CORS to intended web origins
  if a browser client is added.
- Password recovery, email verification, account deletion, and data export
  are not implemented. Assess and implement these before public launch.
