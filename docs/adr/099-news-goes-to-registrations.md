# ADR 099: News goes to registrations, and calling off is news

## Status

Accepted (2026-12-29).

## Context

An event that is called off has to stop the sale and the door at once, tell a thousand people and give a thousand payments back. As three buttons somebody forgets one of them, and a server
that stops halfway leaves nobody sure who has their money.

## Decision

- News is one record with a row per registration, and each row says whether they heard it and what happened to their money. Calling off is news that also cancels.
- The tickets are cancelled with the record, in one transaction. Mails and money follow one message per registration, so each is tried again by itself.
- Money goes first and the mail says how much. The key of the refund is the row, so trying again never pays twice.
- Only what a cancelled ticket cost goes back. An order line of a ticket is found by the kind it was chosen as, or by its item in the shop. When the form itself has the price, everything goes
  back once none of the tickets is good any more.
- A called-off ticket stays cancelled when its registration is corrected.

## Consequences

- It cannot be undone. A new date is a copy of the event.
- Who bought at the door hears nothing, and gets the money back at the door.

## Alternatives considered

- **Three buttons**: stop the sale, mail everybody, refund everybody. Rejected: somebody forgets one of them.
- **One message for everybody.** Rejected: what breaks halfway leaves nobody sure who has their money.

## Affected contexts

`Ticket`, `Ordering`, `Notification`.

## Enforcement

- `tests/Functional/Ticket/TicketNewsFunctionalTest.php`: everybody hears it once, and what a cancelled ticket cost goes back.
- `tests/Functional/Ticket/TicketMoneyFunctionalTest.php`: who pays after the event was called off.
- `tests/Integration/Ticket/DoorMySqlTest.php`: who pays at that very moment.
