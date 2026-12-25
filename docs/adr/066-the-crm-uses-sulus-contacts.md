# ADR 066: The CRM uses Sulu's contacts

## Status

Accepted (2026-12-26). Changes points 2, 5 and 6 of [ADR 063](063-a-crm-is-told-and-asked.md) on where contacts are kept.

## Context

- ADR 063 gave the CRM contacts and organisations of its own. Sulu has both already, under *Contacts*: names, addresses, phone numbers,
  notes, tags, documents, organisations, permissions, a trash and an activity log.
- A second list called *Contacts* in the same menu asks an editor to know which one is meant, and keeps one person twice.
- A login on a Sulu website belongs to a Sulu contact, which the customer account of 0.14 needs.

## Decision

1. **People are Sulu's contacts.** Hive adds what Sulu does not know: what they sent and bought.
2. **Hive stores the link only:** which contact sent a submission (`ContactLink`). What somebody did is read from the submissions and orders
   themselves, as a tab *Activity* on the contact. It goes when those go, or are made anonymous.
3. **A port keeps the choice open.** `PeopleInterface` finds and adds people; alias it to keep them in another CRM. Hive's inbox then
   links to that one.
4. **A contact is made when a form is completed,** not when it is opened or a payment is started. It is found by email address, and keeps
   the name it has.
5. **Off by default.** Keeping who did what is processing personal data, so the site chooses it and says so in its privacy statement.

6. **Merging moves nothing.** Two contacts of one person keep what is theirs; one stands for both, so it can be undone.
7. **Nobody is put in a group by hand.** A group is a question, answered when it is asked, so it is never out of date.

## Consequences

### Positive

- One list of people, with everything Sulu offers, now and later.
- About a tenth of the code of a CRM of our own.

### Negative

- Without Sulu there are no contacts unless the host implements `PeopleInterface`.
- Sulu's contacts are also the editors themselves. Somebody of the team who fills in a form gets it on their own contact.
- Sulu cannot merge contacts, so the bundle has to add that.

## Alternatives considered

- **Contacts of our own,** as ADR 063 said. Twice the work for a worse screen.
- **Own contacts, copied to Sulu.** Two owners of one fact, against [ADR 065](065-hive-sells-the-other-system-is-reached-by-its-api.md).

## Affected contexts

`Crm` (new), `Submission` (shows the contact through the inbox's own extension point).

## Enforcement

`deptrac.php`: no context uses `Crm`; `Crm` asks `Shop` which order lines a product has, through `SoldItemsInterface`. The tests keep people outside Sulu, through the port only.
