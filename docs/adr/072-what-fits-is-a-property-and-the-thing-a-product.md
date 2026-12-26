# ADR 072: What fits is a property, and what it fits is a product

- Status: accepted
- Date: 2026-12-26

## Context

A shop in car parts lives by one question: does it fit my car? The same goes for cartridges and printers, cases and phones, parts and
machines. Shops usually solve it with a separate table of vehicles, with fixed columns for make, model and year, an import of its own and a
screen of its own. That table is right for cars and wrong for everything else.

The catalogue already had products with free properties, linked products, filters and an import.

## Decision

1. **What a product fits is a product**, of a product type an editor makes. It has a page, pictures, languages, an import and rights like
   any other, and needs no price.
2. **That it fits is a property** of the kind *Linked products*, on the product that fits. The part names the car, because who adds a part
   knows its cars, and a car would need changing for each new part.
3. **Filtering on such a property asks which one a visitor has** (`FilterKind::Fit`). The questions are the filterable properties of the
   named product type, in its order: no second place to set them up.
4. **Numbers are questions too.** A type that implements `AsksNumberInterface` offers its numbers, and *From – to* every number between its
   ends: a car made from 2012 to 2019 is one value, and its visitor picks a year.
5. **The questions read the database, the lists read the search index.** Facets of search engines are cut off at a number of values, which would
   lose makes without a word. A list needs text, filters and order together, which is what the index is for.
6. **What a visitor has stays in their browser.** Pages are the same for everybody, so they stay in the cache; the address says what a list
   is narrowed to.
7. **Another way to say it is an interface** (`FinderLookupInterface`), as every country and every maker has its own numbers.

## Consequences

*Positive.* One mechanism for every kind of shop, in the words of its editor, that a maker without a shop can use as well. Cars are found by
search engines. Nothing new to learn for who knows the catalogue.

*Negative.* Data sold as a list of vehicles, such as TecDoc, has to be turned into products with an import or `ProductSyncInterface`. A part
that fits only with a condition, such as *up to chassis number*, needs a line of text beside it.

## Alternatives considered

- **A table of vehicles.** Rejected: right for one trade, and a second catalogue beside the first.
- **Make, model and engine as properties of the part.** Rejected: *Golf with 1.6* and *Polo with 2.0* would also find *Golf with 2.0*.
- **The car names its parts.** Still possible as linked products, but a new part would mean changing every car.
- **Facets of the search engine for the questions.** Rejected, see 5.
- **Remember it on the server.** Rejected: every page would differ per visitor and leave the cache.

## Affected contexts

Catalog.

## Enforcement

`tests/Functional/Catalog/FitFunctionalTest.php`, `tests/js/catalog_fit.test.mjs`.
