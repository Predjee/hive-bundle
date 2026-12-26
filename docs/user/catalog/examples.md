# Examples: how to set up your catalogue

> **Who is this for:** administrators and site builders who know what they sell and wonder how to put it in.
> **What you will know:** which product types and properties to make for common shops, and what visitors get from them.

Every example uses the same few building blocks; only the words differ. Find the one that looks like your shop, make it, and change the
words. What each choice means is in [Setting up the catalogue](setting-up.md).

| Your shop | Look at |
|-----------|---------|
| Something fits something: parts, cartridges, cases, filters, blades | [Parts that fit a car](#parts-that-fit-a-car) |
| Your own machines, with a serial number | [Spare parts for your own machines](#spare-parts-for-your-own-machines) |
| Sizes and colours | [Clothing](#clothing) |
| Things that belong together | [A set, accessories and what you also need](#a-set-accessories-and-what-you-also-need) |
| You show products and do not sell them online | [A catalogue without a shop](#a-catalogue-without-a-shop) |
| A few products in a registration or a quote | [Products in a form](#products-in-a-form) |

## Parts that fit a car

Visitors choose make, model and engine once. From then on every category shows what fits their car, and each part says whether it fits.

**1. What a car is.** *Catalogue > Setup > Properties*:

| Property | Kind | Visitors can filter on it |
|----------|------|---------------------------|
| Make | One choice | Yes |
| Model | Text | Yes |
| Built | From – to: *Highest value* the current year, *Show as digits* on | Yes |
| Engine | Text | Yes |

These are the questions visitors get, in the order of the product type. A question offers only what still leads to a car, and one with a
single answer is skipped. *One choice* keeps spelling equal and can be translated, up to 500 choices. *Text* suits long lists such as
models: there is nothing to keep up, visitors choose from what the cars have. With *From – to* you type 2012 and 2019 and visitors pick their
year; leave *To* empty for a model still made, and raise the highest value each January. As soon as one car is left, the questions stop.

**2. What a part has.**

| Property | Kind | Settings |
|----------|------|----------|
| Fits | Linked products | *Only products of these types*: Car. *Visitors can filter on it*: yes |
| You also need | Linked products | *Only products of these types*: Part |
| Numbers of the maker | Text | |
| Supplier | Text | *Visitors see it*: no |

Switch on *A product without any fits everything* when you also sell oil or tools under the same type.

**3. The product types.** *Car* with Make, Model, Built and Engine. *Part* with the four above; choose *You also need* under *Offer with it in the
cart*. A car needs no price: it gets a page and cannot be ordered.

**4. Bring them in.** Type a few to try it, then use the [import file](import-export.md). Cars and parts can be in one file, in any order:

```csv
sku;product_type;name@en;make;model;engine;fits;price
CAR-GOLF7;car;Volkswagen Golf VII 1.6 TDI;Volkswagen;Golf VII;1.6 TDI;;
CAR-OCTAVIA;car;Skoda Octavia 1.6 TDI;Skoda;Octavia;1.6 TDI;;
BRK-3120;part;Front brake disc 312 mm;;;;CAR-GOLF7 | CAR-OCTAVIA;59.95
OIL-0530;part;Engine oil 5W-30;;;;;42.50
```

Switch on *Add new choices* to make the makes from the file.

**5. Put the finder where visitors start.** Category pages and the search show it by themselves. For the home page, ask your developer for
`{{ hive_finder('fits') }}` in the template; `fits` is the code of your property, under *Advanced*.

What visitors get:

- **Above a list**: *Choose: Car*. After that the list shows only what fits, with *Show everything* beside it. Their browser remembers the
  car, so the next category starts with it.
- **On a part**: *Does it fit?* with a yes or no for their car, and everything it fits.
- **In the cart**: a note on a part that does not fit their car. They can still order it, as it may be for another car.
- **On a car**: every part that fits it, also for search engines.
- **In the search**: numbers of the maker, with or without spaces.

A visitor can also start with a licence plate; that takes [a small piece of code](../../developer/extending/finder.md#start-with-a-licence-plate).

Need the licence plate or chassis number with an order of parts, to check it? Ask it
[only when there is a part in the cart](../shop.md#ask-only-what-this-order-needs).

**The same with other words**

| You sell | *Car* becomes | with the questions | *Fits* becomes |
|----------|---------------|--------------------|----------------|
| Ink and toner | Printer | Brand, Series, Type | For printer |
| Bicycle parts | Bicycle | Brand, Model, Year (*From – to*) | Fits |
| Phone cases | Phone | Brand, Model | For |
| Filters and bags | Vacuum cleaner | Brand, Type number | Suits |
| Blades and lines | Mower | Brand, Cutting width (*Whole number*) | Fits |
| Coffee pods | Coffee machine | System | Works with |

A product can fit several kinds of things: choose both *Car* and *Van* as product types, or make a second property. Each property has a finder
of its own.

## Spare parts for your own machines

You make coffee machines and sell the parts. The machines are products already, so the parts only point at them.

| Product type | Properties |
|--------------|------------|
| Machine | Series (*One choice*, filter), Voltage (*One choice*, filter), Manual (*Images and files*) |
| Part | For machine (*Linked products*, only Machine, filter), Position on the drawing (*Text*) |

A customer has a serial number, not a model. With [a lookup](../../developer/extending/finder.md) the finder starts with a field for it and asks
your own system which machine it is.

Machines you no longer sell stay active, without a price: their page then still leads to the parts.

## Clothing

| Property | Kind | Per variant | Filter |
|----------|------|-------------|--------|
| Colour | One choice | Per variant | Yes |
| Size | One choice | Per variant | Yes |
| Material | Several choices | Same for all | Yes |
| Fit | One choice | Same for all | Yes |
| Wear it with | Linked products | Same for all | No |
| Care | Several choices | Same for all | No |

The product type *Shirt* **varies in** colour and size, so every combination has its own article number, stock and, when you want, price.
*Make variants* on the product makes them in one go. Choose *Wear it with* under *Offer with it in the cart*.

Do not make a product per colour: visitors then see six times the same shirt in a list.

## A set, accessories and what you also need

One property for each thing you want to say, all of the kind *Linked products*:

| Property | On the product page | In the cart |
|----------|---------------------|-------------|
| Accessories | A row of products | |
| You also need | A row of products | Chosen under *Offer with it in the cart* |
| Replaced by | A row of products, for what is no longer made | |

The name of the property is the title visitors read. A property nobody filled in shows nothing. More is in
[Offer what goes with it](../shop.md#offer-what-goes-with-it).

## A catalogue without a shop

A maker shows its range and wants questions, not orders. Set `catalog.enabled` and leave `shop.enabled` off: there are no prices, no stock
and no cart, also not for editors.

| Property | Kind | Settings |
|----------|------|----------|
| Load capacity | Measurement (*Weight*) | Filter, as a slider |
| Suitable outdoors | Yes or no | Filter |
| Data sheet | Images and files | |
| Certificates | Several choices | Filter |
| Internal note | Long text | *Visitors see it*: no |

Everything about finding works the same: filters, search on article number, and the finder of the first example. Add a form with *Request a
quote* to your page template; see [Building forms](../building-forms.md).

## Products in a form

A registration with a shirt, a lunch or a few extras needs no cart. Make a category *Extras*, put the products in it, and add a *Choice with
price* field to the form with *Options from: Shop: products in Extras*. With *All choices in view, with their pictures* visitors pick from
photos. Price, VAT and stock come from the product. See [Sell products in another form](../shop.md#sell-products-in-another-form).

A choice is one unit. For several of the same product, use the cart.

## Before you type everything in

- **Start with ten products.** Make the types, look at the page and the filters, then import the rest. Changing a kind of property is only
  possible while no product has a value for it.
- **Filter on what people choose by**, four to six properties. A filter for everything helps nobody; a category can offer its own few.
- **One property for one thing.** *Colour* for shirts and mugs is the same property, so a filter over both works.
- **Write names as visitors search.** The name comes first in the search; numbers and synonyms fit in a *Text* property.
