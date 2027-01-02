# Tickets and the door

> **Who is this for:** whoever organises something people come to, and the volunteers at the entrance.
> **What you will know:** how to say what a ticket opens, how people get one, how to scan it with a phone and sell at the door, and what to do when something is off.

A concert, a festival of three days, a walk of four evenings, a pool with cards of ten, a museum with times: they all work the same way. An **event** has things you check,
such as the entrance or each day, and **tickets** that each open some of them, once, a number of times or as often as people like. A developer switches the part on with
`tickets.enabled: true`, see [Configuration](configuration.md), and gives your role the rights with `bin/adminconsole yiggle:hive:grant-rights`.

```mermaid
flowchart LR
    Event["An event:<br/>what you check, and<br/>what each ticket opens"] --> Form["Chosen in a form"]
    Event --> Shop["Bought in the shop"]
    Event --> Till["Sold at the door"]
    Form --> Code["A code for<br/>each person"]
    Shop --> Code
    Till --> Code
    Code --> Door{"Scanned<br/>with a phone"}
    Door -->|Green| In["Come in"]
    Door -->|Red| Why["Not, and why"]
```

## Set up an event

Open *Tickets* and press *New event*. Choose what it is like; everything can be changed after.

| It is like | Starts with |
|------------|-------------|
| One evening | One entrance, everybody comes in once |
| Several days | Two days, a ticket for each and one for all of it |
| Every day again | Once a day, with who did all four |
| A card of ten | Ten times, valid for a year |
| A season pass | As often as they like, for a year |
| Times to choose | Only at the time they chose, with a number of places each |

Then there are two lists.

**What you check** is everything that is checked by itself: the entrance, the Friday and the Saturday, backstage, a drink. Give it hours when it has any; an evening that ends after
midnight belongs to the day it started, as a new day begins at five in the morning.

**Tickets** are what people can get. For each of the things you check, choose what the ticket does: nothing, once, once a day, a number of times, or always.

| You want | Do this |
|----------|---------|
| Day tickets and a weekend ticket | Check each day by itself. The Friday ticket opens the Friday, the weekend opens both |
| A card of ten | One ticket that opens the pool ten times, with *Days it is valid* on 365 |
| Two drinks with a ticket | Check *Bar*, and make a ticket *Two drinks* that *comes on top of a ticket*. It goes on the same code |
| A family ticket with one code | A ticket that opens the entrance five times. The door says how many are left |
| A backstage pass | Check *Backstage*, and open it with one kind of ticket |
| An audio guide, a programme or a lunch | Make a ticket that *comes on top of a ticket*. It opens *No* at the entrance by itself, or one ticket would let two people in. The door shows it below the name |
| A water park that only goes with the park | Check it by itself, and make a ticket that *comes on top of a ticket* and is there *Only with a ticket*. A form refuses it without one |
| An early price | Two tickets: one that is *On sale until* the first of March, one that is *On sale from* then. *How many there are* ends it sooner |
| Not more than 60 on the balcony | *How many there are* on that ticket. It counts the site, the shop and the door together |

**Do you want to know who left?** With *Scan who leaves too?* a phone at that place scans in or out. *They may come back in that day* is for a park or a festival: who goes for a sandwich
comes back on the same ticket, and a season pass that is inside brings in nobody else. *It has a start and a finish* is for a walk: who started and has not finished shows as *On the way*,
and a day counts for the medal when somebody finished it.

A change counts for tickets people have too, so a Friday that starts an hour later needs no new tickets. What somebody has a ticket for cannot be removed; switch it off on the site
instead.

### Planning

With *Only at the time they chose* on something you check, people choose when they come. *Planning* says when that can be.

1. **The usual week.** Say per day from when to when you are open, for how many people, and in times of how many minutes. Leave the minutes empty for one time a day. *Other hours on other
   days* adds a line, such as the weekend. It goes on by itself: every night another day comes within reach.
2. **A period** that differs, such as the summer holidays: longer hours, more places, an *Extra per ticket*. A new one starts with what counts then, so you only change what is different.
3. **One week or one day.** Click the week in the strip at the top and press *Change only this week*. For a private party, make a period of one day and remove its hours: closed.

The shortest period counts: a day goes before a season, a season before the usual week. The list beside the week shows that order, and the strip which weeks are not as usual.

**What happens to who has a ticket?** Nothing. When you close a day they have a ticket for, nobody else can choose it, and the planning lists them with *Tell them*. Click a time in the week to
change only that one: its places, when it is, or whether people can choose it. What you change there stays when the planning changes.

**A part with times of its own.** In a park people choose a day, and for the water park in it a time. Switch on *Has its own times* for the water park; it then has a planning of its own. It is one
ticket with one code: the gate looks at the day, the water park at the time. When somebody moves to another day, their time for the water park moves along to the same hour.

