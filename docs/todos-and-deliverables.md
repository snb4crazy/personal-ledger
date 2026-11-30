# Todos and deliverables

**Status:** Planning only. None of these tasks has been implemented. The first
implementation target is the Laravel backend; Flutter is a separate later
deliverable. See the [product and API plan](product-and-api-plan.md) for the
proposed rules and endpoints.

## 1. Settle the smallest useful scope

- [ ] Decide which expense details are essential for personal use beyond
  amount, currency, date, optional category, and optional note.
- [ ] Confirm how to group expenses by home, work, travel, or business. A
  possible starting point is one optional, user-defined **context** per
  expense, alongside its category: category says what was purchased; context
  says which part of life it belongs to.
- [ ] Decide whether an expense can belong to multiple contexts, whether
  specific trips or businesses need their own records, and how to handle
  deleting a context that is in use. Avoid building a broader entity model
  until the intended use is clear.
- [ ] Choose initial currencies, receipt size limit, deployment target, and
  private storage. Confirm whether password recovery or email verification
  is needed in the first release.

**Deliverable:** Agreed MVP data fields, grouping rules, and scope. The context
model and its routes in the product plan remain proposals until confirmed.

## 2. Establish the backend

- [ ] Create a Laravel project using a supported release and compatible PHP.
- [ ] Configure the database, private receipt storage, environment examples,
  migrations, and automated test environment.
- [ ] Implement versioned JSON API conventions, authentication with Sanctum,
  and ownership checks.
- [ ] Document local setup, configuration, migration, and test commands.

**Deliverable:** A runnable Laravel API with account registration, login,
logout, current-user endpoint, and authentication and isolation tests.

## 3. Build the expense workflow

- [ ] Implement user-owned categories and the agreed context/grouping model.
- [ ] Implement expense creation, viewing, editing, and deletion, including
  validated money, currency, date, and optional fields.
- [ ] Add paginated expense listing with category and date filters, plus
  grouping filters if the context model is included.
- [ ] Cover validation, ownership, CRUD, filtering, and deletion rules with
  automated tests.

**Deliverable:** A tested API that can record and retrieve a user's expenses
and organize them according to the agreed model.

## 4. Add optional receipt attachments

- [ ] Accept an optional JPEG or PNG receipt and store the original privately;
  validate type and size without resizing, thumbnails, OCR, or other image
  processing.
- [ ] Allow the owner to download, replace, and remove an attachment, and
  clean up stored files when an expense is deleted.
- [ ] Test ownership, invalid uploads, storage cleanup, and failure handling.

**Deliverable:** Receipt attachment endpoints and tests. Expenses remain
usable without a receipt. Original images may contain embedded metadata.

## 5. Prepare the backend for a client

- [ ] Document endpoint payloads, response and error formats, authentication,
  pagination, and examples, including multipart uploads.
- [ ] Run the relevant automated tests and verify the setup instructions on a
  clean environment.
- [ ] Document production prerequisites, including HTTPS, backups, secrets,
  and private storage; address account recovery, verification, deletion, and
  export before public launch.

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

## 7. Later: personal inventory

- [ ] Define a minimal inventory item and whether it needs a location or photo.
- [ ] Decide how items relate to purchases and receipts; preserve the ability
  to track an item without an expense.
- [ ] Plan and implement inventory only after the expense workflow is useful.

**Deliverable:** A separately scoped inventory feature; its API and data
model are not required for the expense MVP.

## Explicitly out of scope for the expense MVP

Image processing, OCR, automatic receipt parsing, offline sync, budgets,
reports, multi-user sharing, and inventory management. Keep the design open
to later extensions without building these features now.
