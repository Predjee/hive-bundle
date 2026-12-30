# ADR 028: Charge VAT outside the EU only where the seller says they are registered, for digital services

## Status

Accepted (2026-12-10), as rules of the EU regime of [ADR 029](029-tax-regimes-around-a-neutral-core.md). Extends [ADR 027](027-vat-follows-the-place-of-supply.md). Reviewed by the maintainers against the
public guidance of the three tax administrations named below, not by a tax adviser.

## Context

ADR 027 charges no VAT on goods sent, digital services and online events to a customer outside the EU
(`TaxScheme::OutsideEu`), as the EU sees it, and tells the seller on the *Payment* tab that the customer's country may
tax the sale. For digital services to consumers several countries do: the United Kingdom from the first pound,
Norway (VOEC) from NOK 50,000 a year, Switzerland from CHF 100,000 a year of worldwide turnover. A seller registered
there must charge that country's VAT, and the bundle had no way to do so.

`CustomerTaxProfileReader` only takes an EU country from the billing country answer; any other answer falls back to
the seller's country, so picking a far-away country never removes the VAT. A form therefore never reaches the
`OutsideEu` branch of the resolver; only a developer's own source or resolver does.

Sellers are established in the EU (ADR 021), so the rules of their own VAT stay as ADR 027 decides them.

## Decision

1. **The seller names their registrations.** The business settings ask for the countries outside the EU where the seller is registered for VAT, when that matters for what they sell. The choices are
   `NonEuVatCountry` of `Tax`: `GB`, `NO`, `CH`; none by default. A change is mailed like one of the bank account.

2. **The seller's profile carries them**: `SellerTaxProfileInterface::registrations()` gives where else the seller is registered, as `TaxJurisdiction`s.

3. **Only digital services are taxed there.** `SupplyKind::taxedWhereRegisteredOutsideEu()` is `[Digital]`. For a customer in a country of the list `EuVatRules` charges that country's rate, with
   `TaxScheme::Destination`. Goods sent outside the EU stay an export at 0% (`ZeroRated`); something digital to any other country carries the seller's own VAT, as a billing country is no proof of
   where it is used.
4. **Businesses there pay it too.** The bundle cannot check a VAT number outside the EU, so a business customer pays
   the same VAT as a consumer, as an EU business without a valid number does; it can reclaim it at home.
5. **The billing country is read for those countries only.** `CustomerTaxProfileReader` takes a country of the list
   from the billing country answer when the form sells something digital to other countries and the seller is
   registered there. Any other non-EU answer keeps falling back to the seller's country.
6. **The bundle ships their rates.** `config/tax/rates-outside-eu.php` holds the standard and reduced rates of the
   three countries with their start dates (`TaxRates::OUTSIDE_EU_SOURCE`) and changes with bundle releases; the shop
   settings only add rates for EU countries. A registered country without a rate for the category logs an error and
   charges 0%.
7. **A VAT line names the country** when it is not the seller's own (`TaxScheme::namesJurisdiction()`): the receipt, the mails, the invoice and the admin show "VAT 20% (United Kingdom)".

```mermaid
flowchart TD
    C[Customer outside the EU] --> K{Something digital?}
    K -- "no, goods" --> O["ZeroRated: 0%"]
    K -- yes --> R{Seller registered<br/>in that country?}
    R -- no --> S["Origin: the seller's rate"]
    R -- yes --> T{Rate for the category?}
    T -- yes --> V["Destination: that country's rate"]
    T -- no --> E["0%, and an error in the log"]
```

## Consequences

*Positive.* A seller registered in the United Kingdom, Norway or Switzerland charges the right VAT on downloads and
online access without a custom resolver. Nothing changes for a seller who registers nowhere.

*Negative.* The registration is the seller's own statement, as the EU threshold is; a wrong answer gives wrong VAT.
Goods sent there (the UK's £135 and Norway's NOK 3,000 low-value rules) and online events are not taxed: their limits
per consignment or their treatment differ per country. The invoice does not show the seller's registration number in
that country; a seller who needs it there adds it to the invoice template. Rates outside the EU are not part of the
weekly official rate check, which reads the EU database only.

## Alternatives considered

- **Tell only (ADR 027):** leaves a registered seller without a way to charge VAT they owe.
- **All non-EU countries from the start:** every country needs its own rates, thresholds and rules for what it taxes;
  three countries cover the common case and the list grows one case at a time.
- **Goods sent too:** needs a value limit per consignment and a different rule above it; waits until a host sells
  goods there.
- **Read every non-EU billing country:** a customer could remove the VAT by picking a far-away country.

## Affected contexts

`Shared` (`TaxScheme`, `SupplyKind`), `Tax` (the EU regime and the seller's profile), `Ordering` (business settings, order lines).

## Enforcement

- `TaxDecisionMatrixTest` runs the cases in `tests/Fixtures/tax-decisions.json` with `sellerRegisteredOutsideEu`:
  each country, a country not registered, every other supply kind, a business, the reader's fallback.
- `ShopSettingsDataMapperTest` refuses a country outside the list; `ShopSettingsAdminFunctionalTest` covers when the
  question is asked and that the seller follows.
- `MySqlMigrationTest` covers the new column on a database of an earlier 0.6 build.
- The rates follow the administrations' publications; code review checks a change against them.
