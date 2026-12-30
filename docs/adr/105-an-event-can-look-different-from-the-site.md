# ADR 105: An event can look different from the site, by a name in the configuration

## Status

Accepted (2026-12-30). Written down after it was built. Extends [ADR 049](049-one-brand-for-form-mails-and-invoices.md).

## Context

One site sells a concert, a children's afternoon and a walk. With one house style they all look alike, while the poster of each does not. Its form, its pages, its ticket and its mails
should wear the same. An editor cannot be asked for thirty values, and a stylesheet per event does not reach the mails.

## Decision

1. **A look is a brand with a name**, under `yiggle_hive.brand.looks`, made by whoever builds the site. It has the keys of the house style and any token of the stylesheet.
2. **An editor chooses it by its name** on the form. A main colour or a logo of the form itself comes on top; what the look leaves out is the house style.
3. **It goes the way every brand goes**, through `BrandResolver`. So the form, its pages, the ticket and the mails get it at once, and none of them knows what a look is.
4. **The page says which look it wears** (`data-hive-look`), so a few lines of CSS do what tokens cannot.
5. **Letters stay readable.** Where nobody chose the colour of the letters on a colour, `BrandColors` takes the one that can be read. The preview in the admin calculates the same.

## Consequences

*Positive.* A new event has its face in a few lines, and an editor cannot make it ugly by accident.

*Negative.* A look needs a deployment. The rule for readable letters exists twice, in PHP and in JavaScript.

## Alternatives considered

- **Every value as a field for the editor.** Rejected: too much to ask, and each choice can break the contrast.
- **A stylesheet per form.** Rejected: mails cannot use it, and it depends on classes that may change.

## Affected contexts

Shared, Form, Notification, Ticket.

## Enforcement

- `tests/Unit/Shared/Application/Brand/BrandResolverTest.php` and `tests/Unit/Shared/BrandConfigurationTest.php`: what comes on top of what.
- `tests/Functional/Submission/FormBrandFunctionalTest.php`: the page says its look.
- `tests/Unit/Shared/Domain/Brand/BrandColorsTest.php` and `tests/js/brand_preview.test.mjs` run the same `tests/Fixtures/brand-cases.json`.
