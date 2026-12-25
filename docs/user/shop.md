# Selling products

> **Who is this for:** editors who sell what is in the catalogue, and the developer who switches the shop on.
> **What you will know:** how a product gets a price, what visitors see, and how the cart behaves.

The shop sells the products of the [catalogue](catalog/products.md). A developer switches it on with
`yiggle_hive.shop.enabled`; it needs `catalog.enabled` and `commerce.enabled`, see [Configuration](configuration.md).

## Give a product a price

1. Open the product under *Catalogue > Products* and fill in *Price*. A product with a price is for sale; without one
   visitors see it but cannot order it.
2. A variant that costs something else gets its own price in the variants' table. *As product* means it costs what the
   product costs.
3. *VAT rate* and *What is it?* only need an answer when the product is not a normal good at the standard rate.

Prices are with VAT, unless the [shop settings](shop-settings.md) say that you sell to businesses only. Change many
prices at once with *Change products* or the [import file](catalog/import-export.md).

When you lower a price, visitors see the lowest price of the 30 days before beside the new one. The shop works it out;
you type only the new price.

## What the visitor sees

- **On a product's page**: the price, a quantity and *Add to cart*. With variants, the visitor chooses one first.
- **In the cart**: a line per product with its price today. A changed price is said, and so is a product with fewer
  units left than the visitor wants. What is sold out or no longer for sale stays visible until the visitor removes it
  and does not count in the total.
- **In your site's header**: a link to the cart with the number of products, once your developer adds
  `{{ hive_cart_link() }}` to the site's template.

A cart reserves nothing: units are set aside when the order is placed. The cart is kept in the visitor's browser with a
cookie, set when the first product is added, for 30 days after the last change (`shop.cart_days`).

A cart holds at most 50 different products, and 999 units of each.

## Let visitors order

1. *Sales > Checkout > Add*, give it a name and a language, and save. The questions a shop needs are already there: name,
   address, *Deliver to another address*, remarks and the terms. Who you sell to, in the
   [shop settings](shop-settings.md#tax), decides whether it asks a company name, a VAT number and a country.
2. On *Steps and fields*, open *I agree to the terms and conditions* and fill in the link to your terms. Change, add or
   remove questions like on any form.
3. On *Payment*, choose how visitors pay. The currency has to be the shop's.
4. Set the status to *Online*. The cart now has a *Checkout* button.

Make one checkout per language; a visitor gets the one in their language, else another that is online.
`yiggle:hive:check` says when none is online, when two share a language and when the currency differs.

The last button says *Order and pay*. In the EU a shop's button has to say that ordering means paying, so keep that
meaning when you choose other words. Have your terms and these texts checked for your country.

- **Changed meanwhile.** When a price rose or fewer units are left between the cart and the last button, nothing is
  ordered. The visitor goes back to the cart and sees what changed.
- **Units.** An order holds its units while it is being paid, for as long as places on a form
  (`capacity.reservation_minutes`). An order you let customers pay later takes its units at once; cancel it to get them
  back.
- **VAT.** Goods follow the address they go to. A business abroad with a valid VAT number and a customer outside the EU
  pay the price without VAT.
- **After ordering.** The customer gets a confirmation with what they ordered. The cart is emptied when the order is
  paid, or placed to be paid later; after a failed payment everything is still in it.

Orders come in under *Forms*' submissions of the checkout, like any paid form.

## Sell products in another form

A registration can sell a shirt or a lunch without a cart. Add a *Choice with price* field and pick a list under
*Options from*:

- *Shop: products in …* offers everything in a category and below it.
- *Shop: products of type …* offers every product of a type.

Each product, or each of its variants, is one choice with the price, VAT and stock from the shop, and always up to date.
What is sold out stays visible and cannot be chosen. A choice sells one unit; for more, use the cart. A list holds at most
200 products, so choose a small category. The form's currency has to be the shop's, else the list is empty.