**A park, where the hour does not matter?** Switch on *People choose a day, not an hour*, or leave the minutes empty to show your opening hours.

**A busy day costs more?** Give those days an *Extra per ticket*, such as 7.50 in the holidays. Everybody of a family pays it; what is free stays free, and an extra costs the same on any day. A
part with times of its own has none: what it costs is the price of the ticket that opens it.

### When times run through each other

Times may overlap, such as 10:00 to 12:00 and 11:00 to 13:00. Each has its own places, so between 11:00 and 12:00 both groups are inside. The planning says so while you enter such hours, in case it
is a mistake.

**Only so many fit in?** At *How many at the same time*, below the planning, set the most people that can be inside at once, such as what the fire brigade allows. Hive then counts all times that
meet, on the site, at the door and when somebody changes their time, and sells no more than fit in at the busiest moment. The week shows *Full* at a time that has places of its own left and where
nobody fits in any more.

**A new time every quarter of an hour, and people stay two hours?** Put 120 at *Minutes somebody stays*. It counts from the start of their time. Leave it empty and they leave at the end of it. Nobody
is sent away at the door for staying longer.

| Example | Places at each time | At most inside | Minutes somebody stays |
| --- | --- | --- | --- |
| Museum, new visitors every 15 minutes | 20 | 120 | 90 |
| Pool, sessions of two hours that overlap | 60 | 100 | empty |
| Concert, one time | 800 | empty | empty |

A part with times of its own has a maximum of its own: the water park can be full while the park is not.

**Two parts at the same hour?** Ask the time of each part in a step of its own. Somebody who chose the pool at 14:00 then reads *At the same time as Pool, 14:00 – 15:00* at the times of the
climbing wall that clash. They can still choose it: in a family one swims while the other climbs. In one step together, or in a group where everybody chooses their own, it does not say so.

### More about the planning

*Minutes early* is how long before their time the door lets people in.

**Moving a time** moves everybody who has a ticket for it, and every door hears it. They do not know yet, so press *Tell them*.

**Somebody cannot make it?** With *Hours before that people can change it themselves* on 24, they choose another time on the page with their tickets until a day before: with everybody they
came with, when there is room and it costs the same. They get a mail with the new time, and the old places are free for somebody else. Leave it empty and they cannot; whoever stands at
the door still can, with *Another time* beside their name.

## How people get one

### In a form

Add a question of the type *Choice with price*, and under *Options from* choose the tickets of your event. The names, prices and places come from the event, and what is sold
out cannot be chosen. In a [group](building-forms.md) such as *Participants* everybody chooses their own, and each gets a code with their name.

