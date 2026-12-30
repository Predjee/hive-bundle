# ADR 027: Decide whose VAT applies from what is sold, not only from where the customer lives

## Status

Accepted (2026-12-09), as the rules of the EU regime of [ADR 029](029-tax-regimes-around-a-neutral-core.md). What is sold is said per product or price, not per form
([ADR 041](041-tax-facts-belong-to-seller-and-product.md)). Reviewed by the maintainers against the text of the VAT Directive, not by a tax adviser; see [Sources and review](#sources-and-review).

## Context

`TaxRateResolver` decides the VAT of a price from the seller, the customer and the tax category (ADR 026). For a
customer outside the seller's country it applies one rule to everything:

- a consumer in another EU country pays that country's rate (`TaxScheme::OtherEuCountry`);
- a business in another EU country with a valid VAT number pays no VAT (`TaxScheme::ReverseCharge`);
- anyone outside the EU pays no VAT (`TaxScheme::OutsideEu`).

That rule is right for one kind of sale only: goods sent to, or digital services used by, a consumer abroad, by a
seller above the EU threshold. EU VAT decides the *place of supply* from what is sold (Directive 2006/112/EC,
articles 44, 45, 53, 54, 58 and 59c, and the distance sales rules of article 33):

| What is sold | Consumer | Business with a valid EU VAT number | Directive 2006/112/EC |
|---|---|---|---|
| Admission to an event or activity on location (ticket, course day, guided walk) | where it takes place | where it takes place, **no reverse charge** | art. 54(1), 53 |
| An event or activity attended online, live-streamed (from 2025) | the customer's country, **no threshold** | the customer's country, reverse charged | art. 54(1) second subparagraph, 53 last sentence, 44, 196 |
| Another service (membership, fee, advice) | the seller's country, also outside the EU | the customer's country, reverse charged | art. 45, 44, 196 |
| Goods sent to the customer | the customer's country, or the seller's below the threshold | the customer's country, intra-community supply at 0% | art. 33, 59c, 138; export art. 146 |
| Goods sent to another address than the billing address (0.10) | as above, with the country the goods arrive in | the country the goods arrive in at 0%, when the VAT number is not one of the seller's country; else the seller's country | art. 32, 33, 138(1)(b) |
| Goods collected at the seller or the event | the seller's country | the seller's country | art. 31 |
| Digital services (download, online access, recorded streaming) | the customer's country, or the seller's below the threshold | the customer's country, reverse charged | art. 58, 59c, 44, 196; outside the EU art. 59 |

The **threshold** is EUR 10,000, without VAT, of cross-border sales of goods sent and digital services to consumers in
other EU countries together, in the current calendar year and in the previous one (article 59c). It only applies to a
seller established in one member state. Below it the seller charges their own VAT, unless they chose to register for
the One Stop Shop (OSS), which binds them for two calendar years; from the sale that crosses it the customer's VAT
applies. A live-streamed event is not an electronically supplied service, so the threshold never applies to it.

Most forms sell admission to something that takes place in the seller's country. With today's rule a Belgian walker
of the Dutch avond4daagse pays Belgian VAT, a German company buying tickets gets them reverse charged, and an American
pays no VAT at all. All three are wrong, and the invoice repeats the mistake. A small seller selling a download
across the border charges foreign VAT they do not owe.

0.6 is not released, so the decision and the stored order lines can still change without a migration of released
data.

## Decision

1. **Every price says what kind of supply it is.** `Shared\Domain\Tax\SupplyKind` (`@api`): `Admission`, `VirtualEvent`, `Service`, `GoodsSent`, `GoodsCollected` and `Digital`. A price field, a product and
   a line or option from a source each say their own ([ADR 041](041-tax-facts-belong-to-seller-and-product.md)).

2. **`EuVatRules` decides from the supply kind**, whether the seller is above the threshold, and where the customer is:

   - `Admission` and `GoodsCollected`: the seller's country, for every customer, never reverse charge. An event abroad is out of scope until a form can say where it is.
   - `Service`: the seller's country for a consumer anywhere; a business with a valid VAT number in another EU country is reverse charged, a business outside the EU pays none.
   - `GoodsSent` and `Digital` to a consumer in another EU country: that country's rate when the seller is above the threshold, else the seller's. A business with a valid number of another EU
     country is reverse charged; with a number of the seller's own country it pays the seller's VAT. Goods sent outside the EU are an export at 0%. Something digital there carries the
     seller's VAT, unless the seller is registered in that country ([ADR 028](028-vat-where-the-seller-is-registered-outside-the-eu.md)).
   - `VirtualEvent`: as `Digital`, without the threshold: a consumer in another EU country always pays their country's rate.
   - A seller who charges no VAT, and the category *exempt*, give `Exempt` before any of this. A rate the customer's country lacks falls back to the seller's.

3. **The threshold is one question in the shop settings.** *Shop settings > VAT*: "Did you sell more than EUR 10,000
   in goods sent or digital services to consumers in other EU countries, this calendar year or last, or are you
   registered for OSS?" (kept in `TaxProfile`), unanswered until the seller answers, which counts as
   below. Only sellers whose forms sell goods sent or digital services see it. The bundle does not count the turnover:
   it cannot see sales outside it.

4. **The order line keeps the supply kind.** `OrderLine` stores it next to the tax decision (`supply_kind`), so an
   invoice and a later check show why a rate applied.

5. **A form only asks what its supply kind needs.** A VAT number only changes the VAT of `Service`, `GoodsSent`,
   `Digital` and `VirtualEvent`. A form whose prices are all `Admission` or `GoodsCollected` asks no VAT number for tax, and its
   *Customers* part says so. A business that wants its details on the invoice can still give them.

```mermaid
flowchart TD
    X{Seller charges VAT<br/>and not exempt?} -- no --> E[Exempt]
    X -- yes --> K{Supply kind}
    K -- "Admission, GoodsCollected" --> S["Origin: the seller's rate"]
    K -- Service --> SB{Business abroad?}
    SB -- "EU, valid number" --> R[ReverseCharge]
    SB -- outside the EU --> O["ZeroRated: 0%"]
    SB -- no --> S
    K -- "GoodsSent, Digital, VirtualEvent" --> GB{Customer}
    GB -- "EU business, valid number" --> R
    GB -- "outside the EU, goods" --> O
    GB -- "outside the EU, digital" --> S
    GB -- EU consumer abroad --> V{Virtual event, or<br/>above the threshold?}
    V -- yes --> C["Destination: the customer's rate"]
    V -- no --> S
```

### What the bundle leaves to the seller

The resolver decides the rate on the receipt. The conditions around it stay the seller's:

- **Proof for 0%.** An intra-community supply (art. 138) and an export (art. 146) are exempt only with proof that the
  goods left the country, and an intra-community supply belongs in the recapitulative statement (ICP). The bundle
  charges 0% on the VAT number and the country; it keeps no transport proof.
- **Goods collected by a business that takes them abroad** can be an intra-community supply. The bundle charges the
  seller's VAT, which is allowed but not the cheapest outcome for the customer.
- **Exempt services** such as many membership fees (art. 132) are set with the tax category *No VAT (exempt)*, not
  with the supply kind.
- **The threshold from 2027** counts only goods sent from the seller's own member state; the question's wording covers
  the usual case of one establishment.
- **Tax outside the EU.** The United Kingdom, Norway, Switzerland and others tax digital services and some goods to their own consumers. A seller registered there says so
  ([ADR 028](028-vat-where-the-seller-is-registered-outside-the-eu.md)); for the rest the screen tells.


## Consequences

*Positive.* The common case, a Dutch organiser selling tickets to its own event, charges Dutch VAT to everyone and
never reverse charges, which is what the law asks. Small sellers below the threshold charge their own VAT. The rule
works for forms, catalog products and shipping alike, because the supply kind travels with what is sold.

*Negative.* Every form and source gains one more setting; the default covers most forms, so editors rarely touch it.
The threshold is the seller's own statement: a wrong answer gives wrong VAT, and the bundle cannot detect it. The
table is a summary of EU law with exceptions it leaves out (restaurant and catering services, passenger transport,
services related to land, margin schemes); a seller whose sales fall under one needs a regime of its own.

## Alternatives considered

- **Keep the customer's country for everything:** wrong for the most common sale, as shown above.
- **Always the seller's country:** wrong for goods sent and digital services above the threshold and for services
  to businesses abroad.
- **Count the threshold from the orders:** the bundle sees only its own orders, not the seller's other sales.
- **A venue country per form now:** needed for an event abroad, which also requires the seller to register in that
  country. No current host sells one; a `venueCountry` on the form can be added later without breaking stored data,
  because `Admission` then means "where the form says", defaulting to the seller's country.
- **Supply kind per price field:** a form selling a ticket and a shipped T-shirt needs two kinds, but a source line
  covers that, and one setting per form keeps the builder simple.

## Affected contexts

`Shared` (`SupplyKind`), `Tax` (the EU regime), `Ordering` (order lines, business settings), `Form` (options from a source), `Shop`.

## Enforcement

- `TaxDecisionMatrixTest` runs every row of the table above for a consumer and a business, inside the seller's
  country, in another EU country and outside the EU, below and above the threshold (`tests/Fixtures/tax-decisions.json`).
- `MySqlMigrationTest` covers the new columns.
- A functional test: an `Admission` form with a business customer from another EU country charges the seller's VAT
  and the invoice names no reverse charge.
- deptrac keeps `SupplyKind` in `Shared`, which depends on no context.
- Every row of the table names the articles it follows; a change to a rule changes its row and its cases together.
- Code review cannot check the law. The table is open for review by anyone who uses the bundle; a correction comes as a
  case in `tests/Fixtures/tax-decisions.json` that fails first.

## Sources and review

The maintainers compared each row with the text of Council Directive 2006/112/EC as amended by Directive 2022/542
(virtual events, in force from 1 January 2025) and Directive 2017/2455 (the EUR 10,000 threshold, art. 59c), and with
the Commission's OSS explanatory notes (revised for 1 January 2027). No tax adviser reviewed it. The bundle states this
in its user documentation, and the seller stays responsible for the VAT they charge.
