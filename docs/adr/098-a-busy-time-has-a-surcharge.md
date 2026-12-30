# ADR 098: A busy time has a surcharge

## Status

Accepted (2026-12-29).

## Context

A park asks more on a Saturday in the holidays. Prices per kind and per day make a table of a thousand cells for one season, and nobody keeps that right.

## Decision

- A time has one amount that every ticket costs more. The price of a kind is the lowest one.
- What is free stays free, and what comes on top of a ticket costs the same at any time.
- The price is on the kind, as that is what people buy: `tickets:<event>` follows the time chosen in an earlier step. An order is priced with all answers, so it is right in any order of
  questions; only then does somebody see it before they choose. When everybody in a group chooses a time of their own, the time itself has the price.
- A ticket keeps what it cost when it was made, so a price that changes later does not change what was sold.

## Consequences

- A discount on a quiet day is the lowest price, with a surcharge on the others.
- An amount per kind and time, such as a child that pays less extra, is not possible. Two kinds with times of their own are.

## Alternatives considered

- **A price per kind and per time.** Rejected: a table of a thousand cells for a season, which nobody keeps right.
- **A percentage.** Rejected: people see an amount with cents nobody chose.

## Affected contexts

`Ticket`, `Pricing`.

## Enforcement

`tests/Functional/Ticket/TicketPricesFunctionalTest.php`.
