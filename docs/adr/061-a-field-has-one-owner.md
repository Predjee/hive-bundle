# ADR 061: Give every field of a product from another system one owner

## Status

Accepted (2026-12-25). Works out point 3 of [ADR 060](060-replace-whole-blocks-not-parts.md).

## Context

- A PIM such as Akeneo is where a company keeps its products, and the catalogue holds a copy of them. An editor who
  corrects a name here loses it at the next run without knowing why.
- The PIM never has everything: search engine texts, stock, prices and often a text for the website are kept on the site.
- Which part a PIM fills in differs per company and changes over time, so asking a site to configure it is asking for a
  list that is wrong within a month.

## Decision

1. **`ProductSyncInterface` is the one way in.** A bridge hands over products in its own keys and codes. The catalogue finds
   them, checks them against its rules, saves each on its own and reports what it refused.
2. **What the source fills in is the source's.** Each run notes which fields and properties it gave. Those are read-only on
   the product page, and an import, a bulk change or a copied language leaves them alone or says why it cannot. Everything
   else stays the editors' own. Nothing is configured.
3. **The rule sits with the writers,** not with the screen, so every way to change a product follows it.
4. **What is gone there is switched off here,** never removed: orders, carts and links still point at it. An editor can
   switch it on again and go on without the source.
5. **The site sets up its own product types and properties.** They decide its pages, filters and forms. Only choices come
   along with a product, because a new colour cannot wait for an editor.
6. **An unchanged product is not written,** so a nightly run of a large catalogue leaves pages and index alone.

## Consequences

### Positive

- An editor sees at once what to change where.
- A source that starts or stops filling in a property needs no change here.

### Negative

- A product has one source. Prices or stock from a second system come in through `ItemFieldsInterface` and `StockInterface`.
- A new property has to be made here before the source can fill it in; until then its products are refused by name.

## Alternatives considered

- **Lock the whole product:** simpler, but the website's own texts would have to live in the PIM.
- **A list of fields per source in the configuration:** a second truth beside what the source really sends.
- **Last one wins:** quietly loses work.
- **Creating product types from the PIM's families:** a family describes data entry, not what a visitor filters on.

## Affected contexts

`Catalog`.

## Enforcement

- `ProductSyncFunctionalTest` runs an example bridge in the shape of Akeneo's API against every writer.
- `BridgesUseThePublicApiTest` keeps that bridge on `@api` types.
