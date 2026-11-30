# Flutter integration guide

This guide describes the **implemented** Laravel API for a future Flutter
client. It is not a specification for features that have yet to be built.
Inventory and expenses share authentication, but otherwise have independent
data and workflows.

## Connecting to Laravel

Follow the [local setup instructions](../README.md#local-setup), including
`php artisan migrate`. API paths below are relative to `/api/v1`; for example,
the local registration URL is `http://localhost:8000/api/v1/register`.
Configure the API base URL per build environment rather than hard-coding it.

- On the Android emulator, the host computer's loopback address is typically
  `10.0.2.2`, so use `http://10.0.2.2:8000/api/v1`.
- On an iOS simulator running on the same Mac, `http://localhost:8000/api/v1`
  can reach the host.
- On a physical device, use a reachable host address, not `localhost`. The
  development server must listen on a network interface accessible to the
  device (for example, `php artisan serve --host=0.0.0.0`), and the network
  and firewall must permit the connection. Binding to all interfaces exposes
  the development server to the network; use a trusted network only.

Plain HTTP is for local development only and may need platform-specific
network-security configuration. Do not disable transport security globally.
Use HTTPS in production; the built-in Laravel server is not for production.

Send `Accept: application/json` for API calls, including uploads and downloads
so error responses are JSON. For JSON request bodies, also send
`Content-Type: application/json`. Use `multipart/form-data` for file uploads;
let the HTTP client generate the boundary rather than setting it manually.
Responses are JSON except for receipt downloads and successful `204` responses,
which have no body.

## Authentication

All routes except registration and login require the token returned by one of
those endpoints, sent in the `Authorization` header using the `Bearer` scheme.
Store it in platform-secure storage, not preferences or logs. Each login
creates a new device token; logout revokes only the token used for that request.
There is no refresh-token endpoint.

| Method and path | Request | Success |
| --- | --- | --- |
| `POST /register` | JSON: `name`, `email`, `password`, `device_name` | `201` with `user`, `token`, `token_type` |
| `POST /login` | JSON: `email`, `password`, `device_name` | `200` with `user`, `token`, `token_type` |
| `GET /me` | Bearer token | `200` with `user` |
| `POST /logout` | Bearer token | `204`, no body |

`name` and `device_name` are required strings up to 255 characters. `email`
must be a valid email address up to 255 characters and is trimmed and
lowercased by the server; registration requires it to be unique. Registration
requires a password of at least 8 characters and at most 72 bytes, without
null bytes. Login also rejects passwords longer than 72 bytes or containing
null bytes. `device_name` is a client-provided label such as `Android phone`.

Example registration request:

```json
{
  "name": "Alex",
  "email": "alex@example.com",
  "password": "example-password",
  "device_name": "Android phone"
}
```

Registration and login return an object shaped like:

```json
{
  "user": {
    "id": 1,
    "name": "Alex",
    "email": "alex@example.com",
    "email_verified_at": null,
    "created_at": "2026-11-30T12:00:00.000000Z",
    "updated_at": "2026-11-30T12:00:00.000000Z"
  },
  "token": "<issued-token>",
  "token_type": "Bearer"
}
```

`GET /me` returns `{"user": { ... }}` with the same user fields, not a token.
Invalid login credentials return `422` with an `email` field error.
Registration and login share a limit of 10 requests per minute per IP; an
exceeded limit returns `429`. Logout should clear the locally stored token
after a successful response. If a token is rejected with `401`, the client
should clear it and return to sign-in. Account recovery and email verification
are not implemented.

## Common conventions and errors

IDs are integers. Timestamps are ISO 8601 strings; `purchased_on` is a
calendar date, not a timestamp. Expense and inventory objects are returned as
`{"data": { ... }}`. Their list endpoints return a `data` array plus `links`
and `meta` pagination objects. Group lists return `{"data": [ ... ]}` without
pagination. Auth responses use the distinct format above.

| Status | Meaning and suggested client handling |
| --- | --- |
| `200` | Successful read or update. |
| `201` | Created; parse the returned resource. |
| `204` | Successful deletion or logout; do not parse a body. |
| `401` | Missing, invalid, or revoked token. |
| `404` | Resource is absent or not owned by the authenticated user; missing receipts also return `404`. |
| `409` | A category or context is in use and cannot be deleted. |
| `422` | Validation failure; show field errors where possible. |
| `429` | Rate limit exceeded; respect `Retry-After` if provided. |
| `5xx` | Server or storage failure; display an error and avoid assuming the operation was rolled back. |

A validation error looks like the following; message text may vary:

```json
{
  "message": "The amount field is required.",
  "errors": {
    "amount": ["The amount field is required."]
  }
}
```

For `409` on a category or context in use, the body contains a `message`.
Network failures, server errors, and oversized requests rejected by the web
server or PHP may not have Laravel's validation-error shape. Handle them
separately. Do not expose raw server errors to users.

For paginated lists, `meta` includes `current_page`, `last_page`, `per_page`,
and `total`; `links` includes `first`, `last`, `prev`, and `next`. The page
size is fixed at 15. Use a positive integer `page` query parameter; do not
assume returned absolute pagination URLs are usable from a mobile device,
since their host depends on server configuration.

## Expense categories and contexts

Categories describe what an expense is for; contexts identify a part of life,
such as Home, Work, or Travel. Both are user-owned and independent. An expense
may have at most one of each. In the table, substitute **either** `categories`
or `contexts` for `{group}`; these are two separate sets of routes.

| Method and path | Request and behavior | Success |
| --- | --- | --- |
| `GET /{group}` | List the user's records, ordered by name. | `200` with `data` array |
| `POST /{group}` | JSON `{"name":"Home"}`. | `201` with `data` object |
| `GET /{group}/{id}` | View one owned record. | `200` with `data` object |
| `PATCH /{group}/{id}` | JSON `{"name":"New name"}`; name is required. | `200` with `data` object |
| `DELETE /{group}/{id}` | Delete an unused record. | `204`, no body |

Name must be a nonempty string of at most 255 characters and unique for that
user within that group. A category and a context can have the same name.
An in-use record cannot be deleted: first edit the associated expenses to
remove or replace its ID. A returned group object contains `id`, `user_id`,
`name`, `created_at`, and `updated_at`.

## Expenses

| Method and path | Request and behavior | Success |
| --- | --- | --- |
| `GET /expenses` | List owned expenses; filters below are optional. | `200`, paginated `data` array |
| `POST /expenses` | Create from JSON, or multipart with an optional receipt. | `201` with `data` object |
| `GET /expenses/{id}` | Read an owned expense. | `200` with `data` object |
| `PATCH /expenses/{id}` | Send a JSON object with fields to change. Receipt is not accepted here. | `200` with `data` object |
| `DELETE /expenses/{id}` | Delete an expense and its receipt, if present. | `204`, no body |

Create accepts these fields. PATCH accepts a subset; omitting a field leaves
it unchanged, while `null` clears an optional field.

| Field | Type and rules |
| --- | --- |
| `amount` | Required on create; string, exactly two decimal places, `0.01`–`9999999999.99`. No sign or leading zeroes except `0.xx`. |
| `currency` | Required on create; uppercase `EUR`, `USD`, `GBP`, `UAH`, or `PLN`. |
| `purchased_on` | Required on create; valid date in `YYYY-MM-DD` form. |
| `category_id` | Optional integer ID or `null`; must belong to the user. |
| `context_id` | Optional integer ID or `null`; must belong to the user. |
| `note` | Optional string up to 10,000 characters or `null`. |
| `receipt` | Optional JPEG or PNG file on multipart creation only. |

Represent amounts in the client as decimal strings or integer minor units;
avoid binary floating-point conversions. Do not mix currencies in totals.

Example response:

```json
{
  "data": {
    "id": 42,
    "category_id": 1,
    "context_id": null,
    "amount": "12.50",
    "currency": "EUR",
    "purchased_on": "2026-11-30",
    "note": "Groceries",
    "has_receipt": false,
    "created_at": "2026-11-30T12:00:00.000000Z",
    "updated_at": "2026-11-30T12:00:00.000000Z"
  }
}
```

`GET /expenses` accepts `page`, `category_id`, `context_id`, `from`, and
`to`. IDs and page must be positive integers. Dates use `YYYY-MM-DD`, are
inclusive, and `to` must not precede `from` when both are supplied. Filters
are combined; results are sorted by purchase date descending, then ID
descending. Example: `/expenses?context_id=1&from=2026-11-01&to=2026-11-30&page=1`.

## Receipt attachments

| Method and path | Request and behavior | Success |
| --- | --- | --- |
| `GET /expenses/{id}/receipt` | Authenticated download of the original bytes. | `200` image bytes |
| `POST /expenses/{id}/receipt` | Multipart field `receipt`; adds or replaces the image. | `200` with updated expense in `data` |
| `DELETE /expenses/{id}/receipt` | Remove the image; `404` if no image exists. | `204`, no body |

Only one image can be attached per expense. JPEG and PNG are accepted, with
server-side file-type validation and a configurable size limit, defaulting to
5 MiB. Server or proxy upload limits may be lower. Images are stored unchanged:
no resizing, thumbnails, OCR, or metadata removal is performed, so photos can
contain embedded location or other metadata. The API does not expose a public
image URL; send the bearer token to download the bytes.

To create an expense with a photo, send the expense fields as multipart form
fields and the file under `receipt`; omit optional fields that are not set.
Let the multipart library encode file contents and boundary. For example:

```sh
curl --fail-with-body \
  -H 'Accept: application/json' \
  -H "Authorization: Bearer $API_TOKEN" \
  -F 'amount=12.50' \
  -F 'currency=EUR' \
  -F 'purchased_on=2026-11-30' \
  -F 'receipt=@/path/to/receipt.jpg' \
  http://localhost:8000/api/v1/expenses
```

The server can return an error after a receipt replacement or deletion, or an
expense deletion, has already committed its database change but file cleanup
has failed. Re-fetch the expense or list before offering a retry; do not assume
an error means nothing changed. The operator can retry pending cleanup as
described in the [README](../README.md#expense-api).

## Personal inventory

Inventory items have no relationship to expenses, receipts, expense categories,
or contexts. There are no inventory photos or expense links.

| Method and path | Request and behavior | Success |
| --- | --- | --- |
| `GET /inventory/items` | List the user's items; optional positive integer `page`. | `200`, paginated `data` array |
| `POST /inventory/items` | Create from JSON. | `201` with `data` object |
| `GET /inventory/items/{id}` | Read an owned item. | `200` with `data` object |
| `PATCH /inventory/items/{id}` | Update a subset of fields. | `200` with `data` object |
| `DELETE /inventory/items/{id}` | Delete an item. | `204`, no body |

Create requires `name`; every other field is optional. PATCH leaves omitted
fields unchanged and can clear nullable fields with `null`. Items are ordered
by descending ID, 15 per page.

| Field | Type and rules |
| --- | --- |
| `name` | Required nonempty string, maximum 255 characters. |
| `quantity` | Integer from 1 to 2147483647; defaults to 1, including for existing items. Cannot be null. |
| `purchase_price` | Nullable per-unit price as a string from `0.00` to `9999999999.99` with exactly two decimal places. |
| `purchase_currency` | Nullable currency for purchase price: `EUR`, `USD`, `GBP`, `UAH`, or `PLN`. |
| `current_value` | Nullable per-unit current value, same format and range as purchase price. |
| `current_value_currency` | Nullable currency for current value, same allowed codes. |
| `purchased_on`, `warranty_expires_on` | Nullable calendar dates in `YYYY-MM-DD` form. |
| `description`, `notes` | Nullable strings, maximum 10,000 characters. |
| `location`, `condition`, `brand`, `model`, `serial_number` | Nullable strings, maximum 255 characters; location and condition are free text. |

Each price and its associated currency must either both be set or both be
null, including after a PATCH. When an existing pair is set, either value can
be updated alone; clear both together. Purchase and current-value currencies
can differ. Prices use integer minor units on the server and decimal strings
over the API; do not use floating-point arithmetic for totals. A quantity
represents identical units; the API does not enforce serial-number uniqueness.

Example creation request:

```json
{"name":"Camera","description":"Mirrorless camera","quantity":1,"purchase_price":"1200.00","purchase_currency":"EUR","current_value":"850.00","current_value_currency":"EUR","location":"Office"}
```

Example response:

```json
{
  "data": {
    "id": 5,
    "name": "Camera",
    "description": "Mirrorless camera",
    "location": "Office",
    "quantity": 1,
    "purchase_price": "1200.00",
    "purchase_currency": "EUR",
    "current_value": "850.00",
    "current_value_currency": "EUR",
    "purchased_on": null,
    "condition": null,
    "brand": null,
    "model": null,
    "serial_number": null,
    "warranty_expires_on": null,
    "notes": null,
    "created_at": "2026-11-30T12:00:00.000000Z",
    "updated_at": "2026-11-30T12:00:00.000000Z"
  }
}
```

## Moving inventory

| Method and path | Request and behavior | Success |
| --- | --- | --- |
| `POST /inventory/items/{id}/moves` | Move all or part of an owned item. | `201` with `data` object |
| `GET /inventory/moves` | List the user's movement history; optional positive integer `page`. | `200`, paginated `data` array |

For example:

```json
{"quantity":2,"to_location":"Home"}
```

`quantity` is required and must be an integer from 1 through the item's
current quantity. `to_location` must be present: it is a string up to 255
characters or `null` for unassigned, and must differ from the current
location. Invalid requests return `422`, and another user's item returns
`404`. Both endpoints require bearer authentication.

The response contains the movement and both resulting item snapshots:

```json
{
  "data": {
    "move": {
      "id": 9,
      "source_item_id": 5,
      "destination_item_id": 6,
      "item_name": "Books",
      "quantity": 2,
      "from_location": "Office",
      "to_location": "Home",
      "method": "move",
      "created_at": "2026-12-01T12:00:00.000000Z"
    },
    "source_item": {"id": 5, "quantity": 3},
    "destination_item": {"id": 6, "quantity": 2}
  }
}
```

The example omits the other item fields; both item snapshots have the full
shape of an inventory item. A full move keeps the same item ID and quantity
in both snapshots. A partial move decreases the source quantity and creates a
new destination item, copying all details including serial number and per-unit
prices. Records are not merged, even if a matching destination already exists.
After a move, refresh the inventory list; check copied details when units differ.
Do not blindly retry after an ambiguous network failure: first refresh the
item and history, since the first move may already have committed.

History is ordered by descending ID, 15 records per page, with `links` and
`meta` like other lists. It also records location changes made through item
PATCH as `method: "edit"`; the recorded quantity is the resulting quantity
if it was changed in the same update. Name and locations are snapshots;
item IDs remain in history even after an item is deleted and may no longer
be retrievable. History starts when this feature is installed and does not
track quantity-only or other edits, so it is not a complete audit trail.

## Inventory movement report

| Method and path | Success |
| --- | --- |
| `GET /reports/inventory-moves` | `200` JSON report |
| `GET /reports/inventory-moves/pdf` | `200` downloadable `application/pdf` bytes |

Both routes require bearer authentication. `from` and `to` are inclusive
recorded dates in `YYYY-MM-DD`; missing bounds default to January 1 and today
respectively, in the server's configured timezone. The range applies to when
the change was recorded, not a separately supplied move date. Invalid,
empty or reversed dates return `422`, including when the other bound defaults.

Optional filters are combined:

| Parameter | Meaning |
| --- | --- |
| `item_name` | Exact item-name snapshot at the time of movement, up to 255 characters. |
| `from_location`, `to_location` | Exact origin or destination snapshot, up to 255 characters. |
| `from_unassigned`, `to_unassigned` | Set to `1` for an unassigned origin or destination, respectively; `0` or omission means no restriction. Cannot be combined with a nonempty location on the same side. |
| `method` | `move` for the move action, or `edit` for a location change through item editing. Omit for both. |

Blank optional text and method filters are ignored. Text comparisons follow
the database's collation. Example response:

```json
{
  "from": "2026-01-01",
  "to": "2026-12-31",
  "filters": {
    "item_name": "Books",
    "from_location": null,
    "to_location": "Home",
    "from_unassigned": true,
    "to_unassigned": false,
    "method": "move"
  },
  "movement_count": 1,
  "units_moved": "2",
  "entries": [
    {
      "id": 9,
      "source_item_id": 5,
      "destination_item_id": 6,
      "item_name": "Books",
      "quantity": 2,
      "from_location": null,
      "to_location": "Home",
      "method": "move",
      "created_at": "2026-12-01T12:00:00.000000Z"
    }
  ]
}
```

Entries use the movement-history shape, ordered by recorded time then ID
ascending, and include all matches without pagination. `units_moved` is an
exact integer string summed across events; repeated moves of the same units
are counted each time, so it is neither unique units nor current stock.
History is based on snapshots and can include deleted items. Reports start
with recorded history, not earlier activity, and load all matches into
memory. Narrow large ranges and protect potentially sensitive downloads.
Responses are marked private and `no-store`. The session-authenticated portal
provides HTML and PDF with the same filters.

## Side income

Side income is a separate, user-owned ledger; it has no relationship to
expenses or inventory. It records entries for later review and does **not**
classify tax liability, determine a tax year, convert currencies, or calculate
taxes. A gift card's recorded amount is its stated value, not necessarily
taxable income. Consult applicable tax guidance when using these records.

| Method and path | Request and behavior | Success |
| --- | --- | --- |
| `GET /side-incomes` | List owned entries; optional filters below. | `200`, paginated `data` array |
| `POST /side-incomes` | Create an entry from JSON. | `201` with `data` object |
| `GET /side-incomes/{id}` | View an owned entry. | `200` with `data` object |
| `PATCH /side-incomes/{id}` | Update a subset of fields in JSON. | `200` with `data` object |
| `DELETE /side-incomes/{id}` | Delete an entry. | `204`, no body |

| Field | Type and rules |
| --- | --- |
| `amount` | Required on creation; decimal string from `0.01` to `9999999999.99`, exactly two decimal places. |
| `currency` | Required on creation: `EUR`, `USD`, `GBP`, `UAH`, or `PLN`. |
| `status` | Required on creation: `expected` or `received`. |
| `type` | Required on creation: `cash`, `check`, `gift_card`, `bank_transfer`, or `other`. |
| `received_on` | Calendar date `YYYY-MM-DD`; required for `received`, must be null or omitted for `expected`. |
| `description`, `notes` | Optional nullable strings up to 10,000 characters. |
| `institution` | Optional nullable payer or institution name, up to 255 characters. |
| `evidence_url` | Optional nullable HTTPS URL, up to 2048 characters; for example, a link to an email. |

On PATCH, omitted fields retain their values; nullable fields may be cleared
with `null`. When changing from expected to received, supply `received_on` in
the same request. When changing back to expected, clear `received_on` in the
same request. The server stores money as integer minor units; do not use
floating-point amounts or add values across currencies.

Example creation:

```json
{
  "amount": "25.00",
  "currency": "USD",
  "status": "received",
  "type": "gift_card",
  "received_on": "2026-11-30",
  "description": "Survey reward",
  "institution": "Example",
  "evidence_url": "https://mail.example.com/message/123",
  "notes": null
}
```

The `data` response includes `id`, all fields above, `created_at`, and
`updated_at`; `amount` is returned as a decimal string. Each list page holds
15 entries ordered by ID descending. `page` is a positive integer; optional
`status`, `currency`, `from`, and `to` filters are combined. Date bounds are
inclusive receipt dates (`YYYY-MM-DD`); date filters exclude expected entries
because they have no receipt date. When both dates are supplied, `to` must be
on or after `from`.

The evidence URL is a reference only: the server never fetches it or reads
email. The client should open links only after user action and use HTTPS.
Avoid putting redemption codes or credentials in entries or logs.

## Received side-income report

Both routes require a bearer token and accept optional `from` and `to` query
parameters in `YYYY-MM-DD` form. Missing `from` defaults to January 1 of the
current year; missing `to` defaults to today, both in the server's configured
timezone. Both bounds are inclusive, and `to` must be on or after `from`.
Invalid dates or ranges return `422` with field errors.

| Method and path | Success |
| --- | --- |
| `GET /reports/side-incomes` | `200` JSON report |
| `GET /reports/side-incomes/pdf` | `200` downloadable `application/pdf` bytes |

Example JSON response:

```json
{
  "from": "2026-01-01",
  "to": "2026-11-30",
  "totals": {"EUR": "12.50"},
  "entries": [
    {
      "id": 1,
      "amount": "12.50",
      "currency": "EUR",
      "status": "received",
      "type": "check",
      "received_on": "2026-01-01",
      "description": null,
      "institution": null,
      "evidence_url": null,
      "notes": null,
      "created_at": "2026-01-01T12:00:00.000000Z",
      "updated_at": "2026-01-01T12:00:00.000000Z"
    }
  ]
}
```

Only the authenticated user's **received** entries with a receipt date in
range appear, ordered by receipt date and then ID ascending. All matches are
returned, without pagination. Empty results use `entries: []` and `totals: {}`.
Totals are exact decimal strings keyed by currency; there is no conversion or
combined total. The report can contain sensitive notes and evidence links;
store and share downloaded files carefully. It does not determine tax
liability or a tax year. The browser portal at `/portal` offers the same
report as HTML and PDF using session authentication.

## Expense report

Both routes require a bearer token. Optional `from` and `to` use inclusive
purchase dates in `YYYY-MM-DD` form. Missing `from` defaults to January 1 of
the current year and missing `to` to today in the server timezone. Invalid,
empty, or reversed dates return `422`, including when one date defaults.

| Method and path | Success |
| --- | --- |
| `GET /reports/expenses` | `200` JSON report |
| `GET /reports/expenses/pdf` | `200` downloadable `application/pdf` bytes |

Example JSON response (entry fields follow the expense API):

```json
{
  "from": "2026-01-01",
  "to": "2026-11-30",
  "totals": {"EUR": "12.50"},
  "by_category": [{"id": 1, "name": "Food", "totals": {"EUR": "12.50"}}],
  "by_context": [{"id": null, "name": null, "totals": {"EUR": "12.50"}}],
  "entries": [
    {
      "id": 1,
      "category_id": 1,
      "context_id": null,
      "amount": "12.50",
      "currency": "EUR",
      "purchased_on": "2026-01-01",
      "note": null,
      "has_receipt": false,
      "created_at": "2026-01-01T12:00:00.000000Z",
      "updated_at": "2026-01-01T12:00:00.000000Z"
    }
  ]
}
```

Only the authenticated user's expenses in range appear, ordered by purchase
date and ID ascending, with all matches returned without pagination.
`totals` is an object of exact decimal strings keyed by currency; currencies
are not converted. Each breakdown is a separate array grouped by ID with
current group name and currency totals. Null ID and name represent unassigned
expenses. Both breakdowns include every expense, so they should not be added
together. Empty results use `totals: {}` and empty arrays. The response and
PDF are private and marked `no-store`; reports may contain sensitive notes.
They load the full period into memory, so use narrower ranges for large
datasets. The session-authenticated portal offers the same report as HTML
and PDF.
