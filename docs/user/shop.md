# Selling products

> **Who is this for:** editors who sell what is in the catalogue, and the developer who switches the shop on.
> **What you will know:** how a product gets a price, what visitors see, and how the cart behaves.

The shop sells the products of the [catalogue](catalog/products.md). A developer switches it on with
`yiggle_hive.shop.enabled`; it needs `catalog.enabled` and `commerce.enabled`, see [Configuration](configuration.md).

## Start here

```mermaid
flowchart LR
    Who["Who you are<br/>Business settings"] --> Product["A product with a price<br/>Catalogue > Products"]
    Product --> Deliver["How you deliver<br/>Shop > Delivery"]
    Deliver --> Checkout["A checkout online<br/>Shop > Checkout"]
    Checkout --> Open([Your shop is open])
```

*Sales > Orders* is empty at first and says what to do before the first order can come in: fill in who you are, add a product with a price, say how
you deliver and set a checkout online. Each step opens where you do it and is ticked off when it is done. When all four are, *See the shop*
opens the page with everything you sell. Put a link to that page in the menu of your site.

## Give a product a price

1. Open the product under *Catalogue > Products* and fill in *Price*. A product with a price is for sale; without one
   visitors see it but cannot order it.
2. A variant that costs something else gets its own price in the variants' table. *As product* means it costs what the
   product costs.
3. *VAT rate* and *What is it?* only need an answer when the product is not a normal good at the standard rate.

Prices are with VAT, unless the [business settings](shop-settings.md) say that you sell to businesses only. Change many
prices at once with *Change products* or the [import file](catalog/import-export.md).

