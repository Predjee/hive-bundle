# CRM editor flows

> **Who is this for:** developers building the CRM screens, and reviewers checking a screen against its task.
> **What you will know:** what an editor does, in order, and on which screen.

Built so far: contacts with their activity ([ADR 066](../../adr/066-the-crm-uses-sulus-contacts.md)). The rest is still a design.
The rules of the [catalogue's flows](../catalog/editor-flows.md) apply.

## 0. The reference task

*Somebody calls about their registration.* The editor types a name or address in *Contacts*, sees the person with everything
they did, newest first, opens the registration from there, and writes a note. Under a minute, without knowing which form it was.

## 1. From a submission or order

The inbox and the order show the contact's name with how often they were here before. One click opens the contact. With another
CRM the same link opens that one.

## 2. A contact

One page: who it is on the left, what happened on the right. Name, addresses and organisation are changed in place. *New
details* shows what a later submission said that differs, to take over or leave.

## 3. Two contacts are one person

*Merge with…* shows both side by side, with what differs to choose from. The result names what was merged, with *Undo*.

## 4. A group

*Contacts > Filter* builds a sentence, such as *ordered in the last 12 months* and *agreed to the newsletter*. It can be kept
under a name and exported. Consent decides who may be mailed, so an export for a mailing asks which purpose it is for.

## 5. A request to see or erase data

On the contact, *Personal data* exports everything or erases it, and says what has to stay, such as an invoice, and why.
