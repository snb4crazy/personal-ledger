# Receipt & Expense Tracker

A Laravel 13 API for a future Flutter expense-tracking app. Authentication,
expenses, categories, contexts, and receipt attachments are implemented; the
mobile app and inventory features are not implemented yet.

- [MVP and personal inventory plan](docs/product-and-api-plan.md)
- [Todos and deliverables](docs/todos-and-deliverables.md)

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
