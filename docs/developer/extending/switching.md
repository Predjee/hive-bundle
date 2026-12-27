# Moving to another PIM or shop

> **Who is this for:** developers of a site that already runs and changes to another system, or back.
> **What you will know:** the steps for each block, what stays, and how to go back.

A new site chooses with `bin/console yiggle:hive:install`. This page is for a site with products and orders in it. Why it goes in
steps: [ADR 062](../../adr/062-move-between-blocks-in-steps.md).

```mermaid
flowchart LR
    Both["Both run,<br/>Hive comes first"] --> Some["Move a few products"]
    Some --> Fine{"Fine?"}
    Fine -->|No| Back["Move them back"] --> Both
    Fine -->|Yes| Day["The day itself:<br/>one setting"]
    Day --> Rest["The old one finishes<br/>its orders"]
    Rest --> Off["Switch it off"]
```

## Products: from this catalogue to a PIM

1. Give the products the same article numbers in both, or give them the PIM's key as `external_id` in an import. The
   [import](../../user/catalog/import-export.md) can do that for many at once.
2. Build the run of [Products from another system](products-from-elsewhere.md) and try it with a few products. Each is taken
   over: addresses, stock, prices and orders stay, and what the PIM fills in turns read-only.
3. Run it for everything, and read the refused ones.
4. Add `switchOffMissing()` last, when nothing is refused that should not be.

**Back again:** `release('Akeneo')` gives every product to the editors, as it is at that moment.

## Products: from one PIM to another

Run `release()` for the old one, then the steps above for the new one. In between, editors can change everything.

## Shop: from the bundle's to another

1. Connect the other shop with [one class](another-shop.md). Nothing changes yet, as Hive comes first for everything with a price
   here.
2. Move a few products to try it: take their price away here, and the other shop sells them.
3. On the day itself, stop selling here:

   ```yaml
   # config/packages/yiggle_hive.yaml
   yiggle_hive:
       shop:
           enabled: true
           selling: false
   ```

   The other shop's prices and buttons take the place of the bundle's. Carts say that their products are no longer for sale.
   Build the search index again, as the prices to filter on changed.
4. Handle the orders that are left under *Sales > Orders*: send, refund, withdraw, all as before. `yiggle:hive:check` counts them.
5. When none is left and the withdrawal period of the last one is over, set `shop.enabled: false`. The orders stay in the inbox of
   their form, with their invoices.

Connect its stock too, and give it the last counts first: export the products with their stock just before step 3, then empty
*In stock* with an import, so the other shop's count is used.

**Back again:** until step 5, set `selling: true`. The prices are still there.

## Shop: from another to the bundle's

Import prices and stock with the products' file, set up *Shop > Checkout* and *Shop > Delivery*, and switch `selling` on when
`yiggle:hive:check` is content. Let the other shop finish its own orders.

## CRM

Implement `PeopleInterface` ([Contacts in another CRM](people-elsewhere.md)). Submissions stay linked by the id of the contact, so bring the
people over first with their address, then empty `hive_crm_contact_links` and run `yiggle:hive:link-contacts`: it finds everybody again by
address, in the new CRM.
