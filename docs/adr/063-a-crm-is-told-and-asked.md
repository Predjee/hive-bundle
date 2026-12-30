# ADR 063: A CRM is told what people did and asked who they are

## Status

Accepted (2026-12-25), amended by [ADR 066](066-the-crm-uses-sulus-contacts.md): people are Sulu's contacts, or those of one other CRM behind
`PeopleInterface`. Uses [ADR 060](060-replace-whole-blocks-not-parts.md) and
[ADR 062](062-move-between-blocks-in-steps.md). The words are in the [CRM glossary](../developer/crm/glossary.md), the data in
the [CRM model](../developer/crm/model.md).

## Context

- Submissions, orders and registrations each hold their own copy of a name and address. Nobody can see that the person who
  asks a question today bought something last month.
- Many organisations have a CRM already, and will not move to this one for their website.
- A person is not a form answer: several people share `info@`, one person has two addresses, and names are misspelled.
- The data is personal. It may be kept only as long as there is a reason, and a request to see or erase it covers all of it.

## Decision

1. **One small port, `PeopleInterface`.** The rest of the bundle asks it who belongs to an email address, adds somebody who is not there yet, and gets a name and a link to open. Sulu's contacts answer it;
   an alias puts another CRM there ([ADR 066](066-the-crm-uses-sulus-contacts.md)).
2. **One place for people.** A site has Sulu's contacts or one other CRM, not several at once. A second system that has to hear what happened gets it from a webhook, which is tried again when it is down.
3. **The link to a contact is kept by its id there,** not by email address, as addresses change and are shared.
4. **People are matched by email address and organisations by their registration or VAT number.** Never by name. An editor merges the rest, and a merge can be undone.
5. **Facts stay where they are.** A contact points to submissions and orders; no answers and no amounts are copied. So retention and erasure keep working from one place, and contacts can be linked again
   from what is there (`yiggle:hive:link-contacts`).
6. **Consent is a fact of its own:** what for, the words that were agreed to, when, and until when. A purchase is no consent to a newsletter.
7. **The customer account logs in as a contact** ([ADR 067](067-a-customer-proves-an-address.md)).

```mermaid
flowchart LR
    F[A form or order is completed] --> C[Contacts of Hive]
    C -- who is this? --> P((PeopleInterface))
    P --> S[Sulu's contacts]
    P -. alias .-> H[Another CRM]
    F -. webhook .-> O[Any other system]
```

## Consequences

### Positive

- Another CRM is one class of five methods.
- A site can start without contacts and make them later from what was sent.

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

The tests keep people outside Sulu, through the port only (`InMemoryPeople`). `deptrac.php` keeps the CRM out of every other context.