When you lower a price, visitors see the lowest price of the 30 days before beside the new one. The shop works it out;
you type only the new price. Another period, or none: `shop.lowest_price_days`. The price per kilo, litre or metre shows too, see
[Selling by the rules](selling-rules.md#price-per-kilo-litre-or-metre).

### What a customer pays in the end

```mermaid
flowchart TD
    Price["Price of the variant,<br/>else of the product"] --> Lowest{"The lowest that counts<br/>for this customer"}
    Sale["Sale, while it lasts"] --> Lowest
    Group["Agreement with their group"] --> Lowest
    More["Agreement for more at once"] --> Lowest
    Lowest --> Promo["Promotion over the cart<br/>3 for 2"]
    Promo --> Code["Discount code"]
    Code --> Delivery["Delivery, unless free<br/>from this amount"]
    Delivery --> Total["Total of the order"]
    Total --> Card["Gift card pays<br/>what it can"]
    Card --> Pay["What is left is paid online"]
```

Each of these is explained below. The tax is worked out per line, over what is really paid for it.

## Put products in the sale

On a product, under *In the sale*:

1. *Sale price or percentage*: an amount such as `9.95`, or a percentage off such as `20%`. It goes for every variant that costs more; one that is
   cheaper already keeps its price.
2. *From* and *Until*, in the time zone of the [business settings](shop-settings.md): leave *From* empty to start at once, and *Until* empty to end
   it yourself.

The price itself stays as it is, and comes back by itself when the sale ends. Visitors see the sale price, the lowest price of the time before it
and the last day. For many products at once: *Change products > Put in the sale*.

To end a sale, empty *Sale price or percentage*. A product has one sale at a time; plan the next one when this one is over. Lists and the search show
a sale within five minutes after it begins or ends, and the cart and the checkout at once.

## 3 for 2, and the second at half price

Under *Shop > Promotions*, *Add* one. Customers need no code; the cart works it out.

| Promotion | *Of how many units* | *Percentage off the cheapest* |
|-----------|---------------------|-------------------------------|
| 3 for 2 | 3 | 100 |
| Buy one, get one free | 2 | 100 |
| Second at half price | 2 | 50 |

The *Name* is what customers read beside the price and in the cart, in each language. *For whom* and *On what* work as with
[price agreements](#prices-for-a-group-or-for-more-at-once), and *From* and *Until* say how long it lasts.

- Different products count together: with 3 for 2 on all socks, three different pairs are two to pay, and the cheapest is free.
- A unit counts for one promotion. Of two that cover the same products, the one that saves most goes first.
- It comes on top of a sale or an agreed price. A discount code comes off what is left to pay.
- Who is one unit short reads so in the cart: *Add 1 more to get: 3 for 2*. It shows only when there is another one in stock and it really saves more.
- On the order and the invoice, the units for less are a line of their own, so a refund pays back what each unit cost. The packing slip counts them together.

When a customer sends one of three back, *Refund > Part of it* shows what was paid per line, so also which units were free. You choose which amount goes back.

It counts in the cart. Products somebody chooses in a form that is no checkout cost their own price.

## Prices for a group, or for more at once

Under *Shop > Price agreements*, *Add* one:

1. *For whom*: everybody, or a group from *Contacts > Groups*, such as wholesale customers. Groups need the
   [contacts and the customer account](account.md) to be switched on.
2. *On what*: everything you sell, some categories or kinds of products, or some products.
3. *What it costs then*: a price such as `8.50`, or a percentage off such as `10%`. *From how many units* starts at one; add a line for who orders more
   at once, such as 10% from 10 units and 20% from 50.

The lowest price that counts for a customer wins: agreements do not add up, with each other or with a sale, and none makes a product dearer. A discount
code comes off the agreed price.

- **For everybody** the product's page says what one costs from how many units, and the cart counts with it. It starts at two units; for one unit, put
  the product in the sale, so visitors read what it cost before.
- **For a group** customers see *Your price* once they are logged in, on every page with prices, and pay it. Others keep seeing the usual price. Filters
  on price and what search engines read go by the usual price too.

Products in a [form](building-forms.md) that is no checkout cost the customer's price for one unit, whatever number is asked.

When you [enter an order for a customer](#order-for-a-customer-on-the-phone), choose above the cart whose prices they pay.

## The old price, struck through

Whenever a customer pays less, the higher price is beside it, struck through: in lists, on the product, in the cart and in the checkout. The cart also says
what they save together.

| Why it is cheaper | What is struck through |
|-------------------|------------------------|
| A sale, or a lower price | The lowest price of the 30 days before (`shop.lowest_price_days`) |
| A price for a group | What everybody pays |
| More at once | What one costs |
| A promotion | What the units cost without it; in the cart and the checkout only |

A price agreement for everybody from one unit is simply your price, so nothing is struck through. To show a reduction, put the product in the sale.

## What the visitor sees

![A product page: the price, a promotion, and a name for each mug](../images/product-page.jpg)

- **On a product's page**: the price, a quantity and *Add to cart*. With variants, the visitor chooses one first.
- **In the cart**: a line per product with its price today. A changed price is said, and so is a product with fewer
  units left than the visitor wants. What is sold out or no longer for sale stays visible until the visitor removes it
  and does not count in the total. *Continue shopping* leads back to all products.
- **In your site's header**: a link to the cart with the number of products, once your developer adds
  `{{ hive_cart_link() }}` to the site's template.
- **Under the cart**: *Goes well with your order*, see below.

![The cart: three mugs with a name on each, and one of them free](../images/cart.jpg)

A cart reserves nothing: units are set aside when the order is placed. The cart is kept in the visitor's browser with a
cookie, set when the first product is added, for 30 days after the last change (`shop.cart_days`).

A cart holds at most 50 different products, and 999 units of each.

## Offer what goes with it

Who buys brake discs needs pads too. Say so once per product, and the shop offers them.

1. *Catalogue > Setup > Properties > Add*: a property of the kind *Linked products*, named as visitors should read it, such as *You
   also need*. Make more when they mean something else, such as *Spare parts* or *Parts that fit*.
2. Add it to the product type, and choose it under *On the product page > Offer with it in the cart*. Only one property can have that
   place; the others show on the product page only.
3. On a product, pick the products that go with it. For many at once, use *Change products* or the
   [import file](catalog/import-export.md), with article numbers.

The product page shows each of these properties as a row of products with picture and price. The cart shows at most four products
that go with what is in it (`shop.cart_offers`). It leaves out what is in the cart already, sold out or not for sale. *Add* puts one in the cart at once;
a product with variants says *Choose* and opens its page.

The shop fills that up by itself with what customers buy together: once two products are together in three paid orders of the last year (`shop.bought_together`), each has
the other under *Often bought together* on its page, and the cart offers it. What you link yourself always comes first. Your developer can let something else recommend, with
`BoughtTogetherInterface`.

### Not today: a wish list, and a mail when it is back

- **Wish list.** Every product has *Keep on my wish list*. The list stays in the browser for 180 days, and belongs to the customer once they log in to the
  [account](account.md), where it has a page of its own. Print `{{ hive_wish_list_link() }}` beside the cart in your site's header.
- **Order it anyway.** Fill in *Sell when sold out* at a product or variant, for what you make or buy on order. Customers go on ordering and read in about how many
  days it comes, also in the cart. The order says how many are still to come in, which is not the same as sold out.
- **Back in stock.** A product or variant that is sold out asks for an email address instead of an order. As soon as it has stock again, everybody who asked gets one
  mail, and their address is gone. Units of an order that was never paid count too, within the hour.

- **The cart by mail.** *Go on later or on another device* below the cart mails a link that opens it in any browser, for 30 days, at the prices of that day.
- **A reminder**, when you switch it on with `shop.cart_reminder_hours`: one mail about a cart that was left, only to customers who are logged in and agreed to
  mailings, with a link to stop them. Many countries ask for that consent, so nobody else gets one.

The list and the address are part of what somebody downloads or has erased. Switch them off with `shop.wish_list` and `shop.stock_alerts`.

It works one way: linking pads to a disc does not link the disc to the pads.

Does something fit something else, such as a part a car? Then let visitors choose what they have: [Parts that fit a
car](catalog/examples.md#parts-that-fit-a-car).

## Reviews

Only customers who bought a product write about it: from *Write a review* at an order in their account, once it is sent or collected, or from a mail. Switch that mail on
with `shop.review_request_days`; it goes only to customers who agreed to mailings, and not about an order that was cancelled, refunded or withdrawn from.

*Shop > Reviews* shows new ones first. Open one to show it with the product or not, and to answer it. The product's page then shows its stars, the reviews and that they come
from customers, and tells search engines the rating. Show critical reviews too: many countries forbid leaving them out. Switch it all off with `shop.reviews`.

## Sell something to download

An e-book, a pattern or a course: the customer pays and downloads it at once.

1. Make a property of the kind *Images or files*, such as *File*, and add it to the product type. Choose it there at *What a customer downloads after paying*.
2. Put the file or files on the product, or on a variant for a file of its own, such as PDF and EPUB.
3. Choose *Digital* at the product's kind of goods, so no address or delivery is asked and the tax is right.

The mails about a paid order have a button to the files, and so has the order in the customer's account. The link in a mail works for a year; the account always has a
new one. Without payment there is nothing to download, and once you refund it not any more. A new version of the file is there for who bought it before too.

The file never shows on the website: its address in the media library stops working for visitors, and so does every picture Sulu makes of it. So do not use the same file as a
free download somewhere else, or as the picture of the product. Do you sell photos? Upload a small copy to
show.

## Sell products as a set

A gift box, or a kit with everything for a job, is a product with a price of its own. At *In this set* you add what is in it: search by name or article number and say how
many. For a small and a large box, make two variants, each with its own contents.

- There are as many sets as the parts are enough for, so you count only the parts. Selling a set takes its parts from the stock, and a refund puts them back.
- The page of the set shows what is in it, and what that costs separately when it is more.
- The order, the mails and the packing slip say what is in it, as it was when the order was placed.
- Something you sell only in sets stays in the catalogue without a price of its own.

In a file, the column `set_parts` holds the parts as `2 x MUG-BLUE; 1 x TEA-GREEN`.

## Something made for the customer

For a name on a mug or a message on a card, open the product, go to *Price* and fill in *What should the customer write?*, such as *Name to engrave*, in each language of
your site. Say how long it may be and whether it has to be filled in.

The customer writes it above *Add to cart*: who orders three mugs gets three fields, and can still change each one in the cart. When it has to be filled in, the cart asks for
what is missing before the checkout. For more than twenty at once there is one field for all of them. What they
wrote is on the order, in the mails, on the invoice, on the packing slip and in the export.

- Does it cost extra? Make a variant *With a name* with its own price, and fill in the question on that variant only.
- What is made for one customer can often not be sent back. Set *Withdrawal* on the product to match the law where you sell.

## What people wait for

*Shop > Waiting for stock* shows how many people asked for a mail when something is back, with the most wanted on top. Open the product and add stock: they get their mail by
itself.

## Gift cards

Money for later: somebody buys a card, or you give one, and the code pays an order on the cart.

**Sell them.** Make a product, such as *Gift card*, with a variant for every amount. Switch on *This is a gift card* and choose the tax without a rate, as the tax is due when
somebody orders with it. Who buys one gets the code by mail as soon as it is paid,
worth its price before a discount. Refund a card and it stops; the order warns you when a part
of it was spent. Was the email address wrong? *More actions > Correct the details…* sends the card to the right one,
with a new code, so whoever got the first mail cannot spend it. A card that was used already keeps its code.

**Give one.** *Shop > Gift cards > Add*, with what it is worth and, when you like, an email address the code goes to. *What happened with it* names that address.

**Pay with one.** As soon as there is a gift card, the cart has *Pay with a gift card*. The card pays what it can and the rest is paid online; what is left on the card stays for
a next time. A card covers all of it? Then nothing is asked. The checkout has to take payments online, and a customer who pays afterwards by transfer cannot use a card with it.

**Refund.** What was paid online goes back first, the rest goes back on the card by itself. The order says how much a card paid, and warns you when that card
is blocked or has ended.

A card is a way of paying and no discount: the order, its tax and its invoice stay the same. In the sales report, selling a card counts as a sale without tax, and
ordering with it as a sale of what was ordered. With `shop.gift_card_months` the cards you sell end after a while; the law of your country may ask for a minimum.

## Google Shopping and price comparison

Give Google Merchant Center, Meta or a comparison site this address, with your own domain and language: `https://example.com/_hive/en/products.xml`. It lists everything that can be
ordered, each variant on its own, with price, sale price, stock and picture, and is made again every hour. With several websites each has its own, with the
products it shows.

Those sites find a product best by its brand and barcode. Make a property for each and choose them in the product type, at *Brand* and *Barcode*. A field your site
needs besides, such as Google's own category, is [one small class](../developer/extending/README.md): `ProductFeedFieldsInterface`. Switch the feed off with
`shop.product_feed`.

## Let visitors order

1. *Shop > Checkout > Add*, give it a name and a language, and save. The questions a shop needs are already there: name,
   address, *Deliver to another address*, delivery, remarks and the terms. Who you sell to, in the
   [business settings](shop-settings.md#tax), decides whether it asks a company name, a VAT number and a country.
2. The menu opens it at once from now on. On *Steps and fields*, open *I agree to the terms and conditions* and fill in the link to your terms. What keeps the checkout from working well stands above the steps. Change, add or
   remove questions like on any form.
3. On *Payment*, choose how visitors pay. The currency is the one of the [site](configuration.md); leave it.
4. Set the status to *Online*. The cart now has a *Checkout* button.

The arrow at the top left shows all of them, with *Add*. Make one checkout per language; a visitor gets the one in their language, else another that is online, with the products in their own
language. `yiggle:hive:check` says when none is online, when a language has none, when two share one and when the currency differs.

The checkout is yours to shape: add steps, questions, extras with a price, rules and mails without a developer. [Your order flow](order-flow.md) shows all of it, with an
example from beginning to end.

### Ask only what this order needs

The checkout is a form like any other: move questions, make steps, show one question after the answer to another. It can also look at
what the shop knows already. Say you sell car parts and shampoo, and only want the licence plate with parts:

1. Add the field *What we already know*, under *Advanced*, above the question. Under *What to look at* choose *The cart*.
2. Add a text question *Licence plate* and make it required.
3. Give that question the rule *The cart* · *includes* · *products in Parts*.

Who orders shampoo never sees the question. A rule on a step skips the whole step, and a rule on a choice hides that choice.

| Look at | For example |
|---------|-------------|
| The cart: categories, with what is below them, and product types | An engraving text with jewellery, a date for a delivery by lorry, a birth date with wine |
| The groups of the customer, once logged in ([contacts](contacts.md)) | An order number of their own for resellers |

Visitors do not see the field, not on the page, not in their mail and not in the summary. You do, in the order and the export, and in the
mail to you with *Include in admin email* on. When the cart changes on the way, the rules follow.

The last button says *Order and pay*. In the EU a shop's button has to say that ordering means paying, so keep that
meaning when you choose other words. See [Selling by the rules](selling-rules.md) for what else the law asks, per country.

- **Changed meanwhile.** When a price rose or fewer units are left between the cart and the last button, nothing is
  ordered. The visitor goes back to the cart and sees what changed.
- **Units.** An order holds its units while it is being paid, for as long as places on a form
  (`capacity.reservation_minutes`). An order you let customers pay later takes its units at once; cancel it to get them
  back.
- **VAT.** Goods follow the address they go to. A business abroad with a valid VAT number and a customer outside the EU
  pay the price without VAT.
- **After ordering.** The customer gets a confirmation with what they ordered. The cart is emptied when the order is
  paid, or placed to be paid later; after a failed payment everything is still in it.

Orders come in under *Sales > Orders*, see [Handle orders](#handle-orders).

## Let customers pay afterwards

In several countries, the Netherlands among them, a shop may not make a consumer pay everything in advance. Have it
checked for yours, and offer at least one of these:

- **Through Mollie: Klarna, Billie or in3.** Switch the method on in your Mollie dashboard. The checkout sends Mollie what
  is bought and the customer's name, address and email address, which these methods ask for; Mollie then offers them by
  itself. You are paid by Mollie. Riverty and Billink, which are paid only once you confirm the parcel, are not supported.
- **By bank transfer or in cash.** On the checkout's *Payment* tab, switch on *Businesses may pay by bank transfer after the
  invoice*, and below it *Everyone may, also consumers*. You carry the risk. *Mark as paid…* on the order once the money is
  in. *Up to an order of* limits that risk: a larger order has to be paid online. With *Send an invoice?* on *When the order is placed* the customer gets an invoice with a payment term, and
  reminders if you want.
- **When it is collected.** The same, with a pick-up method that has *Get it ready before it is paid*.

An order waits under *Not paid* until its money is in. With *Get it ready before it is paid* on the delivery method, an
order by transfer or in cash is also under *To do* at once. An order paid online always waits for its payment.

## Choose how goods are delivered

Under *Shop > Delivery*, add a method for each choice a customer has, such as *Home delivery, 1 to 2 days* and *Pick up
in Utrecht*. The checkout asks for one when something in the cart has to be sent.

- **What it costs.** One price per group of countries, with an amount from which it is free. A price without countries is
  for every country without a price of its own. The customer sees only the methods that go to their address. When none
  does, they cannot order goods.
- **By weight.** Fill in *Up to how many kilos* and add the same countries again for the next weight: € 4,95 up to 2 kg, € 6,95 up to 10 kg. The lightest
  that fits counts, and a method is not offered for what is too heavy. Choose in *Catalogue > Setup > Product types* which property says what a product weighs; without one its
  contents count when they are weighed, else nothing.
- **VAT.** Delivery follows the products, the highest rate among them when they differ. Choose a rate yourself when your
  country has other rules.
- **Label and tracking.** With a [shipping service](#labels-and-tracking), choose here which carrier takes it.
- **Pick up** costs nothing. Goods collected in your shop carry your own VAT, whoever buys them.
- **Discount codes** lower what is bought. Switch off *No discount on delivery* on a code to lower delivery too.
- **Turn off** a method you stop with instead of deleting it: earlier orders then keep showing its name.

Without a method, goods are sent for free and nothing is asked. `yiggle:hive:check` says so, and warns when a checkout
does not ask for delivery.

### Labels and tracking

Connect a shipping service and sending an order makes its label, gives the customer the link to follow the parcel, and tells you when it is delivered.

1. A developer installs one. Sendcloud is ready-made, for PostNL, DHL, DPD, UPS and many more: see
   [its README](https://github.com/Predjee/hive-bundle/blob/main/packages/hive-sendcloud/README.md). A shop in the Netherlands can take
   [MyParcel](https://github.com/Predjee/hive-bundle/blob/main/packages/hive-myparcel/README.md), one in Germany with its own contract
   [DHL Paket](https://github.com/Predjee/hive-bundle/blob/main/packages/hive-dhl/README.md). For another, see
   [Shipping services](../developer/extending/shipping-services.md). To look around first, switch on `shop.practice_carrier`: its labels say that they are for practice.
2. Fill in the address of your business under *Hive settings > Business settings*. It is the sender on the label.
3. Under *Shop > Delivery*, choose at *Label and tracking* how each method is sent.

*Mark as sent…* now has *Make the label with …*, on by default. The label opens in a new tab to print, one per sheet of 100 by 150 mm. For the parcels of a whole day, **Select** the
orders and choose *Sent or ready*: the labels open together. Below the order you read where the parcel is, and find the label again.

- When the carrier refuses, for example because a postal code does not exist, you read why, and nothing is sent.
- *Not sent after all* and *Take back the last parcel* call the label off.
- Orders that wait already use the service too, as soon as their delivery method has one.
- Without a label from the service, turn the switch off and paste a link yourself.

**Pick-up points.** Choose a way to send with *(to a pick-up point)*, on a delivery method of its own such as *Collect near you*. The checkout then offers the shops and lockers near the
customer's address, with how far they are. When the service gives no answer, customers see your other methods.

## Handle orders

![Orders to do on the left, and what to get ready for whom on the right](../images/orders.png)

*Sales > Orders* opens with what you still have to do: paid orders to send or to get ready. The other views are *Not paid*,
*Ready for pick-up*, *Done* and *All*. Search by name, email address or order number: that looks in all orders, until you choose one of these yourself. An order from any form shows here
once it holds a product.

For your bookkeeping, *Sales > Revenue and VAT* adds up what you sold and gives every order as an Excel or CSV
file: see [Revenue and VAT](revenue.md).

Choose an order to see where it goes, how many of what to get ready with the article numbers, and what the customer
wrote. *Packing slip* opens a page to print, in the customer's language and without prices.

Do you get the goods of many orders off the shelves at once? [Order picking](picking.md) makes one list of them, in the order of your shelves.

For the parcels of a whole day, choose **Select** and tick the orders:

- *Packing slips* opens them as one document, a page per order.
- *Sent or ready* finishes them in one go: what has to be delivered is sent, what is picked up is ready. You choose
  whether every customer gets the mail. An order that was finished, cancelled or paid back meanwhile is left as it is, and
  you read how many. To give a parcel its tracking link, open the order itself.

- *Mark as sent…* moves the order to *Done*. Add the link to follow the parcel, and leave *Tell the customer by email* on
  to mail it.
- Does it go in parts, as something is still to come? Lower the numbers in *Mark as sent…* to what goes in this parcel. The customer reads what is in it and
  what follows, and the order stays *To do* with what is left. Every parcel has its own link. Is the rest not sent at all? Then turn *The rest follows later*
  off, and the order is done. *Take back the last parcel* corrects a mistake.
- Is something not there any more? Refund it on the same page: it goes off the list of what to send, and an order with nothing left to send is done.
- *Ready for pick-up…* tells the customer the order can be collected. *Picked up* moves it to *Done*.
- *Not sent after all* puts it back.
- Did the customer give a wrong address? *Correct the address…* changes where it goes until the order is sent: on the packing slip, on the label and in a connected
  system. The invoice stays as it is, and so does the country, as the delivery costs and the VAT belong to it.
- Did no mail arrive? *More actions > Correct the details…* puts the email address right and sends the confirmation again.

The checkout's *Emails* tab holds the words of both mails under *Mails about the order*, for example your address and
opening hours for who comes to collect. Leave them empty for the standard texts.

A service is never something to send, so an order of only services is under *All*. An order that is cancelled or fully
refunded is no longer to do. Cancelling or refunding asks whether the products go back in stock;
cancelling proposes it as long as nothing was sent. Cancelling pays nothing back by itself. The order says how much money you still have,
until you refund it. The customer gets a mail when *Mail when a submission is cancelled* is on, as it is for a new checkout.

A payment can arrive after somebody else bought the last one. The order then says which product is short. Send it later,
or refund it.

### The states of an order

An order has two: whether the money is in, and where the goods are. They do not wait for each other more than they have to.

```mermaid
stateDiagram-v2
    state "The money" as Money {
        state "Not paid" as Open
        state "Money back, all of it" as Back
        [*] --> Open
        Open --> Paid: paid online, or Mark as paid…
        Open --> Cancelled: you cancel it, or the payment never came
        Cancelled --> Paid: paid after all
        Paid --> Back: Refund money…
    }
    state "The goods" as Goods {
        state "To send" as Send
        state "To get ready" as Get
        state "Ready for pick-up" as Ready
        state "Picked up" as Picked
        [*] --> Send: goes to an address
        [*] --> Get: is collected
        Send --> Sent: Mark as sent…
        Sent --> Send: Not sent after all
        Get --> Ready: Ready for pick-up…
        Ready --> Picked: Picked up
    }
```

- Goods are *To do* once the order is paid, or at once with *Get it ready before it is paid* on the delivery method.
- An order in parts stays *To send* until the last parcel. With a shipping service each parcel also says where it is: *under way*, *at the pick-up point*, *delivered*.
- An order of only services or files has no goods to send.

Who hears what, and when:

| Moment | Customer | You |
|--------|----------|-----|
| Ordered and paid | Confirmation, with the invoice, files or gift card when there are any | Mail to your organisation; the order is under *To do* |
| Ordered, to be paid later | Confirmation, with an invoice when you send one | Mail to your organisation; under *Not paid*, and under *To do* when it may go before it is paid |
| Payment left open | A reminder, when you switch it on | Under *Not paid* |
| Payment failed | A mail, when you switch it on | Under *All*, as cancelled, until they try again |
| Sent, in parts too | Mail with what is in it and the link | |
| Ready for pick-up | Mail | |
| Money back | Mail, with the credit note when you send invoices | |
| Withdrawn | Mail with the date and time | The order is under *To do* |
| A return announced | Mail with the number and how to send it | Mail; under *Sales > Returns* |
| A return arrived | Mail | Under *Sales > Returns*, to refund |
| A product runs low | | Mail, when you set *Running low at* on its product type |

### Order for a customer on the phone

*New order* in the toolbar of *Sales > Orders* opens the shop in a new tab with an empty cart. Choose products and fill in the checkout as the customer
would; the bar above it says you do it for a customer. Your own rules apply, such as what is in stock and where you deliver. A captcha and the limits
on how often somebody can order do not.

The last step asks how the customer pays, when the checkout takes online payments:

- **With a link to pay.** The customer gets a mail with it. Until they pay, the order stands under *Not paid*, with the same link beside it to send in
  another way. Its units are kept for them as long as for any payment, and looked at again when they open the link. Change the words of the mail under
  *Payment > Payment mails* of the checkout.
- **Outside the site.** Paid already, or later by transfer or cash. Record the money on the order as usual.

When some customers have [their own prices](#prices-for-a-group-or-for-more-at-once), choose above the cart whose prices count, such as *Wholesale*.

Then you are back in the admin at the order, which says who entered it. One click on *New order* is for one order. It needs the right to change
submissions.

### When the order is in another system too

A developer can connect the system you already use, such as WooCommerce, Shopify or an ERP. Every order then goes there by itself, and
the order here says so: *This order is in WooCommerce too, as 1042*, with a link to open it there. A delivery or email address you correct here is corrected there as well.

- *On its way* means it goes there within a few minutes.
- When the system does not answer, Hive keeps trying. After three tries the order is under *To do*, so you know.
- When the system refuses an order, you read why. Solve that there, then click *Try again now*.

Money goes back from here, with *Refund*: a refund made in the other system does not reach the customer's payment.

## Let customers withdraw online

Whether a customer may withdraw, for how long and who pays for sending back is the law of their country, or what you offer yourself. A consumer
in the EU has 14 days for most online purchases, and a shop has to offer withdrawing online there. Hive names no period to your customers: write yours in the
terms, or in a *Text / image* on the checkout with a rule on the country. Do you not need it where you sell? Then add no withdrawal form,
and no link shows anywhere.

1. *Shop > Withdrawal > Add*, give it a name and a language, and save. It asks a name, the order number, the email
   address and which products, and has a second step to confirm. A reason may not be required.
2. Set the status to *Online*, once per language of your checkouts.
3. Ask your developer to put `{{ hive_withdrawal_link() }}` in the footer of the site. The link is in the mails about an
   order without that, and on the cart as long as the page has it nowhere else.

Do you sell to countries with and without this right? With `shop.withdrawal_countries` only the customers of the countries you name get the link in the
mails about their order. The cart and the footer keep it for everybody, as nobody has said where they live there.

The customer gets a mail with what they sent and the date and time. A withdrawal with the number and the email address of
an order shows on that order, under *Sales > Orders > To do*, until you choose *Mark as settled* or refund all of
it. Nothing is refunded by itself. A withdrawal no order matches, for example because of a typing error in the
number, is under *Shop > Withdrawal > Submissions* and in the mail to your organisation; the customer sees no difference, so nobody can find out which orders exist.

*Withdrawal* on a product says that something cannot be sent back, such as what is made to order. Visitors read it below
*Add to cart*, and you read it when a customer withdraws anyway.

Did the order go out already? Then a [return](returns.md) starts by itself, and the customer reads how to send it back.

## Sell products in another form

A registration can sell a shirt or a lunch without a cart. Add a *Choice with price* field and pick a list under
*Options from*:

- *Shop: products in …* offers everything in a category and below it.
- *Shop: products of type …* offers every product of a type.

Each product, or each of its variants, is one choice with the price, VAT and stock from the shop, and always up to date.

With *Presentation* on *All choices in view, with their pictures*, each choice shows the product's picture, or that of the variant.
Switch on *Multiple choices possible* to let somebody pick several.

What is sold out stays visible and cannot be chosen. A choice sells one unit; for more, use the cart. A list holds at most
200 products, so choose a small category. The form's currency has to be the shop's, else the list is empty.
