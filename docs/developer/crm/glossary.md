# CRM glossary

> **Who is this for:** developers and reviewers of the coming CRM (0.13).
> **What you will know:** every term, the word editors see, and what it is not.

Built so far: contacts with their activity ([ADR 066](../../adr/066-the-crm-uses-sulus-contacts.md)). The rest is still a design.
The reasons are in [ADR 063](../../adr/063-a-crm-is-told-and-asked.md).

| Term | EN | NL | What it is |
|------|----|----|------------|
| Contact | Contact | Contact | A person the organisation deals with: a contact of Sulu, with a name, email addresses and phone numbers. Not a login by itself. |
| Organisation | Organisation | Organisatie | A company or club: an organisation of Sulu, with a registration or VAT number when known. A contact can belong to several. |
| Activity | Activity | Activiteit | Something that happened: a submission, an order, a withdrawal, a note. Points to the record; copies nothing from it. |
| Note | Note | Notitie | What an editor wrote down after a call. |
| Consent | Consent | Toestemming | What a contact agreed to: purpose, the exact words, when, and until when. |
| Segment | Group | Groep | Contacts that meet conditions now, such as *bought a course this year*. Built with the same sentences as conditions on a form. |
| Merge | Merge contacts | Contacten samenvoegen | Two contacts turn out to be one person. Can be undone. |
| CRM port | (never shown) | (never shown) | How the rest of the bundle tells and asks, whichever CRM is behind it. |

Words we avoid: *lead*, *deal* and *customer* for a person. Whether somebody is a customer follows from their orders.
