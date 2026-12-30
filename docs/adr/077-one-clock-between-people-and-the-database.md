# ADR 077: One clock between people and the database

## Status

Accepted (2026-12-26).

## Context

Servers mostly run in UTC, businesses do not. An editor who lets a discount code end at 18:00 means 18:00 on their own clock, and an invoice of
half past midnight on 1 January belongs to the new year. Every screen, mail, export and rule decided that for itself, so some followed the
business, most followed the server, and two could disagree about one invoice.

## Decision

`Shared\Application\Time\SiteClock` is the only way for a date between a person and the database.

- A *moment* is an instant. It is stored in the time zone PHP runs in, as Doctrine reads it back, and shown on the clock of the site.
- A *day* is a calendar day without a time, such as an invoice date or the start of a VAT rate. `today()` is the day it is where the business is.
- `SiteTimeZoneInterface` answers which clock that is. Commerce answers with the business settings; without it, it is PHP's. A project can answer
  with its own service.
- The domain takes days and moments as arguments and never asks what time it is.
- Scheduled tasks run on the same clock, so a summary at 7:00 is there at breakfast.
- Lists and overviews in the admin send moments with their offset; the browser shows them on the clock of the editor.

## Consequences

*Positive.* What an editor fills in means the same on a screen, in a mail, in an export and on an invoice, whatever the server runs in.

*Negative.* A server that moves to another PHP time zone reads the moments it stored differently. A business in two time zones has to choose one.

## Alternatives considered

- **Setting PHP's time zone per request.** Doctrine stores dates without a zone, so what is stored already would shift, and it changes the host's
  own code.
- **Storing everything in UTC with its own Doctrine type.** Cleaner, but it needs a conversion of every date in every installed database, for
  a result nobody sees.
- **A time zone per form or per editor.** One more thing to choose wrong. A business has one clock.

## Affected contexts

All.

## Enforcement

`tests/Unit/Shared/SiteTimeTest.php` fails on any code or template that reads, compares or writes out a date past the clock.
