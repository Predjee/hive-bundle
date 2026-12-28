# Picking orders

> **Who is this for:** who gets the goods off the shelves, and the developer who switches it on.
> **What you will know:** how to pick several orders in one round, on a phone, with a scanner or on paper, and how they go out.

Order picking is a part of its own. It works with the orders of the [shop](shop.md), and also without it: with those of WooCommerce, or of
[another system](../developer/extending/orders-to-pick.md). Orders of several shops stand in one list. A developer switches it on with
`picking.enabled: true`, see [Configuration](configuration.md), and gives your role the right with `bin/adminconsole yiggle:hive:grant-rights`.
Without it, orders are sent from *Sales > Orders* as before.

Whoever only picks needs just the permission *picking* (`yiggle.hive.picking`): they see names, products and places, and no amounts, addresses or
answers. The packing slip has the address.

```mermaid
flowchart LR
    Orders["Orders that may go"] --> Start["Start picking<br/>a box per order"]
    Start --> Walk["Walk past the places,<br/>one product at a time"]
    Walk --> Found{"All there?"}
    Found -->|Yes| Walk
    Found -->|Fewer| Short["First boxes first,<br/>the rest is noted"] --> Walk
    Walk -->|Everything picked| Pack["Pack and send, per box"]
    Pack -->|Complete| Sent["Sent: label, mail,<br/>off the shelves"]
    Pack -->|Incomplete| Part["Send what is there"] --> Next["The rest waits<br/>for a next round"]
```

## Say where everything lies

Every product in the catalogue has a field *Place on the shelf*, such as `A-03-2`. The list follows the places in this order, so name them in the order you walk:
`A-2` comes before `A-10`.

- A variant without a place of its own lies where the product lies.
- For many products at once, fill the column `shelf_place` in the [import file](catalog/import-export.md).
- What has no place yet comes last, so you can start without any.

Do you also want to know how many lie where? The [warehouse](warehouse.md) keeps that. Order picking then walks to where the goods are; for what is not put away
there yet, it keeps using the place you filled in here.

## Pick a round

1. *Sales > Order picking* shows the orders that may go out, the oldest first. The first ten are chosen; choose others when you like.
2. *Start picking*. Each order gets a box with a number, and nobody else can start on it any more.
3. The screen shows one product at a time: where to go, what it looks like, how many to take and how many of them go in which box. *I have all 3* brings the next one.
4. With a scanner, scan each product: the screen says in which box it goes and counts along. It reads the barcode, from the property your product type uses
   as *Barcode*, and the article number. Something that does not belong in the round says so.
5. *There are fewer*? Say how many you found. The first boxes are filled first, so as few orders as possible have to wait.

![Six mugs from place A1-15, for three boxes, with the name that goes on each](../images/picking-round.jpg)

What comes after it stands below; *Do this first* when you pass something else on your way. *Pick again* brings back what is done. Under *The orders in this round* you
see what each customer ordered, and *Take out of this round* lets an order wait again with the others.

It works on a phone or tablet, and more people can pick at the same time, each in a round of their own. You can stop halfway: the round waits under *Being picked
now*. *Print the list* puts it on paper.

A [set](shop.md#sell-products-as-a-set) is picked by what is in it. Give the set itself a place when you pack it beforehand; then you pick it as one.

What the customer wants [on the product](shop.md#something-made-for-the-customer), such as a name to engrave, stands with its box.

## Pack and send

Once everything is picked, the second step shows each box with what is in it:

![A box per order, with what is in it and the button to send it](../images/picking-boxes.jpg)

- *Print packing slip* prints what is in the box, with the address. When something was not there, it says what comes later.
- *Send this box* finishes the order, with the link to follow the parcel and the mail to the customer, the same as in *Sales > Orders*. With a
  [shipping service](shop.md#labels-and-tracking), it makes the label and opens it to print. An order to collect gets *Ready for the
  customer* instead.
- *Incomplete*: send what is there, and the rest waits for a next round. The customer reads what is still to come. Or *Take out of this round* and send everything
  later; the order then says *Something was missing* when you choose the next round. In *Sales > Orders* it is *Partly sent*, and says
  what was not on the shelf, so somebody checks the stock or gives the money back.
- *Not needed any more*: the order was cancelled, paid back or sent from another screen in the meantime. Put the goods back on the shelf.

A number that is wrong on the shelf is also wrong in the catalogue: correct the stock on the product, or count its place in the
[warehouse](warehouse.md), so nobody orders what is not there.

Does another shop give no answer for a moment? The screen says so, and a round you are in goes on. WooCommerce takes an order in one go, so there what is
incomplete goes back.

A round that is done is kept for 90 days (`picking.keep_days`).
