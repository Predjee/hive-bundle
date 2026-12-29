# Tickets and the door

> **Who is this for:** whoever organises something people register for, and the volunteers at the entrance.
> **What you will know:** how a registration becomes a ticket, how to scan it with a phone, and what to do when something is off.

A concert, a walk of four evenings, a fair, a swimming pool with season passes: people register with a [form](building-forms.md), and come. A ticket says who may come in. A developer
switches the part on with `tickets.enabled: true`, see [Configuration](configuration.md), and gives your role the right with
`bin/adminconsole yiggle:hive:grant-rights`. After that you choose per form.

```mermaid
flowchart LR
    Register["Somebody registers,<br/>and pays if it costs money"] --> Mail["The confirmation brings<br/>a code for each person"]
    Mail --> Show["On a phone<br/>or on paper"]
    Show --> Door{"Scanned<br/>at the door"}
    Door -->|Green| In["Come in"]
    Door -->|Red| Why["Not, and why:<br/>in already, cancelled,<br/>another day"]
```

## Let a form give tickets

Open the form, go to *Settings*, and switch on *Give tickets*.

| Setting | Choose |
|---------|--------|
| *One ticket for* | Every registration, or everybody in a question: the participants somebody adds, or the number of people they fill in |
| *How often does a ticket let somebody in?* | *Once* for a concert, *once a day* for a walk or a festival of more days, *as often as they like* for a season pass |
| *Days to complete it* | Such as 4 for four evenings. The door then shows who did them all, for the medals |
| *Valid from* and *until* | When the doors open and when it is over. An evening that ends after midnight belongs to the day it started: a new day begins at five in the morning |

With names in the question, such as *First name* and *Last name* per participant, each ticket has its own name. Otherwise it has the name of who registered.

Who registered before you switched it on gets a ticket too, within a minute. They have no mail with it yet: open a submission and choose *Send the confirmation again*.

## What people get

The page after sending or paying has a button to their tickets, and so does the confirmation mail, with up to eight of them as pictures. The page shows a code per person, with the name, to hold up on a phone or to print. The link works
for as long as the registration is kept, so let the [time you keep submissions](submissions.md#retention-and-purging) be longer than a season pass.

Somebody lost the mail? Send the confirmation again, or find the name at the door.

## At the door

Open *Tickets* and press *Open the door*. It works on any phone with a browser; the camera needs a site with https, and asks for permission once.

1. *Scan with the camera* and hold a ticket in front of it. A scanner that types works too, and so does typing the code.
2. **Green: come in.** With a high tone, so you can look at the person instead of the screen.
3. **Red: not**, with a low tone twice, and why. *Already in, since 19:42* is a ticket somebody passed on, or a picture of it.
4. Something to know shows with the name, such as *Still to pay: €15.00* for who pays at the door. They may come in: you decide.
5. Nothing to scan? Type a part of the name under it, and press *Let in*.

*Undo* takes back a scan by mistake. *Block* stops a ticket, such as of somebody who does not come after all; that needs the right to delete.

More phones can work at one entrance, or at several: each hears within five seconds who came in anywhere, and the server lets nobody in twice.

### No connection

Go on scanning. The phone has the list and judges by itself, and tells the server when the connection is back, also after you closed the screen. In that time another door
does not know who came in here. When somebody did get in twice that way, the screen tells you afterwards who.

Open the door screen before the queue starts, while there is a connection.

## Afterwards

*Download the list* gives everybody with the number of days they came, the first and the last visit. The filter *Did them all* shows who earned the medal.

## When something changes

| What happens | What the ticket does |
|--------------|----------------------|
| You cancel the registration, or give all the money back | It does not let anybody in any more |
| You give a part of the money back | Nothing. Block the ticket it was for |
| You correct a name | The ticket has the new name. The code stays, so what was printed still works |
| You take somebody out of the registration | Their ticket is cancelled |
| The answers are erased after the time you keep them | The names go too. When they came stays, without a name |

## Rights

The permission *tickets* (`yiggle.hive.tickets`) is enough for a volunteer: they see names, kinds and who is in, and no other answers, addresses or amounts paid. *View* looks,
*Edit* lets in, *Delete* blocks. Give them a role with only that.

## What it is not

It has no turnstiles, seats with numbers or time slots, and people cannot pass a ticket on by themselves. A place per time works with a question for the time, with a maximum per answer.

## See also

- [Forms](building-forms.md): questions, participants and a maximum number of places.
- [Payments](payments.md): what it costs.
- For developers: [something the door has to know](../developer/extending/door-notes.md).
