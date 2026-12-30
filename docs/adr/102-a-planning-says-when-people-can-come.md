# ADR 102: A planning says when people can come

Date: 2026-12-29

## Status

Accepted (2026-12-29). Builds on [ADR 096](096-a-kind-of-ticket-says-what-it-opens.md).

## Context

Times were made by filling in a period: from, until, which weekdays, how long. To change the summer holidays somebody filled in the same period again and hoped it had the same days. Nothing said what
a usual week was, so nobody could see what was different. A park with a water park in it needed two events, and so two tickets, because a ticket had one time.

## Decision

- An event keeps **rules**: one usual week, and periods that differ from it. On a day the shortest period that has it counts. There is no order to maintain and no number to give a rule.
- Rules belong to the event, or to a part of it with **times of its own**. A ticket has one time for the event and one for each such part.
- The times people choose are still rows of their own, made from the rules (`TimesFollowPlan`): places, reservations and tickets point to them. They are made as far ahead as people can choose, and every
  night a day further.
- The rules never take a time away from somebody. One that is not in the planning any more is removed when nobody has it, else closed. One that was changed by hand is left alone.
- The screen decides by itself which rule counts, so somebody sees the week before saving. `tests/Fixtures/plan-cases.json` holds it and `WeekPlan` to the same answers.

## Consequences

- Closing one day is a period of one day without hours, not a list of exceptions of another kind.
- A part with its own times has no surcharge: what it costs is the ticket that opens it.
- Calling off one time of one part is not possible, as the ticket also opens the rest. Tell those people, and they choose another time.

## Alternatives considered

- **A list of exceptions beside the usual week.** Rejected: two kinds of rules, and an order between them to keep.
- **Working the times out when somebody looks.** Rejected: places and tickets need something to point to.
- **A repeating rule as calendars have (RRULE).** Rejected: it says when something repeats, and not until when a summer lasts.

## Affected contexts

`Ticket`.

## Enforcement

- `tests/Unit/Ticket/WeekPlanTest.php` and `tests/js/ticket_planning.test.mjs` run the same `tests/Fixtures/plan-cases.json`.
- `tests/Functional/Ticket/PlanningFunctionalTest.php`: times follow the rules, and nobody loses theirs.
