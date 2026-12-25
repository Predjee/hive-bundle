# Shop glossary

> **Who is this for:** developers and reviewers working on the `Shop` context.
> **What you will know:** every shop term, the word editors and visitors see, and which slice owns it.

This describes the shop as it is designed; none of it is in the code yet. The reasons are in
[ADR 059](../../adr/059-what-the-shop-owns-beside-the-catalogue.md), the catalogue's words in its
[glossary](../catalog/glossary.md).

| Term | EN | NL | What it is | Owner |
|------|----|----|------------|-------|
| Sellable item | (never shown) | (never shown) | A variant, or a product without variants. The only thing with a price, stock or a place in a cart. | Catalogue |
| Price | Price | Prijs | What one unit costs in the shop's currency, in cents, with VAT, or without in a shop for businesses only. | Shop |
| Earlier price | Lowest price of the last 30 days | Laagste prijs van de afgelopen 30 dagen | Shown beside a reduced price; worked out from the price history, never typed. | Shop |
| For sale | For sale | Te koop | The item is active and has a price. | Shop |
| Tax category | VAT rate | Btw-tarief | Standard, reduced, second reduced, zero or exempt; set on the product, a variant may differ. | Shop |
| Kind of supply | What is it? | Wat is het? | Goods, a service, a digital product or an event. It decides whose VAT applies, and only goods are sent. | Shop |
| Stock on hand | In stock | Op voorraad | Units that are there and not yet sold. | Catalogue |
| Hold | (never shown) | (never shown) | Units set aside for an order that is being paid, until a moment. | Shop |
| Left | Only 2 left | Nog 2 beschikbaar | On hand minus holds. | Shop |
| Cart | Cart | Winkelwagen | What a visitor wants to order. Reserves nothing. | Shop |
| Checkout | Checkout | Afrekenen | A form of the kind *checkout*, built by the editor. | Shop |
| Delivery address | Delivery address | Afleveradres | Where goods go when it is not the billing address. | Order |
| Shipping method | Shipping method | Verzendmethode | A way to get the order, with a price per zone: sent, or picked up. | Shop |
| Zone | Countries | Landen | A named list of countries a price applies to. | Shop |
| Fulfilment | To send, Sent, Ready for pick-up, Picked up | Te verzenden, Verzonden, Klaar om op te halen, Opgehaald | How far the goods of a paid order are. | Shop |
| Withdrawal | Withdraw from the purchase | Aankoop herroepen | A consumer's notice that they want out of the purchase within the legal period. | Shop |
