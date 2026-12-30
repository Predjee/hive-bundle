# ADR 097: A visit ends when somebody looks who goes

## Status

Accepted (2026-12-29). Replaces the last consequence of [ADR 096](096-a-kind-of-ticket-says-what-it-opens.md), that Hive does not know who left.

## Context

A walk has to know who is still on the way before the volunteers go home, and a park how many are inside. A park also sells a season pass, which goes over the fence to a friend when nobody
looks. And a door loaded every ticket there is: 50,000 of them took 472 MB of memory, more than a server gives one request.

## Decision

- A part says whether people are scanned when they go: not, and they may come back that day, or as a finish. An entry has the moment they left. Coming back opens that entry again and uses no
  time of the ticket.
- Where people are scanned when they go, a ticket without an end lets in nobody while it is inside.
- A day counts for who did them all when they finished it.
- Whoever is in gets out, whatever happened to the ticket.
- A door gets who can come today, 2,000 at a time, and scans from the first page on. Who is not on the list is looked up. Visits of another day stay behind, unless they used up a time the ticket is good for or count for the medal.

## Consequences

- 50,000 tickets take 30 MB and the first page is there in half a second. A test keeps a page under 40 MB.
- Without a connection a door does not know who chose another day.
- Who leaves without being scanned stays inside until five in the morning. That is what the number on the screen then says.

## Alternatives considered

- **A counter at the door.** Rejected: it says how many are inside, and not who is missing.
- **A list of everybody on the phone.** Rejected: 50,000 tickets took 472 MB of memory on the server.

## Affected contexts

`Ticket`.

## Enforcement

- `tests/Functional/Ticket/TicketsFunctionalTest.php`: who is inside, and what a door keeps today.
- `tests/Integration/Ticket/DoorMySqlTest.php`: a page of tickets stays under 40 MB.
