# Personal inventory: todos and deliverables

Inventory is a separate feature sharing only user accounts and authentication
with expense tracking. No expenses, receipts, expense categories, or contexts
are required or linked to an item.

## Backend MVP

- [x] Define items with a required name, quantity, optional descriptions,
  location, per-unit purchase price and current value with separate
  currencies, purchase and warranty dates, condition, brand, model, serial
  number, and notes, without photos.
- [x] Create a dedicated inventory table and authenticated API for creating,
  listing, viewing, editing, and deleting items.
- [x] Scope every item to its owner, validate input, and paginate lists.
- [x] Test CRUD, validation, authentication, user isolation, pagination, and
  independent expense and inventory lifecycles.
- [x] Document the API and migration instructions.

**Deliverable:** A standalone inventory backend accessible through the existing
authenticated API.

## Browser portal

- [x] Provide a paginated item list and forms to create, view, edit, and delete
  inventory items using the existing account.
- [x] Keep inventory independent from expense categories, contexts, and receipts.

**Deliverable:** Basic inventory management from the authenticated portal.

## Future mobile client

- [ ] Provide inventory item list, detail, creation, editing, and deletion.
- [ ] Test the inventory flow on target devices against the API.

**Deliverable:** A usable inventory experience in the future Flutter app.

## Deferred decisions

Search, structured locations, inventory categories, photos, and sharing are
not part of this MVP.
Any future relationship to expenses requires a separate product decision;
there is no linkage in the current data model or API.
