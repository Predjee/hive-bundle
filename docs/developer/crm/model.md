# CRM model

> **Who is this for:** developers who work on contacts or read their data.
> **What you will know:** what is stored, how people are matched, and how long it stays.

A contact is a contact of Sulu ([ADR 066](../../adr/066-the-crm-uses-sulus-contacts.md)). Hive stores only what Sulu does not know, in tables of
its own:

| Table | One row says |
|-------|--------------|
| `hive_crm_contact_links` | Which contact sent a submission |
| `hive_crm_contact_merges` | Two contacts are one person; nothing is moved, so taking the row away undoes it |
| `hive_crm_made_contacts` | Hive made this contact, so it may also remove it |
| `hive_crm_mail_consents` | Somebody said yes to mailings, when, to which words, and when they took it back |
| `hive_crm_contact_groups` | A group and its conditions; who is in it is worked out each time |
| `hive_crm_contact_notes` | What editors wrote down about somebody, the day to come back to it and when it was done |
| `hive_crm_forms_without_contacts` | Senders of this form become no contacts |

```mermaid
erDiagram
    contact ||--o{ contact_link : "sent"
    contact_link |o--|| submission : "of"
    submission ||--o| order : "has"
    contact ||--o{ mail_consent : "gave"
    contact }o--o{ organisation : "belongs to (Sulu)"
    contact |o--o| contact_merge : "is the same person as"
```

What somebody did is never copied: *Activity* reads the submissions and orders themselves.

## Finding the contact of a submission

| Case | What happens |
|------|--------------|
| The email address is known | The submission is linked to that contact. |
| The address is new | A contact is made, with the first and last name from the form. |
| The address is known, the name differs | Same contact; its name stays as it is. |
| No email address | No contact. An editor can choose one on the submission. |
| A company name with a tax or chamber of commerce number | The organisation with that number, else a new one, with the contact in it. |
| A company name only | No organisation, as many share a name. |

## How long it stays

| What | How long |
|------|----------|
| Link | As long as its submission |
| Contact made by Hive | Until an editor removes it, or `yiggle:hive:forget-contacts` does: nothing left of it and no yes to mailings |
| Mail consent | Until the contact is erased; a withdrawal stays on record |

`Crm\Application\People\PeopleInterface` is the way to another CRM ([Contacts in another CRM](../extending/people-elsewhere.md)).
