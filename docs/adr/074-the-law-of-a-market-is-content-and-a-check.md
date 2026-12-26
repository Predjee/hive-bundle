# ADR 074: The law of a market is content and a check

- Status: accepted
- Date: 2026-12-26

## Context

A shop has to show notices, send documents and offer forms, and which ones depends on the country, the language and what is sold. The EU alone changed
three of them in 2026. Built in as features, each would tie the shop to one market and be out of date with the next law.

## Decision

1. **What the customer reads is content.** Editors place it with what a form already has: a text with a rule on the country, and files with a mail. The
   bundle holds no legal texts and no official artwork.
2. **What can be calculated is a setting**: the period a reduction looks back, the unit of a price.
3. **What is missing is a check.** `MarketRulesInterface` covers countries and compares the setup with their rules. The EU is one implementation among
   others, and applies to every shop that sells there, wherever it is.
4. **An unknown market is said**, so silence is never read as approval.

## Consequences

*Positive.* A new law is a text or a class, not a release. The same means serve a form that sells nothing.

*Negative.* The check sees that documents are sent, not that they are the right ones. Editors have to do something before a shop is complete.

## Alternatives considered

- **A field per notice in the shop settings.** Rejected: one field, one law, one country, and no rule for the mixed cart.
- **A list of notices with countries and places.** Rejected: a second way to show a text under a condition, beside forms and mails.
- **Refuse to sell while something is missing.** Rejected: the bundle cannot know who is exempt.

## Affected contexts

Shop, Notification, Submission, Catalog.

## Enforcement

`tests/Functional/Shop/MarketRulesFunctionalTest.php`, `tests/Unit/Shop/Application/Market/EuropeanRulesTest.php`.
