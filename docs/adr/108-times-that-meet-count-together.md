# ADR 108: Times that meet count together

## Status

Accepted (2026-12-30).

## Context

Every time had places of its own, and nothing looked across them. A pool with 60 places from 10:00 to 12:00 and 60 from 11:00 to 13:00 let 120 people in at 11:30, where the fire brigade allows 100. A
museum that lets twenty people in every quarter of an hour had no way to say that they stay for ninety minutes. Sales lock the time they are for, so two people who buy the last place at two times at
the same moment did not see each other.

## Decision

1. **The maximum belongs to where people are together:** the event, or a part with times of its own (`HasCrowd`). It is empty at first, and then nothing changes and nothing extra is asked of the
   database.
2. **Somebody is inside from the start of their time until its end, or for the minutes people stay when that is longer.** It is a number for planning: the door sends nobody away for it.
3. **The busiest moment counts, not the sum of the day.** `Occupancy` walks through who comes and leaves, and what is left at a time is the maximum less the peak while its people are inside. The
   places of the time itself still count too; the lowest of both is what is for sale.
4. **Whoever takes a place locks through `PlacesLock`.** Where a maximum goes, that locks the event before the times and the kinds, always in that order. What others took is then read as stored at that
   moment, because a transaction that waited still sees the database as it was before.
5. **Two parts at the same hour is a warning, never a refusal.** One of a family swims while another climbs, and Hive does not know who is who.

## Consequences

- With a maximum, sales of one event wait for each other for a moment. Without one, only sales of the same time do.
- Lowering the maximum sends nobody away: nothing more is sold until enough people have left.
- The warning needs the first choice in an earlier step, as lists of options follow earlier steps only.

## Alternatives considered

- **Count who is scanned in at the door.** Rejected: that is known when they stand there, and the tickets are sold weeks before.
- **Refuse times that overlap in the planning.** Rejected: a museum and a pool do that on purpose.
- **One counter of people per quarter of an hour.** Rejected: a table to keep in step with every sale, refund and change, to save adding up the few times that meet.

## Affected contexts

`Ticket`; `Submission` for reading what is reserved.

## Enforcement

- `tests/Unit/Ticket/OccupancyTest.php`: who leaves makes room, people who stay longer, and the busiest moment.
- `tests/Integration/Ticket/DoorMySqlTest.php`: the last who fits in, at two times at once, at the door and on the site.
- `tests/Functional/Ticket/PlanningFunctionalTest.php`: the maximum of an event and of a part, changing to a time that overlaps, and the warning.
