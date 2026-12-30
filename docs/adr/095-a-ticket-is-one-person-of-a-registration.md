# ADR 095: A ticket is one person of a registration

## Status

Accepted (2026-12-29). The rule per form is replaced by [ADR 096](096-a-kind-of-ticket-says-what-it-opens.md), the
screen in the admin by [ADR 101](101-a-door-is-a-page-of-its-own.md).

## Context

Forms register people for concerts, walks and fairs, and take the money. At the entrance they had a printed list. The question at a door is always the same: may this person come
in now? The answers differ: once, once an evening, all season.

Ticket shops solve this with events, sessions, seats and barcodes as products. That is a second catalogue beside the forms, and a small organiser has to learn it.

## Decision

- Tickets are a slice of their own, `tickets`, that needs forms only. A form gives tickets when its settings say so; there is no event to set up.
- A ticket is one person of a registration: the registration, a row of a repeatable group, or a unit of a number. `CountedEntriesInterface` of the forms slice gives them.
- One choice says how often it lets in: once, once a day, always. Each visit is a row with a `slot`, unique per ticket: `once`, the day, or the minute. The database refuses a
  second visit, whichever door it comes from.
- A day starts at five in the morning where the site is, so an evening ends when people go home.
- The code is random and means nothing. A signed code could be judged without the list, but not whether it was used, and a list is needed for that anyway.
- The door judges from its own list first and sends the visit after. A queue does not wait for a request, and a bad connection does not stop it. The server judges again and has the
  last word; when it disagrees, the door says so. The queue keeps ids and moments, no names.
- Tickets follow the registration through its events. Nothing of the forms slice knows them.
- Money does not stop anybody at the door. An open amount is a note: turning somebody away is for a person to decide.

## Consequences

- Two doors without a connection can let in the same ticket. That is told afterwards; preventing it would close the door whenever the network fails.
- The phone holds names of everybody who is expected, for as long as the screen is open.
- iPhones cannot read codes by themselves in a browser, so the admin brings a copy of jsQR (Apache-2.0); other phones use what they have. A copy and not a
  dependency, as npm does not install what a `file:` package needs once a site has a lock file.
- `bacon/bacon-qr-code` is a requirement of the package now instead of a suggestion.
- Turnstiles and numbered seats are out of reach. Somebody who needs those has a ticket system.

## Alternatives considered

- **Events, sessions and seats as products.** Rejected: a second catalogue, and a small organiser has to learn it.
- **A code that is signed.** Rejected: it can be judged without a list, but not whether it was used.
- **Asking the server at every scan.** Rejected: a queue would wait for a bad connection.

## Affected contexts

`Ticket`, and `Submission` for the people of a registration.

## Enforcement

- `tests/Functional/Ticket/TicketsFunctionalTest.php`: a ticket for everybody, in once a day, and visits that arrive later.
- `tests/Integration/Ticket/DoorMySqlTest.php`: two doors and one ticket at the same moment.
- `deptrac.php`: nothing uses `Ticket`.
