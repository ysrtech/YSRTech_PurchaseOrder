# YSRTech_PurchaseOrder

Purchase orders for OpenMage / Magento 1: suppliers, multi-currency orders with
landed cost, and receiving that books stock in through the inventory ledger.

## What it does

**Suppliers** — name, code, contact and address, the currency they invoice in,
lead time and payment terms. A supplier with orders against it cannot be
deleted, only made inactive.

**Purchase orders** — raised against a supplier, with lines keyed on your own
catalogue skus. Lines are added by pasting `sku, quantity, unit cost`, one per
line; skus are checked against the catalogue and unknown ones are reported and
skipped rather than failing the save. Unit cost defaults to the product's `cost`
attribute when left off.

**Two currencies, always.** Money is held both in the currency the supplier
invoices in and in the store's base currency, converted at a rate stored *on the
order*. A later move in the exchange rate cannot rewrite what an order cost.

**Landed cost.** Freight, duty, handling and other spend are recorded on the
order and spread across its lines — in proportion to line value, or evenly per
unit — giving a true landed cost per unit in both currencies. The allocated
costs always add back to the grand total exactly.

**Receiving.** Enter what actually arrived, per line. Stock is never written
directly: receiving creates an inventory receipt in `GlobalThinking_Inventory`
and lets that module's observer write the ledger entry, so a purchase order
delivery reads like any other receipt and the running balance stays correct.
Each stock item is snapshotted into `stock_backup` first. Partial deliveries
move the order to *Partly received*; receiving more than was ordered is allowed
and reported rather than blocked.

**Reporting** — a printable order to send to the supplier, an *On Order* column
in the inventory grid, and a reorder suggestion report that nets off what is
already on the way.

## Status flow

    draft → ordered → partly received → received → closed
      └──────┴─→ canceled (only while nothing has been received)

A draft can be edited freely. Placing the order locks its lines.

## Requirements

- OpenMage / Magento 1, PHP 7.4+
- `GlobalThinking_Inventory` — receiving depends on its stock receipt and
  transaction ledger. Without it the module will not run.

## Installing

Copy the `app/` tree over your Magento root, or use modman:

    modman clone https://github.com/ysrtech/ysrtech_purchaseorder

Then flush the cache. The install script creates five tables
(`ysrtech_po_supplier`, `_order`, `_item`, `_receipt`, `_receipt_item`).

Grant the new permissions under **System > Permissions > Roles** to any role not
set to *All*: purchase orders (view / create and edit / receive stock) and
suppliers (view / create and edit).

## Where it lives in the admin

**Catalog > Purchasing** — Purchase Orders, Suppliers, Reorder Suggestions.

## Notes

- Order numbers come from the orders table rather than an eav increment, so the
  module does not depend on the eav entity setup.
- The *On Order* column is added by rewriting the inventory grid block, so the
  inventory module itself is untouched.
- Receiving is not wrapped in a single database transaction: each line commits
  on its own and a line that fails is reported without holding up the rest.
