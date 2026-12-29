# How it all fits together

> **Who is this for:** everybody who meets Hive for the first time, or wants the whole picture before going into one part.
> **What you will know:** which parts there are, what each one needs, and what happens to a product, a form and an order from the beginning to the end.

## The parts

Hive is one package with parts you switch on. A part that is off shows nothing: no menu, no fields, no pages.

```mermaid
flowchart BT
    Forms["Forms<br/>questions and answers"]
    Money["Money<br/>prices, payments, invoices"]
    Catalogue["Catalogue<br/>products and stock"]
    Shop["Shop<br/>cart, checkout, orders"]
    Picking["Order picking<br/>off the shelves"]
    Warehouse["Warehouse<br/>what lies where"]
    Tickets["Tickets<br/>who may come in"]
    Contacts["Contacts<br/>who is who"]
    Account["Account<br/>customers log in"]
    Money --> Forms
    Shop --> Money
    Shop --> Catalogue
    Warehouse --> Catalogue
    Tickets --> Forms
    Contacts --> Forms
    Account --> Contacts
    Picking
```

An arrow means *needs*. Order picking stands on its own, as it can also pick the orders of another shop.

| You have | Switch on |
|----------|-----------|
| A site with a contact form, a registration or a quote | Forms |
| A club, event or course with sign-up and payment | Forms, money |
| A concert, a festival, a pool with cards of ten or a museum with times | The same, with tickets |
| A manufacturer who shows products without selling them | Catalogue |
| A webshop | Forms, money, catalogue, shop |
| A webshop with shelves full of parcels | The same, with order picking, and the warehouse when places matter |
| A shop where customers come back | The same, with contacts and account |
| A warehouse for a WooCommerce shop | Order picking, with [the bridge](https://github.com/Predjee/hive-bundle/blob/main/packages/hive-woocommerce/README.md) |

Your developer switches them on with one command, `bin/console yiggle:hive:install`, now or later ([Installation](installation.md)).

## Where to find it

```mermaid
flowchart LR
    Admin([Admin menu])
    Admin --> MForms["Forms"]
    Admin --> MTickets["Tickets"]
    Admin --> Sales["Sales"]
    Admin --> MShop["Shop"]
    Admin --> MCat["Catalogue"]
    Admin --> MCon["Contacts"]
    Admin --> MSet["Hive settings"]
    Sales --> S1["Orders<br/>Order picking<br/>Returns<br/>Invoices<br/>Revenue and VAT"]
    MShop --> S2["Checkout, Delivery<br/>Promotions, Price agreements<br/>Discount codes, Gift cards<br/>Reviews, Withdrawal<br/>Return settings"]
    MCat --> S3["Products, Categories<br/>Warehouse, Setup"]
    MCon --> S4["People, Groups<br/>Follow-up, Import"]
    MSet --> S5["Business settings<br/>House style<br/>Invoice layout"]
```

*Sales* is the work of every day, *Shop* is how you sell, *Catalogue* is what you sell. You see what your role may see and what is switched on.

## A product: from idea to shop window

```mermaid
flowchart LR
    Setup["Product type<br/>which properties it has"] --> Product["Product<br/>name, texts, pictures"]
    Product --> Variants["Variants<br/>size, colour"]
    Variants --> Price["Price and stock"]
    Price --> Look{"Right in the preview?"}
    Look -->|Not yet| Later["Save, not live yet"] --> Product
    Look -->|Yes| Live["Save and publish"]
    Live --> Site["Its page, categories,<br/>search and filters"]
    Live --> Feed["Google Shopping"]
```

![A product, with its page beside the form](../images/product.jpg)

More: [Setting up the catalogue](catalog/setting-up.md), [Products and variants](catalog/products.md).

## A form: from question to answer

```mermaid
flowchart LR
    Build["You build it"] --> Online["Status Online"] --> Page["On a page of your site"]
    Page --> Visitor["A visitor fills it in"]
    Visitor --> Inbox["Submissions<br/>the inbox of the form"]
    Visitor --> You["Mail to you"]
    Visitor --> Them["Confirmation to them"]
    Visitor --> Other["Another system"]
    Inbox --> Results["Results<br/>all answers added up"]
```

More: [Building forms](building-forms.md), [Submissions](submissions.md).

## An order: from cart to front door

```mermaid
sequenceDiagram
    actor Customer
    participant Site as Your site
    participant Bank as Payment provider
    participant You as You, in the admin
    participant Carrier
    Customer->>Site: puts products in the cart
    Customer->>Site: fills in your checkout
    Site->>Bank: asks for the payment
    Customer->>Bank: pays
    Bank-->>Site: paid
    Site-->>Customer: confirmation, invoice, files or gift card
    Site-->>You: the order is under Sales > Orders
    You->>You: pick it, scan it, pack it
    You->>Carrier: label with one click
    Carrier-->>Site: under way, delivered
    Site-->>Customer: mail with the link to follow it
    Customer->>Site: sees it in the account, orders again or writes a review
```

What you do in it, in pictures:

| | |
|---|---|
| ![The orders that are to be sent](../images/orders.png) | *Sales > Orders*: what is to be done today |
| ![A round past the shelves on a phone or tablet](../images/picking-round.jpg) | *Order picking*: where to walk, how many, and which box |
| ![The boxes of a round, ready to send](../images/picking-boxes.jpg) | *Pack and send*: packing slip, label and mail |
| ![What the customer sees after logging in](../images/account.jpg) | *My account*: what the customer sees |

The states an order goes through are in [Selling products](shop.md#the-states-of-an-order).

## What happens by itself

Mails, invoices for payments that came late, reminders and cleaning up do not make a visitor wait. They are done in the background a moment later.

```mermaid
flowchart LR
    Visitor([Visitor]) --> Site["Your site<br/>answers at once"]
    Site --> Queue[("Queue")]
    Queue --> Worker["Worker<br/>always running"]
    Worker --> Mail["Mails"]
    Worker --> Hook["Other systems"]
    Worker --> Index["Search index"]
    Clock([Every day]) --> Tasks["Reminders, summaries,<br/>overdue invoices, cleaning up"] --> Worker
```

When something in there fails, it is tried again, and after that it waits for you under *Settings > Processing* with the reason beside it. So when a mail does not arrive,
look there first ([Operating](operating.md#troubleshooting)).

## Words you meet

| Word | Means |
|------|-------|
| Submission | One time somebody filled in a form. Every order is one too |
| Reference | The number people can read out, such as `K7M4-Q2XP` |
| Product type | Which properties a kind of product has, such as *Coffee* or *T-shirt* |
| Property | One thing a product has: its weight, its colour, what fits |
| Variant | One version you can buy: red, size L |
| Price agreement | Another price for a group, or for more at once |
| Promotion | 3 for 2, the second at half price: worked out in the cart |
| Checkout | The form that asks what an order needs. You build it yourself: [Your order flow](order-flow.md) |
| Round | A walk past the shelves for several orders at once |
| Place | One spot in the warehouse, with a code and a sticker |
| Credit note | The invoice that takes an invoice back, all or part of it |
| Connection | An address that gets every submission, for another system. Developers call it a webhook |
| Worker | The program that does the work in the background |

## Where next

| You are | Start with |
|---------|------------|
| Building a first form | [Building forms](building-forms.md) |
| Opening a shop | [Selling products](shop.md), then [Your order flow](order-flow.md) |
| Filling the catalogue | [Setting up the catalogue](catalog/setting-up.md) |
| Working in the warehouse | [Picking orders](picking.md), [Warehouse](warehouse.md) |
| Doing the books | [Revenue and VAT](revenue.md), [Invoices](invoices.md) |
| Keeping the site running | [Operating](operating.md) |
| Building on it | The [developer guide](../developer/README.md) |
