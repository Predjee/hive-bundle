# Warehouse

> **Who is this for:** who puts goods on the shelves and has to find them again, and the developer who switches it on.
> **What you will know:** how to name your places, put goods away, move and count them, and what the shop and order picking do with it.

The warehouse says at once that the coffee beans lie in row A1 on shelf 14, and how many. It is a part of its own: a shop with one cupboard does not need it. A
developer switches it on with `warehouse.enabled: true`, see [Configuration](configuration.md), and gives your role the right with
`bin/adminconsole yiggle:hive:grant-rights`. It needs the catalogue, and works with or without the shop and [order picking](picking.md).

Whoever works between the shelves needs just the permission *warehouse* (`yiggle.hive.warehouse`). Without the right to edit, somebody can look things up and
change nothing.

![Every place, what lies there and how many](../images/warehouse.jpg)

```mermaid
flowchart LR
    In([Goods come in]) -->|"Put on a place"| Shelf["Place A1-14"]
    Reserve["Reserve"] -->|Move| Shelf
    Shelf -->|Move| Reserve
    Shelf -->|"An order is sent"| Out([Customer])
    Out -->|"Sending is undone"| Shelf
    Count["Count"] -.->|"corrects the number"| Shelf
    Shelf -.->|"what came in or was counted"| Stock["Stock you can sell"]
```

## Name your places

1. Open *Catalogue > Warehouse* and choose *Add places*.
2. Give the first code and the last one: `A1-01` to `A1-20` adds twenty places. One code adds one place.
3. *Print stickers* makes a sticker for every place, with its code and a barcode. Search first to print only a part, such as `A1`.

Name places in the order you walk; the lists follow it, and `A-2` comes before `A-10`. A place can be renamed later, and removed once it is empty.

Mark a place as *Reserve* when it holds what does not fit on the shelf you pick from, such as a pallet under the roof. Goods are taken from there last.

## Find something

Scan or type in the search field:

- a **product**, by barcode, article number or a part of its name: you see every place it lies and how many are there;
- a **place**: you see what is on it.

## Put away, move and count

- *Put on a place*: scan the place and say how many. Did they just come in? Then they count in the stock from now on and can be sold. Did they only have no place yet?
  Then the stock stays as it is. Hive proposes the second one when there is more in the stock than on the shelves.
- *Move*: to another place. The stock does not change.
- *Count*: fill in what is really there. Is it a different number? Then the stock changes along, so nobody orders what is gone.

A scanner ends with Enter and jumps to the next field, so your hands stay on the scanner. *What happened to it* lists who did what and when.

Several products can lie on one place, and one product on several.

## What happens by itself

- An order that is sent or collected takes its goods off their places: the places for picking first, in order, and the reserve last. Cancel the sending, and they are back
  where they came from.
- Order picking sends people to the place where the goods are. That also holds for orders of another shop, such as WooCommerce.
- The parts of a [set](shop.md#sell-products-as-a-set) leave their own places.

## When the numbers differ

A product has two numbers: what can be sold, which is the stock of the catalogue, and what lies on the shelves. What is sold and still to send is on the shelf and no
longer for sale; the warehouse takes that into account. When the rest differs, it says so:

- *has no place yet*: the stock knows more than the shelves do. Put it away, or count.
- *more than the stock says*: count the places again.

Nothing is blocked by it. An order with goods that were never put away can be sent, so you can start with one row and do the rest later.

Does your ERP count the stock? Then Hive leaves that number alone and only keeps the places. A product without a stock is not counted; it can have places all the same.
