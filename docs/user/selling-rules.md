# Selling by the rules

> **Who is this for:** editors who sell to consumers, in one country or in many.
> **What you will know:** what Hive takes care of, what only you can fill in, and how to show each country its own texts.

This page is no legal advice. Laws differ per country and change; have your texts, terms and checkout checked for every country you sell to.

Whoever runs the shop writes the terms and the notices; Hive ships none, as they differ per shop and per country. What it does is show and send yours
to the right customers, and say what is missing.

Hive does not tie your shop to the law of one country. It knows where you sell, from *Who you sell to* in the
[business settings](shop-settings.md) and the countries under *Sales > Delivery*. `bin/adminconsole yiggle:hive:check` compares the shop with the
rules it knows for those countries, and says for which it knows none. The rules of the EU, Iceland, Liechtenstein and Norway are built in, also
for a shop outside it that delivers there. A developer adds those of [another country](../developer/extending/market-rules.md).

## Show each country its own text

A notice, terms or a warning is a question of country and language, so you decide where it shows:

1. On the checkout, add the field *Text / image* above the last button. Type the text, with links, or choose a picture. Its label is the heading.
   *Show only the heading* keeps the page short: the rest opens on a click.
2. Only for some countries? Give it the rule *Country · is · …*, or *The cart · includes · …* for some products. It follows the answers.
3. Under *Settings > Emails > Extra texts*, add a text with *Files to attach*, such as your terms as a PDF, with the same rule. The files go with the
   confirmation, so the customer can keep them.

One checkout per language gives every language its own texts and files.

## What Hive does

| Subject | What happens by itself | What you do |
|---------|------------------------|-------------|
| The order button | It says *Order and pay* | Keep that meaning when you change it |
| The overview | What is ordered, delivery, tax and total are beside the form, and on a phone right above the last button | |
| A reduced price | Shows the lowest price of the 30 days before | Another period: `shop.lowest_price_days`; `0` shows none |
| Price per kilo, litre or metre | Shows beside the price | Tell how much is in it, see below |
| Withdrawing online | A form in two steps, a link in cart and mails, a mail with date and time | Add it: [Let customers withdraw online](shop.md#let-customers-withdraw-online) |
| Tax | Prices with or without, per country and kind of product | Your tax details in the [business settings](shop-settings.md) |
| Paying afterwards | You can offer it | [Let customers pay afterwards](shop.md#let-customers-pay-afterwards) |
| Personal data | Kept as long as you choose, and exported or erased on request | [Submissions](submissions.md), [Contacts](contacts.md) |

## Price per kilo, litre or metre

Many countries ask for it with packaged goods, the EU among them.

1. *Catalogue > Setup > Properties > Add*: a property of the kind *Measurement*, such as *Contents*, with its unit.
2. Add it to the product type and choose it under *On the product page > Contents, for the price per kilo, litre or metre*.
3. Fill it in on the products, or per variant when sizes differ.

A bag of 250 g for € 2.50 then also says *€ 10.00 per kg*, in lists and on its page. Your developer chooses other units, such as pounds, with
`shop.price_units`.

## Selling to consumers in the EU

- **The notice on the legal guarantee.** Since 27 September 2026 a shop with goods shows the official EU notice before the order, and the customer
  gets it to keep ([Regulation (EU) 2025/1960](https://eur-lex.europa.eu/eli/reg_impl/2025/1960/oj)). The European Commission offers it in every
  language; its look and words may not be changed, so Hive does not draw it. Add it to the checkout as above with *Text / image*, with a link to the
  page its QR code leads to, and to *Files to attach*.
- **The GARAN label** is for products whose maker guarantees free of charge that they last longer than two years. Add the maker's label to the
  product's pictures or its description.
- **Who made it, and is it safe?** The offer names the maker with a postal and an electronic address, for a maker outside the EU also who is
  responsible inside it, and the warnings in the customer's language
  ([Regulation (EU) 2023/988](https://eur-lex.europa.eu/eli/reg/2023/988/oj), article 19). Make properties such as *Maker* and *Warnings*, of the kind
  *Long text* and per language, and add them to the product type. With *Required* on, a product without them is not shown.
- **Withdrawing.** Products that cannot be sent back, such as what is made to order, get *Withdrawal: not possible* and say so on their page.
- **Who you are.** Name, address, email address, registration and VAT number belong on your site, for example in the footer.

## Cookies and what the browser keeps

For your privacy and cookie statement. None of these follows visitors across sites.

| Name | Kind | What for | How long |
|------|------|----------|----------|
| `hive_cart`, `hive_cart_units`, `hive_cart_locale` | Cookie | The cart, the number beside its icon and its language | `shop.cart_days` after the last change |
| `hive_account` | Cookie | Staying logged in to the account | `account.days` |
| Session cookie of the site | Cookie | The answers of a form in progress | Until the browser closes |
| `hive_fit` | Browser storage | What the visitor said to have, to show what fits | Until the visitor changes or clears it |
