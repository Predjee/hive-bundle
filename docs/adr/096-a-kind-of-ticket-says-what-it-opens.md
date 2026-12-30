# ADR 096: A kind of ticket says what it opens

## Status

Accepted (2026-12-29). Amended by [ADR 097](097-a-visit-ends-when-somebody-looks.md): a door can also scan who leaves.
Replaces the part of [ADR 095](095-a-ticket-is-one-person-of-a-registration.md) that puts the rule on the form.

## Context

One rule per form, once, once a day or always, fits a concert and a walk. It does not fit a festival: who bought the Saturday was let in on Friday. A card of ten, a drink, a time
somebody chose and a ticket from the shop did not fit at all. Each could be a feature of its own, and then no two would work together.

## Decision

- An *occasion* has *parts* that are checked by themselves, and *kinds* of tickets. A kind gives *access* to a part: a number of times in total or per day, or without end. Every case above is
  that one sentence. In the admin it is called an event, because that is what people call it.
- A ticket has one or more kinds, and what they give adds up. So two drinks go on the ticket somebody has, with one code.
- Tickets keep no copy of what a kind opens. A change counts for everybody who has one, which is what an organiser who moves an hour wants. What is in use cannot be removed.
- Each time a ticket is good for has a name, `#3` or `2027-05-18#1`, unique in the database per ticket and part. That is what keeps two doors from using the same one. A visit has an id from
  the phone, so one that is sent twice counts once.
- The door in the browser judges by the same rules as the server. Both run `tests/Fixtures/door-cases.json`.
- Tickets are an [option source](../developer/extending/option-sources.md) of a form, with prices and places, and not a field type of their own. Rules, prices, mails and exports then work as
  for any choice. Rows of a group can take their options from a source for this.
- Places are the reservations every form uses. The door sells under the same lock.
- What is sold at the door is counted, and is no order: there is no customer, and the money went through a machine Hive does not know.
- Whoever stands at the door has the last word, except over a ticket somebody stopped on purpose.

## Consequences

- One evening takes a setup with one part and one kind. The form still makes that by itself.
- The names of kinds are in one language.
- Seats with numbers, turnstiles and knowing who left again stay out of reach.

## Alternatives considered

- **A feature for each case**: a card of ten, a drink, a chosen time. Rejected: no two would work together.
- **A copy of what is allowed on every ticket.** Rejected: an hour that moves would have to be changed on a thousand tickets.
- **A field type of its own.** Rejected: rules, prices, mails and exports would have to be made again.

## Affected contexts

`Ticket`, `Submission`, `Shop`.

## Enforcement

- `tests/Unit/Ticket/JudgementTest.php` and `tests/js/tickets.test.mjs` run the same `tests/Fixtures/door-cases.json`, so the phone and the server agree.
- `tests/Functional/Ticket/TicketKindsFunctionalTest.php`: kinds, places and what cannot be removed.