**The quick way:** open the event, and under *Sell them on the site* say how people choose and press *Make the form*. It asks what this event needs: a calendar when people choose a day or a time, the
tickets with their prices, a time for each part that has its own, and who they are. The confirmation goes to their address. Look it through, choose the [look](configuration.md#a-look-for-one-event) if
you have more, put it online and place it on a page. Everything in it can be changed, as in any form.

**How do people choose?** That is a setting of the question, and the same form can look like four things:

| Looks like | Set it to | For |
|---|---|---|
| Tickets with a number beside each | On the group: *How people fill it in* > *A number of each choice* | A concert, a festival, the tickets of a park |
| A calendar with what each day costs | On the question with the days or times: *A calendar, for days* | A park, a museum |
| Tiles | *Small tiles, such as times* | The times of one day |
| Person by person | *Row by row*, with a name | A walk, a school that pastes its list |

With a number beside each, every ticket is in the name of who orders. What *Comes on top of a ticket* goes on the first of the others. To make it look like your event, see
[Styling](styling.md#what-is-for-sale).

For times, add another question with the times of the event. Asked once, the whole family comes at that time and takes a place each. When there are many days, ask for the day in an earlier
step with the list of days; the times then are only those of that day. A part with times of its own has its own list, which follows the day in the same way. Do some times cost more? Ask for the time in a step before the tickets, so people see what each ticket costs then.

**A school or a club with a list?** Open the group and switch on *People can paste a list*. Whoever registers copies the rows from a spreadsheet, or chooses a CSV file, and everybody gets a ticket
of their own. You can do it for them: under the submissions of the form, *Fill in for somebody*. A guest list goes the same way.

Does everybody get the same? Then there is nothing to choose: open the form, go to *Settings* and switch on *Give tickets*.

| Setting | Choose |
|---------|--------|
| *What they get* | A new event with the name of the form, or a ticket of one you have |
| *One ticket for* | Every registration, or everybody in a question: the participants somebody adds, or the number of people they fill in |

Who registered before you switched it on gets a ticket too, within a minute. They have no mail with it yet: open a submission and choose *Send the confirmation again*.

### In the shop

With the [shop](shop.md) on, a ticket has *Products in the shop that are this ticket*, under *More*. Who buys two gets two codes, once it is paid. The price is the one of the product. A
product has no time to choose; sell those with a form.

### Gates that open by themselves

A turnstile or a gate with a reader can let people in by itself, by the same rules as a phone. Press *Gates* at a door, give the gate a name and press *Add the gate*. You see an address and a
key. Send both to whoever installs the gate, with [this page](../developer/extending/access.md). The key shows once.

The gate stays known. For your next event, press *Gates* at its door and switch it on: nobody has to touch the gate. It can work at the doors of several events at once, and the ticket says which
one it is for.

- A gate checks one thing. Does your event have several, such as the entrance and backstage, then choose at *Change* what this door checks.
- Keep somebody near with a phone. A gate cannot let somebody in anyway, and without a connection it stays closed while a phone goes on.
- A gate is gone or its key got out? *Remove everywhere* stops it at once.

### A phone that opens the gate

Is there no reader in the gate, then a phone at the door can open it. Your developer connects the gates of your make once. After that you choose at a door, under *Change*, the *Gate that opens*.
Whoever is let in there walks through. Does the gate not react, then the phone says so and somebody opens it by hand.

## At the door

Switch on *Sells tickets* for a door, and its phones have a button *Sell*. Choose the ticket, how many and how they paid, and let them in right away. For a ticket they need again, such as a card of ten, they scan the code on your
screen with their own phone and keep the page.

The money goes in your cash box, or through your own card machine first: Hive does not talk to it. It counts what came in today, and *Download the sales* gives every sale for the
bookkeeper. These sales are not in *Revenue and VAT*, and get no invoice.

## What people get

The confirmation is about their evening, not about your form: *Your tickets for Night Tide*, with the day, the hours, the place and who comes, and a file that puts
it in their calendar. Write a subject or a text of your own on the *Emails* tab and that comes instead; the ticket stays. The page itself is the ticket: the
event large, when and where, and the code below the line. For an event of more evenings it shows a stamp for each one somebody was there. It wears the
[look](configuration.md#a-look-for-one-event) of the form.

The page after sending or paying has a button to their tickets, and so does the confirmation mail, with up to eight of them as pictures. The page shows a code per person, with what it
opens, to hold up on a phone or to print. The link works for as long as the registration is kept, so let the
[time you keep submissions](submissions.md#retention-and-purging) be longer than a season pass.

Somebody lost the mail? Send the confirmation again, or find the name at the door.

## Connect the phones

Whoever scans needs no account. Open *Tickets*, press *Scan* at the event and make a **door**: its name, the last day it works, and what it checks if that is always the same. A code
appears. Your volunteer scans it with the camera of their own phone, types their name, and that phone is a scanner from then on. Not there yet? *Copy the link* and send it.

| At a door you decide | |
|---|---|
| *What is checked* | One thing, such as backstage, or let whoever scans choose |
| *Works until* | It stops by itself after that night, on every phone |
| *Sells tickets* | Off unless you want it. *Download the sales* says who sold what |
| *Blocks tickets* | Off unless you want it |

Under the door you see whose phones are connected and when each was last there. A phone is lost, or somebody leaves early? Press *Disconnect*: it stops within seconds and forgets the list. The
link went to the wrong person? *Make a new link*: the old one stops working and connected phones go on.

A phone sees the names and tickets of this one event and nothing else of your site: no addresses, no answers, no other events. *Scan with this device* makes the computer you are at a door
too, such as for a desk with a scanner that types.

## At the door

It works on any phone with a browser. The camera needs a site with https, and asks for permission once; from then on it starts by itself. The camera is the screen, with on top how many are
in and below it what you check and the buttons.

1. Is there more than one thing to check? Choose what you check. The phone remembers it.
2. *Scan with the camera* and hold a ticket in front of it. A scanner that types works too, and so does typing the code.
3. **The whole screen green: come in.** With a high tone, so you can look at the person instead of the screen. It goes away by itself, or the next ticket takes its place. It stays when there is
   something to say, such as the time of their water park, or how many times are left on a card; *One more* takes another.
4. **The whole screen red: not**, with a low tone twice, and why. *Another time* is there for who is too early or too late, when there is room.
5. Nothing to scan? *Find a name*, type a part of it, and press *Let in*. *Light on* helps in the dark, on phones that have one.

| It says | It means |
|---------|----------|
| *Already in* – since 19:42 | Somebody passed the ticket on, or showed a picture of it |
| *All used* – last 3 May | The card is full |
| *Not for this* – it is for: Friday | A ticket for another day or door |
| *Too early* – from 14:00 | It is not open yet, or not their time yet |
| *Not valid any more* | It is over, their time has passed or the card is too old |
| *Not a ticket for this* | A ticket of another event, or no ticket at all |

You decide: *Let in anyway* is there for each of these except the last. Not for a ticket that somebody blocked or cancelled. Something to know shows with the name, such as *Still to
pay: €15.00*. *Undo* takes back a scan by mistake. *Block* stops a ticket, such as of somebody who does not come after all.

### Who is inside, and who is still on the way

Where you scan who leaves, choose *Coming in* or *Going out*, or *Start* or *Finish*. Each phone does one of the two and remembers it. On top is how many are inside or on the way now,
people and not tickets, and the filter under *Find a name* gives their names: who to wait for before the last volunteer goes home. *Was not scanned on the way in today* is somebody who slipped through at the start;
*Let out anyway* counts them all the same.

More phones can work at one entrance, or at several: each hears within five seconds who came in anywhere, and the server lets nobody in twice.

### No connection

Go on scanning. The phone has the list and judges by itself, and tells the server when the connection is back. You can close the screen and open it again, also without a connection. In that
time another door does not know who came in here. When somebody did get in twice that way, the screen tells you afterwards who. Selling needs a connection.

Open it before the queue starts, while there is a connection. It keeps who can come today. With thousands of tickets it says that it is still loading the list; scanning works
from the start. Whoever shows up on another day than they chose is looked up, which needs the connection.

## Afterwards

*Download the list* gives everybody with the number of days they came, how often, and the first and the last time. With *Days to complete it*, such as 4 for a walk of four evenings, the filter
*Did them all* shows who earned the medal. *Copy* makes the same event for next year, with its
planning. The usual week goes on at once; give the periods and single days their new dates under *Planning*.

## Tell everybody

It starts an hour later, bring a coat, parking is full: open the event and press *Tell everybody*. Write to everybody with a ticket, to one kind of ticket or to one time. It says how many mails
that are before anything goes out. The mail comes from the sender of the form somebody used, in its look, with a button to their tickets. Who bought at the door gave no address.

**It does not go on?** Switch on *Call it off* on the same screen, for all of it or for one time. Right away the tickets let nobody in and nobody can get one any more. With *Give the money back*
everybody gets what they paid for these tickets, the way they paid, and their mail says how much. The rest of their order stays, such as a T-shirt.

Under *Told before* you see who heard it, how much went back, and what is left for you:

| It says | Do this |
|---------|---------|
| *No mail address: call them* | The form did not ask for one. Open the name to see what they filled in |
| *Pay back €30.00 by bank or in cash* | They paid by bank or at the desk, so no payment provider can send it back |
| *The money did not go back* | The payment provider did not answer. *Try again*; nobody gets a second mail or their money twice |

Somebody who was still paying at that moment, or whose transfer arrives a week later, gets no ticket: they get the same mail, and their money back when you chose that. A payment provider
can take some days over it; the list says *on its way* until it is done, and tells you when it did not work after all.

Calling off needs *Delete* on *Ticket events*, and giving money back the right to refund orders. You cannot take it back: for a new date, *Copy* the event.

## How the sale goes

Open the event and press *Sales*: how many tickets there are and what they cost, per kind with how many are left and how many came, and per day with what was sold at the door beside it. Cancelled
tickets do not count. What came in on the bank, with discounts and fees, is under *Revenue and VAT*.

## When something changes

| What happens | What the ticket does |
|--------------|----------------------|
| You cancel the registration, or give all the money back | It does not let anybody in any more |
| You give the money of one of their tickets back | That ticket is blocked. Where nobody has a row of their own, such as three of the same in the shop, it cannot know which one: block it at the door |
| Their bank takes the payment back | Nothing. The door says so with their name, and you decide |
| You take back a sale at the door | Its tickets do not let anybody in any more, and the places are free |
| Somebody comes at another time | The code stays, and every door knows. Correcting the registration later does not put the old time back |
| You correct a name | The ticket has the new name. The code stays, so what was printed still works |
| You take somebody out of the registration | Their ticket is cancelled |
| The answers are erased after the time you keep them | The names go too. When they came stays, without a name |

## Rights

| Permission | For |
|------------|-----|
| *Tickets* (`yiggle.hive.tickets`) | *View* sees the events and downloads who came. *Edit* makes doors and connects phones; *Add* lets them sell, *Delete* lets them block |
| *Ticket events* (`yiggle.hive.ticket_events`) | Setting up events, their tickets and times: *View* and *Edit* together, *Delete* to remove or call one off |

A volunteer needs neither: their phone is connected with a code.

## What it is not

It has no turnstiles and no seats with numbers, and people cannot pass a ticket on by themselves. The names of tickets are in one language.

## See also

- [Forms](building-forms.md): questions and participants.
- [Payments](payments.md): what it costs.
- For developers: [something the door has to know](../developer/extending/door-notes.md).
