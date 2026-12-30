# ADR 100: Another time is on the ticket, not in the answers

## Status

Accepted (2026-12-29).

## Context

Tickets follow the registration they came from. Somebody who comes at another time than they chose could be a correction of that answer. But an answer that was chosen has places and money
behind it, and one answer can be for a whole family of which one person moves.

## Decision

- The ticket has the time and knows it was changed. The answers keep what somebody chose first, and following them does not put that back.
- The places move with it, under a lock on both times in a fixed order.
- By themselves people only choose a time that costs the same, and only everybody who comes together. Whoever stands at the door can move one person and to a time with another price; they
  settle that with them.

## Consequences

- An export of the answers still has the first time. The list of tickets has the right one.

## Enforcement

`tests/Functional/Ticket/OtherTimeFunctionalTest.php`; `tests/Integration/Ticket/DoorMySqlTest.php` for the last place and for two who swap.
