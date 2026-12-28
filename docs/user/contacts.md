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

## Remember and follow up

On the tab **Activity**, *Write a note* keeps what you want to remember about somebody: what you agreed on the phone, or what they like. Choose a day at *Follow up on* and it
shows under *Contacts > Follow-up* too, with what is late on top, until you mark it as done.
With more than one editor you can also choose who comes back to it. *Follow-up* shows what is for you or for anybody first, and what is for a colleague below it.

Everybody who may see contacts reads the notes. The person can ask for them too: they are in *Download everything*, and go when you erase somebody.

## Give people a label

Sulu's contacts have *Tags*. Give somebody one, such as *Press* or *Dealer*, and make a [group](#groups) of everybody who has it. A group can decide on prices, on what a page shows
and on what a form asks.

## How contacts are made

```mermaid
flowchart TD
    Sent([A form is completed]) --> Out{"Is this form<br/>left out?"}
    Out -->|Yes| None["No contact"]
    Out -->|No| Mail{"An email address<br/>in it?"}
    Mail -->|No| Hand["No contact,<br/>choose one by hand"]
    Mail -->|Yes| Known{"Do we know<br/>the address?"}
    Known -->|Yes| Same["The contact there is.<br/>Its name stays"]
    Known -->|No| New["A new contact"]
    Same --> Act["Shows on Activity"]
    New --> Act
```

- When a form is completed; with an online payment, once it is paid.
- By email address, in capitals or not. Somebody with a second address becomes a second contact.
- With the first and last name from the form. A contact that exists keeps its name, so a correction of yours stays.
- Without an email address nobody is linked, as a name does not tell who somebody is.

## Add people from a list

*Contacts > Import* takes a CSV file, such as an export of your mailing tool or a list from Excel.

1. Choose the file. Hive guesses what each column is; correct it, or leave a column out.
2. Give everybody a tag when you like, such as *Newsletter 2026*, to make a [group](#groups) of them.
3. Did they agree to mailings? Switch it on and write what they agreed to and where. That is kept as your proof with each of them.
4. *Add*. Afterwards you read how many were added, how many were known and which lines have no valid email address.

Somebody is known by their email address. A contact that exists keeps its name, address and phone number; only what is empty is filled in. Who withdrew from mailings here
stays withdrawn, whatever the list says. The file itself is not kept on the site.

## What customers change themselves

With the [customer account](account.md) on, customers change their own name, main address and main phone number. You see it on the contact, and in Sulu's activity log.
Other addresses and numbers you added stay. Their email address is how they log in, so only you change that.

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

*Contacts > Groups* holds people who have something in common: who bought a product, sent a form, has a label, spent a certain amount, or has not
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

Say in your privacy statement that you keep who sent what, and why.

**Somebody asks what you know about them.** Open their *Activity* and choose *Personal data > Download everything*: a file with their
contacts, their mailing choices and every submission.

**Somebody asks to be forgotten.** Choose *Personal data > Erase everything…*. Submissions, uploads, mailing choices and the contact go for
good, also from Sulu's trash and activity log. Orders that were paid or invoiced stay for your books without the answers; the order
itself keeps the name and address it was sold to, so one that is still open can be sent. Somebody who logs in to this admin
keeps their contact.

Forms that make no contacts are not part of this. Search those with the command in [Submissions](submissions.md#personal-data-requests).

**Nobody asks.** Submissions go after their retention. Their contact stays until you remove it, or run this now and then:

```bash
bin/console yiggle:hive:forget-contacts --dry-run    # see the number first
bin/console yiggle:hive:forget-contacts --months=12
```

It removes contacts the bundle made at least that long ago, of whom no submission is left and who said no yes to mailings. Contacts an
editor added stay.

## Contacts in another CRM

A developer can keep people somewhere else by implementing `Crm\Application\People\PeopleInterface`
([Contacts in another CRM](../developer/extending/people-elsewhere.md)).
