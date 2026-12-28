# Customer account

> **Who is this for:** editors who want customers to find their own orders, and site builders who switch this on.
> **What you will know:** how customers log in, what they see, and how to show content to some customers only.

With `account.enabled` on, your site has a page *My account*. It needs [Contacts](contacts.md), as it shows what belongs to a contact.

## How somebody logs in

```mermaid
sequenceDiagram
    actor Customer
    participant Site as My account
    participant Mail as Their mailbox
    Customer->>Site: fills in an email address
    Site-->>Customer: "Look in your mail", for every address
    alt we know the address
        Site->>Mail: a link, once, for 15 minutes
        Customer->>Site: opens the link
        Site-->>Customer: logged in for 30 days
    else we do not
        Site->>Site: sends nothing and does not say so
    end
```

They fill in their email address and get a mail with a link. The link works once, for 15 minutes. There is no password to forget, and
nobody has to register: who ordered before the account existed sees those orders too.

The page says the same for every address, so nobody can find out who your customers are. An address you do not know gets no mail.

A browser stays logged in for 30 days (`account.days`), or until the customer logs out.

## What they see

![My account: orders with the parcel and the invoice, the wish list and their details](../images/account.jpg)

- **Orders:** what, when, how much, whether it is paid and sent, with *Pay now*, *Follow the parcel* and their invoices. An order has a page with
  its lines and addresses, what was paid back, *Order again*, and the way to withdraw from it or to [return something](returns.md) when that is possible. *Order again* puts what is still for sale in the cart,
  at today's prices.
- **What you sent us:** other forms, but only those you choose. Turn on *Settings > Customer account > Show in the account of who sent it* on
  the form. Leave it off when a form is about somebody else, such as a report about a colleague: whoever has that email address would see it.
- **My details:** their name, address and phone number, which they change themselves, stopping mailings, and everything you keep about them as a file.

Somebody with two addresses sees everything once you merge the two contacts.

## In the checkout and the mails

Who is logged in finds their name and address filled in, as they saved it in the account or gave it with their last order, and can change it. The mails about an order link to the
account.

## Put it on your site

Your developer adds `{{ hive_account_link() }}` to the header. The page itself is at `/_hive/en/account`, with your own language, or at [an address of your own](../developer/extending/addresses.md).

It takes the look of your site. When you want more of your own, ask your developer to put the parts of the account on an ordinary page: you then write the
texts, choose the pictures and decide what comes where, as on any page
([Make it your own](../developer/extending/account.md#make-it-your-own)).

## Show content by what somebody bought

Sulu can show a block, page or picture to one *target group* only. Hive adds two rules to it:

- **Hive: logged in**
- **Hive: in a group of contacts**, such as everybody who bought a product

An example: accessories for who bought a coffee machine.

1. *Contacts > Groups > Add*: *Bought something*, *One of these products*, the machine.
2. *Settings > Target groups > Add* in Sulu: add a rule with *Hive: in a group of contacts* and choose that group. Set how often it is
   assigned to *each hit*, so somebody who buys today sees it today.
3. On the page, open the settings of the block, turn on its target groups and choose the new one.

Keep in mind:

- It works for who is logged in. Everybody else sees what is meant for no target group.
- A visitor is in one target group at a time: the one with the highest priority that fits.
- Use it for what is useful to somebody, not for what others may not see. A visitor can change the cookie Sulu remembers the group in.

Target groups come with Sulu but are off in a new project. Your developer registers `SuluAudienceTargetingBundle` with its routes and
cache, as in [Sulu's documentation](https://docs.sulu.io/2.x/bundles/audience_targeting.html).

## If something does not work

- **No mail arrives.** Check the mailer and the Messenger worker with `bin/console yiggle:hive:check`; the mail is sent on the queue.
- **The link goes to the wrong site.** With more than one domain, set Symfony's `framework.trusted_hosts`. Without it the link goes to
  `DEFAULT_URI`, as an address in a request can be made up.
