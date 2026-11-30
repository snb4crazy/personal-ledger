# Todos and deliverables

**Status:** The Laravel expense and inventory APIs are implemented.
Flutter remains to be built. See the
[product and API plan](product-and-api-plan.md) for rules and endpoints.

## 1. Settle the smallest useful scope

- [ ] Decide which expense details are essential for personal use beyond
  amount, currency, date, optional category, and optional note.
- [x] Confirm how to group expenses by home, work, travel, or business. Use
  one optional, user-defined **context** per
  expense, alongside its category: category says what was purchased; context
  says which part of life it belongs to.
- [x] Use one optional context per expense and block deleting a context in use.
  Avoid dedicated trip or business models until the intended use is clear.
- [x] Choose the initial currencies and configurable receipt size limit.
- [ ] Choose a deployment target and production private storage. Confirm
  whether password recovery or email verification is needed in the first release.

**Deliverable:** MVP fields, currencies, and grouping rules agreed; deployment
and public-launch decisions remain open.

## 2. Establish the backend

- [x] Create a Laravel project using a supported release and compatible PHP.
- [x] Configure the database, private receipt storage, environment examples,
  migrations, and automated test environment.
- [x] Implement versioned JSON API conventions, authentication with Sanctum,
  and ownership checks.
- [x] Document local setup, configuration, migration, and test commands.

**Deliverable:** A runnable Laravel API with account registration, login,
logout, current-user endpoint, and authentication and isolation tests.

## 3. Build the expense workflow

- [x] Implement user-owned categories and the agreed context/grouping model.
- [x] Implement expense creation, viewing, editing, and deletion, including
  validated money, currency, date, and optional fields.
- [x] Add paginated expense listing with category and date filters, plus
  grouping filters if the context model is included.
- [x] Cover validation, ownership, CRUD, filtering, and deletion rules with
  automated tests.

**Deliverable:** A tested API that can record and retrieve a user's expenses
and organize them according to the agreed model.

## 4. Add optional receipt attachments

- [x] Accept an optional JPEG or PNG receipt and store the original privately;
  validate type and size without resizing, thumbnails, OCR, or other image
  processing.
- [x] Allow the owner to download, replace, and remove an attachment, and
  clean up stored files when an expense is deleted.
- [x] Test ownership, invalid uploads, storage cleanup, and failure handling.

**Deliverable:** Receipt attachment endpoints and tests. Expenses remain
usable without a receipt. Original images may contain embedded metadata.

## 5. Prepare the backend for a client

- [x] Document endpoint payloads, response and error formats, authentication,
  pagination, and examples, including multipart uploads.
- [x] Run the relevant automated tests and verify the setup instructions on a
  clean environment.
- [x] Document production prerequisites, including HTTPS, backups, secrets,
  and private storage.
- [ ] Address account recovery, verification, deletion, and export before
  public launch.

**Deliverable:** An integration-ready backend and API documentation for the
future Flutter app. Public launch readiness is a separate milestone.

## 6. Future Flutter app

- [ ] Build sign-in and expense entry with amount, date, category, agreed
  grouping, and optional original photo.
- [ ] Add expense list, detail, editing, deletion, and useful error feedback.
- [ ] Test the core flow on target devices against the API.

**Deliverable:** A usable personal mobile expense tracker. Device support,
offline behavior, and release distribution can be decided when this work
starts.

## 7. Personal inventory

The inventory backend is separate from expense tracking. Its scope and
remaining work are in [inventory todos and deliverables](inventory-deliverables.md).

## 8. Side income and reporting

- [x] Record expected and received side-income entries independently of
  expenses and inventory.
- [x] Provide a browser portal and a received-income report with configurable
  inclusive dates, entries, and totals by currency.
- [x] Expose the report as HTML and PDF in the portal and JSON and PDF through
  authenticated API routes.
- [x] Provide expense reports with date ranges, per-currency totals, category
  and context breakdowns, and HTML, PDF, and JSON output.
- [ ] Consider monthly income and inventory-value
  reports as separate future features; inventory values need careful handling
  of quantity and currency.

## 9. Expense and inventory browser portal

- [x] Provide expense management with category, context, date filters, and
  original receipt upload, download, replacement, and removal.
- [x] Provide category and context management and independent inventory
  management using the existing browser login.

**Deliverable:** Basic authenticated browser workflows alongside side income.

## Explicitly out of scope for the expense MVP

Image processing, OCR, automatic receipt parsing, offline sync, budgets,
reports, multi-user sharing, and inventory management. Keep the design open
to later extensions without building these features now.
