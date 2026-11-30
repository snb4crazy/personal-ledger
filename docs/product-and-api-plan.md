# Receipt & Expense Tracker: product and API plan

**Status:** Proposal, not implemented. Details below are recommendations to
confirm before implementation.

## Direction

Start with a small, reliable personal expense tracker: photograph a receipt,
enter an amount, and save it. Adding personal inventory later is a natural
extension, particularly for purchases that create items someone wants to
track. Keep expenses and inventory items as separate concepts: not every
expense buys a durable item, and not every inventory item has a known expense.

Build a versioned Laravel JSON API for a future Flutter client. Stage 1 is the
backend only; the mobile flow below describes the client the API must support.
See [todos and deliverables](todos-and-deliverables.md) for the proposed work
sequence and decisions to confirm.

## Stage 1: MVP

### User experience

1. Register or sign in.
2. Take a receipt photo or choose an existing image. A receipt is optional,
   so an expense can also be saved without one.
3. Enter an amount and currency, choose a purchase date, and optionally select
   an expense category and add a short note. A proposed optional context would
   also distinguish home, work, travel, or business expenses.
4. Save the expense; later, view, edit, or delete it.

The client supplies the purchase date as a calendar date, not a timestamp, so
travel and time zones do not silently change the date. Offline sync, automatic
receipt recognition, budgets, reports, and shared accounts are out of scope.

### Data

| Entity | MVP fields and rules |
| --- | --- |
| User | Name, email, password; owns their categories and expenses. |
| Expense category | Owner, name, timestamps. Names are unique per owner. Categories are for expenses, not a shared inventory taxonomy. |
| Expense context (proposed) | Owner, name, timestamps; a simple user-defined label such as Home or Travel. |
| Expense | Owner, optional category, proposed optional context, amount, currency, purchase date, optional note, optional receipt image reference, timestamps. |

Category describes what the expense is for, while context describes the part
of life it belongs to. One optional context per expense is a starting proposal,
not a committed model for businesses, trips, projects, or shared accounts.

- Store money as a fixed-precision decimal, never a floating-point number.
  The proposed MVP supports positive amounts from `0.01` to `9999999999.99`,
  with at most two decimal places. Send and return amounts as decimal strings.
- Use an explicit allowlist of supported three-letter currency codes whose
  minor unit is two decimal places; decide the initial list before coding.
  Do not combine amounts in different currencies in a total.
- A category on an expense must belong to the same user. Deleting a category
  that is still in use returns a conflict; the user can first reassign or
  uncategorize its expenses.
- Store at most one receipt image per expense in private storage. Support JPEG
  and PNG, with a proposed maximum of 10 MB per image; validate the actual
  file type and size on the server. Store the original without resizing,
  thumbnails, OCR, or metadata processing. Do not return storage paths or
  public URLs.
- Deleting or replacing a receipt, or deleting its expense, must also clean up
  the old stored image. Coordinate file and database operations so failures
  are surfaced and do not leave a successful response with inconsistent data.

### Proposed API

Prefix routes with `/api/v1`. Use Laravel Sanctum bearer tokens for the mobile
client; every resource route requires authentication and is scoped to the
authenticated owner. A request for another user's resource returns `404`.
Serve all production traffic over HTTPS.

| Method | Route | Purpose |
| --- | --- | --- |
| POST | `/register` | Create an account and issue a token. |
| POST | `/login` | Authenticate and issue a token. |
| POST | `/logout` | Revoke the current token. |
| GET | `/me` | Return the authenticated user. |
| GET, POST | `/categories` | List or create the user's expense categories. |
| GET, PATCH, DELETE | `/categories/{id}` | View, rename, or delete an unused category. |
| GET, POST | `/contexts` | Proposed: list or create the user's contexts. |
| GET, PATCH, DELETE | `/contexts/{id}` | Proposed: view, rename, or delete an unused context. |
| GET, POST | `/expenses` | List or create the user's expenses. |
| GET, PATCH, DELETE | `/expenses/{id}` | View, update, or delete an expense. |
| GET, POST, DELETE | `/expenses/{id}/receipt` | Download, replace, or remove the receipt image. |

`POST /expenses` accepts multipart form data, including an optional `receipt`
file; `PATCH /expenses/{id}` accepts JSON metadata. Receipt replacement uses a
multipart `POST` with a `receipt` file. The receipt download returns the image
bytes and an appropriate content type, after authentication and ownership
checks; it returns `404` when no image exists.

Expense input and output use `amount` as a string, `currency` as an uppercase
code, `purchased_on` as `YYYY-MM-DD`, `category_id` as an ID or `null`, and
`note` as a string or `null`. Output also includes `id`, `has_receipt`,
`created_at`, and `updated_at`. Server-side validation enforces these rules;
the client must not be trusted to enforce them.

List expenses with pagination, newest purchase date first and ID as a stable
tie-breaker. Support optional category and inclusive purchase-date filters.
Use consistent JSON resource and pagination envelopes, `201` for creation,
`204` for successful deletion, `401` for missing or invalid authentication,
`404` for inaccessible or missing resources, `409` for a category in use,
and `422` with field errors for validation failures.

### Security and operational baseline

- Hash passwords with Laravel's built-in facilities, validate all inputs, and
  rate-limit authentication endpoints. Never log passwords, tokens, or receipt
  contents. Keep credentials and app keys out of source control.
- Configure private file storage and a production database through the
  environment. Document setup, migrations, storage, and test commands when
  the Laravel project is created.
- Choose a Laravel release that is actively supported at implementation time
  and compatible PHP and dependencies. Document the chosen versions.
- Password recovery, email verification, account deletion, and data export
  are not part of this MVP. They should be addressed before a public launch.

### Acceptance criteria

- A user can register, sign in, and sign out; a revoked token cannot access
  protected endpoints.
- A user can create, list, rename, and delete their own unused categories.
  A category in use cannot be deleted.
- A user can create, list, view, edit, and delete their own expenses, with or
  without a receipt; receipt images can be viewed, replaced, and removed.
- One user cannot access or change another user's expenses, categories, or
  receipts, or assign another user's category.
- Invalid amounts, currencies, dates, and images produce actionable validation
  errors. Money round-trips exactly, and receipt cleanup is verified.
- Automated feature tests cover authentication, ownership, validation, CRUD,
  pagination and filters, receipt storage, and failure cases. Tests use an
  isolated database and fake private storage.

## Stage 2: Personal Inventory Tracker

Add inventory only after the expense flow is stable. A first inventory item
could have an owner, name, optional description, optional location, optional
photo, and timestamps. Inventory categories and locations should be separate
from expense categories unless a later product decision establishes a shared
taxonomy.

An item may optionally link to one or more expenses, and an expense may relate
to multiple items. A separately modeled association can support both cases
without treating a receipt or an expense as the item itself. Decide whether
to track allocated purchase prices, warranties, serial numbers, or quantities
when defining stage 2; none are required in the stage 1 schema.

Proposed future capabilities include searching inventory, tracking item
locations, and attaching purchase evidence. Warranty reminders, valuation,
insurance exports, barcode scanning, and multi-user sharing can be evaluated
later rather than being built into the MVP.

## Decisions to confirm before implementation

- Initial supported currencies and the default currency in the mobile client.
- Whether a single optional context is enough for home, work, travel, and
  business, and what should happen when a context is deleted.
- Whether accounts need password recovery or email verification in the first
  release, rather than only before public launch.
- Receipt size limit; original images may contain embedded metadata.
- The target deployment environment and private storage provider.
