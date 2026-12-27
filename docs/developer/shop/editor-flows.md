# Shop editor flows

> **Who is this for:** developers building the shop admin, and reviewers checking a screen against its task.
> **What you will know:** what a shop owner does, in order, and on which screen.

This describes the shop as it is designed; none of it is in the code yet. The rules of the
[catalogue's flows](../catalog/editor-flows.md) apply.

## 0. The reference task

*Sell the T-shirt that is already in the catalogue.* On the product's page the editor fills in a price per variant, or
one price for all, and saves. The product page shows the price and *Add to cart*. No other screen is needed once the
shop is set up.

## 1. Open the shop, once

1. *Business settings* asks what every shop needs: who the seller is, prices with or without VAT, where is sold.
2. *Shipping*: a method (*Sent by post*), its countries and price, and optionally from which amount it is free; or
   *Pick up*.
3. *Checkout*: the form that comes with the shop works as it is; the editor adds questions in the form builder.
4. The setup check names what is still missing, such as active products without a price.

## 2. Change prices

One product on its page, many through *Change products*, everything through the import file. A lower price asks whether
to show it as a reduction; the earlier price is filled in by the shop.

## 3. Handle an order

1. *Orders* opens on what has to be sent.
2. The order shows what to pack and where to; *Mark as sent* takes a tracking link and mails the customer.
3. *Refund* picks the items and asks whether they go back in stock.

## 4. Handle a withdrawal

The order shows that the customer withdrew, from which items and when. The customer already has a confirmation. The
editor refunds when the goods are back: when the order went out already, a return for everything starts by itself.

### Take a return in

*Sales > Returns* opens the order. *It arrived* asks how many came and can be sold again; *Refund…* counts the money, with the delivery when nothing stays with the customer.

## 5. What the visitor does

Choose a variant, *Add to cart*, change numbers in the cart, *Checkout*, pay, and follow the order from the mail. Every
step works without JavaScript.
