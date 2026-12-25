# Contacts

> **Who is this for:** editors who want to know who somebody is, and site builders who switch this on.
> **What you will know:** where to see everything a person sent and bought, how contacts are made, and what happens to the data.

Hive uses the contacts Sulu has under *Contacts > People*. With `crm.enabled` on, everybody who completes a form with an email address is a
contact there.

## Find out what somebody did

Open *Contacts > People*, search the name or address, and open the person. The tab **Activity** shows every form they sent and every
order, newest first. Choose one to see it beside the list, with the same buttons as in the inbox.

The other way round, an open submission or order says who it is from and how often they were here before, with *Open the contact*.

You see activity only on forms you may see the submissions of.

## How contacts are made

- When a form is completed; with an online payment, once it is paid.
- By email address, in capitals or not. Somebody with a second address becomes a second contact.
- With the first and last name from the form. A contact that exists keeps its name, so a correction of yours stays.
- Without an email address nobody is linked, as a name does not tell who somebody is.

## Leave a form out

A poll or a complaint may have to stand on its own. Switch off *Settings > Contacts > Keep senders as contacts* on that form. Contacts it
made before stay.

## Correct who somebody is

- **The wrong contact.** Open the submission and choose *Another contact…*. Only that submission moves.
- **Nobody linked.** The same button there is called *Choose a contact…*.
- **One person, two contacts.** Open one of them, choose *Same person as…* on the tab *Activity* and pick the other. Everything of both
  shows with the one you picked, also what comes in later. Nothing is thrown away: *Undo the merge* takes them apart again.

## The organisation somebody is of

Ask the company name and a number in the form, and choose *Used for* on both fields: *Company name*, and *Tax number* or *Chamber of
commerce number*. The sender is then put in that organisation under *Contacts > Organizations*. It is found by the number, or added. A name
alone adds nothing, as many organisations share one.

## Ask whether you may send mailings

1. Add a *Consent* field with the words people agree to, such as *Yes, mail me news and offers*. Do not make it required: a yes that
   somebody had to give is none.
2. Set *Used for* to *Permission to send them mailings*.

The contact then says on *Activity* since when they may get mailings, and the exact words. Hive does not send mailings. Your developer can
pass each yes on to the tool that does.

Everybody can take it back: with a link your mailings carry, or by asking you. In that case choose *Stop mailings* on the contact. When
it was given and withdrawn stays on record. You cannot say yes for somebody else.

## Groups

*Contacts > Groups* holds people who have something in common: who bought a product, sent a form, spent a certain amount, or has not
been here for half a year. Fill in what matters and leave the rest empty. Who is in it follows by itself, today and later.

*Who is in it* shows the people. There are two downloads:

- **Download for a mailing** holds only who said yes to mailings, each with the link that stops them. Put that link in the mailing.
- **Download everybody** is for anything else, such as calling customers about a recall. It is no permission to send them offers.

Contacts that were merged are in a group once.

## What was sent before

```bash
bin/console yiggle:hive:link-contacts
```

It finds or makes the contact of every completed submission that has none. You can run it again.

## Personal data

- Say in your privacy statement that you keep who sent what, and why.
- Activity is read from the submissions themselves. Deleting them, or their retention, removes it.
- A submission that was made anonymous no longer names its contact.
- The contact itself stays in Sulu until you delete it there.

## Contacts in another CRM

A developer can keep people somewhere else by implementing `Crm\Application\People\PeopleInterface`
([Contacts in another CRM](../developer/extending/people-elsewhere.md)).
