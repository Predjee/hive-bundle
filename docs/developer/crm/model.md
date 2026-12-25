# CRM model

> **Who is this for:** developers implementing or reviewing the coming CRM (0.13).
> **What you will know:** what is stored, how people are matched, and how long it stays.

Built so far: contacts with their activity ([ADR 066](../../adr/066-the-crm-uses-sulus-contacts.md)). The rest is still a design.

```mermaid
erDiagram
    contact ||--|{ contact_email : "reached at"
    contact }o--o{ organisation : "belongs to"
    contact ||--o{ activity : "did"
    contact ||--o{ consent : "agreed"
    activity }o--o| submission : "points to"
    activity }o--o| order : "points to"
```

## Finding the contact of a submission

| Case | What happens |
|------|--------------|
| The email address is known | The activity goes to that contact. |
| The address is new | A contact is made, with the name from the first and last name fields. |
| The address is known, the name differs | Same contact. The activity keeps the name that was typed, and the contact shows both, as several people may use one address. |
| No email address | No contact. An editor can choose one on the submission. |
| A company name with a registration or VAT number | The organisation with that number, else a new one, with the contact in it. |
| A company name only | Shown on the activity. No organisation is made from a name. |

An editor's own corrections win: a later submission never overwrites a name or phone number somebody changed by hand. It is
offered as a suggestion on the contact.

## How long it stays

| What | How long |
|------|----------|
| Activity | As long as its submission or order. Retention of a form also removes the activity. |
| Contact without any activity, note or consent | Removed after a period the site sets, 12 months unless changed |
| Consent | As long as it is used, then as proof for a period the site sets |

`yiggle:hive:personal-data` shows and exports a contact with everything it points to.

## With another CRM

Only the link is stored here: which contact of the bundle's facts is which id there, and when it was last told. The bridge maps
fields. A HubSpot bridge, for example, keeps its own id in a property with unique values, because updating by email address
cannot change only part of a contact
([HubSpot](https://developers.hubspot.com/docs/api-reference/latest/crm/objects/contacts/guide)).
