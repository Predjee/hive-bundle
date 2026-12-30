# ADR 063: A CRM is told what people did and asked who they are

## Status

Accepted (2026-12-25), amended by [ADR 066](066-the-crm-uses-sulus-contacts.md): people are Sulu's contacts, or those of one other CRM behind
`PeopleInterface`. Telling several CRMs at once (points 1 to 4) was not built; a webhook does that. Merging, facts that stay where they are and
consent (points 5 to 8) hold. Uses [ADR 060](060-replace-whole-blocks-not-parts.md) and
[ADR 062](062-move-between-blocks-in-steps.md). The words are in the [CRM glossary](../developer/crm/glossary.md), the data in
the [CRM model](../developer/crm/model.md).

## Context

- Submissions, orders and registrations each hold their own copy of a name and address. Nobody can see that the person who
  asks a question today bought something last month.
- Many organisations have a CRM already, and will not move to this one for their website.
- A person is not a form answer: several people share `info@`, one person has two addresses, and names are misspelled.
- The data is personal. It may be kept only as long as there is a reason, and a request to see or erase it covers all of it.

## Decision

1. **Two questions, one small interface.** The rest of the bundle *tells* a CRM what a person did, and *asks* who belongs to a
   submission or order: a name and a link to open. Nothing else is needed, so any CRM can stand behind it.
2. **Hive first, any number beside it** ([ADR 064](064-ask-hive-first-then-what-is-connected.md)). With the bundle's own CRM on, it
   answers who somebody is; else the first connected one that knows. Every CRM that is on is told. None at all is fine too.
3. **Telling goes one way, in the background, and can be repeated.** Each fact carries its own id, so telling it twice changes
   nothing. A CRM that does not answer never holds up a visitor; the attempt is repeated like a webhook.
4. **The link to an outside contact is kept by its id there,** not by email address, as addresses change and are shared.
5. **People are matched by email address and organisations by their registration or VAT number.** Never by name. An editor
   merges the rest, and a merge can be undone.
6. **Facts stay where they are.** The CRM holds the person and points to submissions and orders; it copies no answers and no
   amounts. So retention and erasure keep working from one place, and a new CRM can be told everything again.
7. **Consent is a fact of its own:** what for, the words that were agreed to, when, and until when. A purchase is no consent to
   a newsletter.
8. **The customer account of 0.14 logs in as a contact,** and works with the bundle's own CRM first.

```mermaid
flowchart LR
    F[Submission, order, withdrawal] -- tells --> P((CRM port))
    P --> O[Own CRM]
    P --> H[Bridge, such as HubSpot]
    I[Inbox and order screen] -- asks who --> P
```

## Consequences

### Positive

- A bridge is two methods and a list of fields to map.
- A site can start without a CRM and tell it everything later.

### Negative

- Editors who use another CRM see a name and a link here, not its fields.
- With another CRM, erasing a person there needs a bridge that supports it; the personal data command says when it cannot.

## Alternatives considered

- **An interface for every action of a CRM** (create, search, segments, pipelines). Each CRM differs in these, and nothing in
  the bundle asks for them.
- **Copy contacts in both directions.** See [ADR 062](062-move-between-blocks-in-steps.md).
- **Webhooks only.** They exist and stay useful, but cannot answer who somebody is, nor merge two addresses.
- **Match by name and postal code.** Joins people who live together.

## Affected contexts

`Crm` (new), `Submission` and `Shop` (they show the contact), `Shared` (the installer).

## Enforcement

An example bridge in the tests, on `@api` types only, as for the PIM and the shop. `deptrac.php` keeps the CRM out of every other
context.
