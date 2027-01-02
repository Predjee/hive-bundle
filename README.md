<h1>
  <picture>
    <source media="(prefers-color-scheme: dark)" srcset="docs/brand/png/hive-lockup-reversed-256.png">
    <img src="docs/brand/png/hive-lockup-256.png" alt="Yiggle Hive" width="238">
  </picture>
</h1>

[![CI](https://github.com/Predjee/hive-bundle/actions/workflows/ci.yml/badge.svg)](https://github.com/Predjee/hive-bundle/actions)
[![Latest Version](https://img.shields.io/packagist/v/yiggle/hive-bundle.svg)](https://packagist.org/packages/yiggle/hive-bundle)
[![Downloads](https://img.shields.io/packagist/dt/yiggle/hive-bundle.svg)](https://packagist.org/packages/yiggle/hive-bundle)
[![License](https://img.shields.io/github/license/Predjee/hive-bundle.svg)](https://github.com/Predjee/hive-bundle/blob/main/LICENSE)

Forms, payments, a product catalogue and a shop for **Sulu 3**, each switched on only when you need it. It starts with
forms: editors build them in a visual form builder in the Sulu admin, add steps and fields, drag them into place and say
when a field or step shows, without touching code. The website renders them with Symfony Forms. Submissions, mails and
webhooks are handled in the background, so the bundle runs on shared hosting.

| Block | Switch on with | Gives you |
|-------|----------------|-----------|
| **Forms** | always on | Multi-step forms, submissions, mails, webhooks |
| **Money** | `commerce.enabled` | Prices, Mollie, Stripe or payment afterwards, VAT, discount codes, invoices, refunds |
| **Catalogue** | `catalog.enabled` | Products with variants, categories, stock, search and filters |
| **Shop** | `shop.enabled`, with the two above | Prices per product, a cart, a checkout, delivery, orders, returns and withdrawals |
| **Order picking** | `picking.enabled` | Rounds past the shelves for several orders at once, of this shop or another |
| **Warehouse** | `warehouse.enabled`, with the catalogue | Every place on your shelves, what lies there, and what came in, moved and went out |
| **Tickets** | `tickets.enabled`, with forms | Tickets for a day, ten times or a chosen time, scanned at the entrance with a phone |
| **Contacts** | `crm.enabled` | Who sent and bought what, on Sulu's own contacts |
| **Account** | `account.enabled`, with contacts | Customers log in with a link, see their orders, and get content by what they bought |

They are one package, `yiggle/hive-bundle`. A part that is off has no tables, no menu and no services: a site that only picks orders shows nothing of a shop.

![Four sites on the same package: an evening walk, a concert, a coffee shop and a festival](https://raw.githubusercontent.com/Predjee/hive-bundle/main/docs/images/four-sites.jpg)

The same package, four times. What differs is the list of parts, and the look of the site:

| Site | Parts that are on |
|------|-------------------|
| An evening walk: a family signs up at once and pays at once, a ticket each, scanned every evening | forms, money, tickets |
| A concert: a name on every ticket, a limited number of places, scanned once | forms, money, tickets |
| A coffee shop: products, a cart, order picking, accounts | everything except tickets |
| A festival: day and weekend passes of a group, coffees on top and a mug to take home in one order | everything except the warehouse |

![The form builder: a step with its fields, and the step's settings with when it shows](https://raw.githubusercontent.com/Predjee/hive-bundle/main/docs/images/form-builder.png)

> **`main` is 1.0 in development.** For a site that is live today, take the [latest release](https://github.com/Predjee/hive-bundle/releases) and read the documentation of its tag.

The bundle follows [semantic versioning](https://semver.org): build on the types marked `@api`; everything marked
`@internal` may change in any release
([ADR 005](https://github.com/Predjee/hive-bundle/blob/main/docs/adr/005-public-api-boundary.md)). Breaking
changes only come in a major release and are listed in
[UPGRADE](https://github.com/Predjee/hive-bundle/blob/main/UPGRADE.md).

## Packages

`yiggle/hive-bundle` is all of Hive. What connects another system is a package of its own, so you only install the ones you use:

| Package | What it is | Needs |
|---------|------------|-------|
| [`yiggle/hive-stripe`](https://github.com/Predjee/hive-bundle/blob/main/packages/hive-stripe/README.md) | Pay with Stripe | payments |
| [`yiggle/hive-sendcloud`](https://github.com/Predjee/hive-bundle/blob/main/packages/hive-sendcloud/README.md) | Labels and tracking of Sendcloud | the shop |
| [`yiggle/hive-myparcel`](https://github.com/Predjee/hive-bundle/blob/main/packages/hive-myparcel/README.md) | Labels and pick-up points of MyParcel, for a shop in the Netherlands | the shop |
| [`yiggle/hive-assa-abloy`](https://github.com/Predjee/hive-bundle/blob/main/packages/hive-assa-abloy/README.md) | Opens speed gates, and the example for another make | tickets |
| [`yiggle/hive-dhl`](https://github.com/Predjee/hive-bundle/blob/main/packages/hive-dhl/README.md) | Labels and return labels of DHL Paket, for a shop in Germany | the shop |
| [`yiggle/hive-woocommerce`](https://github.com/Predjee/hive-bundle/blob/main/packages/hive-woocommerce/README.md) | Sell or pick for a WooCommerce shop | the shop, or order picking |

All code, issues and documentation are in this repository, the bundle in [`modules`](https://github.com/Predjee/hive-bundle/tree/main/modules) and these five in
[`packages`](https://github.com/Predjee/hive-bundle/tree/main/packages).

## Features

- **Under way in minutes:** one installer, one command for the rights of a role, and a guide in the admin from an empty shop to the first order.
- **An order flow of your own:** the checkout is built in the same builder. Add a step, a question, an extra with a price or a rule on what is in the cart, look at it, and
  publish, without a developer ([Your order flow](https://github.com/Predjee/hive-bundle/blob/main/docs/user/order-flow.md)).
- **Start from an example:** contact, a registration, a quote or a newsletter with its questions in place, or a copy of a
  form you have.
- **Visual form builder:** steps as tabs, a searchable field list, settings next to the field, drag to reorder, a
  problems overview before saving and a preview as visitors see it.
- **Work on a form while it is online:** save changes for later, preview them and publish when they are ready. Every version is kept and can be put
  back.
- **Fields:** text, choices, dates, file uploads, ratings, signatures, consent, content blocks, hidden values and repeatable groups.
- **Calculations:** square metres, nights or the number of packs from earlier answers, with a price per unit.
- **Go on later:** visitors stop halfway through a long form and go on with a link in a mail, on any device.
- **Conditions:** show fields and steps based on earlier answers, built as a sentence, checked again on the server.
- **Mails:** to the site and the customer, with variables, rules per receiver, branding and a test mail.
- **By phone or on paper:** fill in a form or place an order for somebody, and mail them a link to pay.
- **Submissions:** an inbox with search, filters and history, several handled at once, CSV/Excel export, retention per form and personal data requests.
- **Results:** what everybody answered, added up per question, with averages for ratings and numbers.
- **Places and dates:** a maximum number of places, and dates on which the form opens and closes by itself.
- **On your clock, in your currency:** every date you enter or read follows the time zone of the business, whatever the server runs in. One setting says
  what you sell in, and amounts and dates read as in the language of the reader.
- **Webhooks:** signed deliveries with retries and a log per attempt.
- **Operating:** processing dashboard, failed message retry and a `yiggle:hive:check` setup check.
- **Spam protection:** honeypot, timing and rate limits out of the box, Cloudflare Turnstile optional.
- **No frontend build:** Stimulus controllers via AssetMapper, an optional stylesheet, or your own CSS classes
  ([Frontend](https://github.com/Predjee/hive-bundle/blob/main/docs/developer/extending/frontend.md)).
- **Only what you use:** forms, payments, catalogue, shop, order picking, warehouse, tickets, contacts and account are switched on apart. A part that is off has no menus,
  fields, pages or services, and the others work without it.
- **Extensible:** own field types, payment providers, form examples, sections beside a submission, mail variables and
  attachments, completion gates and event listeners, each with a documented [extension point](https://github.com/Predjee/hive-bundle/blob/main/docs/developer/extending/README.md).
- **Known to your coding agent:** with Symfony AI Mate, Claude Code, Codex and others search the guides of your version, read the
  types they may build on and see what your project has on
  ([Working with a coding agent](https://github.com/Predjee/hive-bundle/blob/main/docs/developer/coding-agents.md)).
- **Your own markup:** `bin/console yiggle:hive:template` starts an override with only the block you want to change, and
  the setup check tells you when an update changed its original
  ([Templates](https://github.com/Predjee/hive-bundle/blob/main/docs/developer/extending/templates.md)).
- **Catalogue (optional):** products with properties and variants, changes that wait until you publish them, a choice of websites per product, categories, import and export, changing many at
  once, stock, a live preview while editing, search engine texts, and product, category and search pages in your
  house style, with fast search (also on article numbers) and filters, products that belong
  together, and *what fits my car, printer or machine*. See the [examples](https://github.com/Predjee/hive-bundle/blob/main/docs/user/catalog/examples.md). Off unless `catalog.enabled` is set, and complete without forms or a shop.
- **Money for forms (optional):** prices, VAT, discount codes, invoices and refunds, revenue and VAT per period, country and rate, Mollie built in and Stripe as a package, retry and
  reminder mails, all under one *Sales* menu, with the business settings and the invoice layout under *Hive settings*. Off unless
  `commerce.enabled` is set.
- **Shop (optional):** a price per product and variant, prices for a group of customers and for who orders more at once, promotions such as 3 for 2 without a code, the old price struck through beside every lower one, sales that begin and end by themselves with the lowest price of the last 30 days beside them, a
  cart, a checkout that is a form you can change and that asks only what the cart needs, delivery methods per country and weight, pick-up, paying afterwards, orders with
  a packing slip and tracking link, shipping labels, *delivered* and pick-up points through a shipping service, returns from the announcement to the refund, products that go with what is in the cart, files to download after paying, gift cards, often bought together, engraving and other texts of the customer, product sets, orders sent in parts, products with pictures in any form, a day's parcels finished at once, stock held while someone pays, a mail when it runs low, selling on when it is out with the delivery time beside it, a wish list, *mail me when it is back*, a cart by mail for another device, reviews of customers who bought it, a feed for Google Shopping, and withdrawal by the customer.
  Off unless `shop.enabled` is set. See [Selling products](https://github.com/Predjee/hive-bundle/blob/main/docs/user/shop.md).
- **Order picking (optional):** the goods of several orders in one round, in the order of your shelves and with a numbered box per order, on a phone, with a barcode
  scanner or on paper. What is missing waits for the next round by itself. It works on the orders of the shop, and without it on those of WooCommerce or your own
  system. Off unless `picking.enabled` is set. See
  [Picking orders](https://github.com/Predjee/hive-bundle/blob/main/docs/user/picking.md).
- **Warehouse (optional):** scan a product and see *row A1, shelf 14*. Put goods away, move and count them, and print stickers with a barcode for the shelves. The stock
  follows, order picking walks to where the goods are, and what is sent comes off its place by itself. Off unless `warehouse.enabled` is set. See
  [Warehouse](https://github.com/Predjee/hive-bundle/blob/main/docs/user/warehouse.md).
- **Tickets (optional):** say what a ticket opens and how often: one evening, a day of a festival or all of it, ten swims, a season, two drinks, or a time somebody chose. People choose
  them in a form or buy them in the shop, or you sell them at the door, and everybody gets a code. Any phone at the entrance scans it, without an account and also without a connection: green is come in, red says why not. Several doors
  know the same, and a queue goes on when the connection does not. See who is inside or still on the way, let a busy day cost more, let people move to another time, take a school's list, and
  tell everybody at once when it is called off, with their money back. Off unless `tickets.enabled` is set. See
  [Tickets](https://github.com/Predjee/hive-bundle/blob/main/docs/user/tickets.md).
- **By the rules, per country (optional):** a setup check for what the law asks where you sell (the EU built in, others with one class), texts and
  files per country and language, prices per kilo or litre and withdrawing online. No legal advice. See
  [Selling by the rules](https://github.com/Predjee/hive-bundle/blob/main/docs/user/selling-rules.md).
- **Contacts (optional):** everybody who completes a form is a contact in Sulu, with a tab that shows everything they sent and
  bought, and *was here 3 times before* on every submission. Colleagues leave notes with a day to follow up, and labels group people. A list from elsewhere is imported in a minute. Two contacts of one person are merged, and taken apart again. Organisations are
  filled by their number, and a consent field keeps who may get mailings. *Groups* hold
  who bought a product or has been away for months, always up to date. One button shows or erases everything about
  somebody. Off unless `crm.enabled` is set. See
  [Contacts](https://github.com/Predjee/hive-bundle/blob/main/docs/user/contacts.md).
- **Customer account (optional):** customers log in with a link in a mail, no password, and see their orders, invoices and parcels, those from
  before included, order again, or withdraw. Put its parts on pages of your own, so no two sites look alike. Blocks of a page can be shown by what somebody bought, with Sulu's own target groups. Off unless `account.enabled` is
  set. See [Customer account](https://github.com/Predjee/hive-bundle/blob/main/docs/user/account.md).
- **Your own systems:** products from a PIM such as Akeneo come in through one service, with what the PIM fills in read-only
  for editors ([Products from another system](https://github.com/Predjee/hive-bundle/blob/main/docs/developer/extending/products-from-elsewhere.md)).
  Sell on your own site while WooCommerce, Shopify, an ERP or a till keeps the books: orders go there in the background and are
  tried again when it is down, stock, prices and *sent* come back, and editors see where an order is known
  ([Orders, stock and prices of another system](https://github.com/Predjee/hive-bundle/blob/main/docs/developer/extending/orders-elsewhere.md)).
  WooCommerce is ready-made: `composer require "yiggle/hive-woocommerce:^1.0@dev"`
  ([README](https://github.com/Predjee/hive-bundle/blob/main/packages/hive-woocommerce/README.md)).
  Payments through Stripe instead of Mollie: `composer require "yiggle/hive-stripe:^1.0@dev"`
  ([README](https://github.com/Predjee/hive-bundle/blob/main/packages/hive-stripe/README.md)).
  Sendcloud makes the shipping labels of PostNL, DHL, DPD, UPS and more: `composer require "yiggle/hive-sendcloud:^1.0@dev"`
  ([README](https://github.com/Predjee/hive-bundle/blob/main/packages/hive-sendcloud/README.md)), `yiggle/hive-myparcel` those
  of PostNL, DHL, DPD and UPS from the Netherlands, `yiggle/hive-dhl` those of DHL Paket in Germany, and
  [another carrier](https://github.com/Predjee/hive-bundle/blob/main/docs/developer/extending/shipping-services.md) is one class.
  Any other shop, ERP or till can be connected with one small class, several at once. Hive always comes first and asks them
  only about what it does not price or count itself; what they answer looks like the rest of your site
  ([Connecting another shop or stock](https://github.com/Predjee/hive-bundle/blob/main/docs/developer/extending/another-shop.md)).
  A running site moves in steps, with the old shop finishing its orders
  ([Moving to another PIM or shop](https://github.com/Predjee/hive-bundle/blob/main/docs/developer/extending/switching.md)).

A form has one language; for a multilingual site, create one form per language
([ADR 001](https://github.com/Predjee/hive-bundle/blob/main/docs/adr/001-one-language-per-form.md)).

## Compatibility

| Component    | Supported       | Tested in CI                         |
|--------------|-----------------|--------------------------------------|
| PHP          | 8.4+            | 8.4, 8.5                             |
| Symfony      | 7.4 / 8.x       | 7.4 (lowest and newest), 8           |
| Sulu         | 3.x             | 3.0 (lowest) and newest              |
| Doctrine ORM | 3.x (DBAL 4.5+) | lowest and newest                    |
| Database     | MySQL 8.0+, MariaDB 10.11+ | MySQL 8.0, MariaDB 10.11  |

## Quick start

Starting from a new `sulu/skeleton`? Run `composer require symfony/asset-mapper symfony/doctrine-messenger` first and
load `{{ importmap('app') }}` in your base template; the
[installation guide](https://github.com/Predjee/hive-bundle/blob/main/docs/user/installation.md#starting-from-the-sulu-skeleton)
explains why.

1. Install the bundle and connect it (without Flex, register `Yiggle\Hive\YiggleHiveBundle` in `config/bundles.php`). In `.env.local`,
   set the sender (`YIGGLE_HIVE_DEFAULT_FROM_EMAIL`) and the address of your site (`DEFAULT_URI`), which links in mails start with:

   ```bash
   composer require "yiggle/hive-bundle:^1.0@dev"
   bin/console yiggle:hive:install
   ```

   Until 1.0 is out, `:^1.0@dev` gets the version these pages are about; without it Composer installs the older 0.8.

   Tick the modules you want, choose your house style, and it writes the configuration, and adds the routes, the Stimulus
   controllers, the queue for background messages and the admin. Say yes when it offers to set everything up, and steps 2 and 3 are done.
   Run it again to add a module. In a script:
   `yiggle:hive:install --modules=shop,account --color=#0f766e`.

   ![The installer, with the modules to tick and what each one gives](https://raw.githubusercontent.com/Predjee/hive-bundle/main/docs/images/installer.png)

2. Create the tables:

   ```bash
   bin/console doctrine:migrations:migrate
   bin/console messenger:setup-transports
   ```

3. Rebuild the admin, and answer `n` when it asks to overwrite files:

   ```bash
   bin/adminconsole sulu:admin:update-build
   ```

4. Check that `assets/app.js` imports `./stimulus_bootstrap.js`, so the controllers step 1 registered load.
5. Keep `bin/console messenger:consume async` running (Supervisor, systemd or cron); it sends the mails.
6. Check the setup; every problem comes with its fix:

   ```bash
   bin/console yiggle:hive:check
   ```

7. To add the catalogue later, set `yiggle_hive.catalog.enabled: true`. For search and filters, add a SEAL
   engine (`composer require cmsig/seal-loupe-adapter` on shared hosting) and build the index with
   `bin/console cmsig:seal:reindex --index=hive_catalog --drop`; see
   [Search and filters](https://github.com/Predjee/hive-bundle/blob/main/docs/user/catalog/search.md).
   To add the shop later, set `commerce.enabled` and `shop.enabled` too; [Selling products](https://github.com/Predjee/hive-bundle/blob/main/docs/user/shop.md)
   takes you from a price to the first order.
8. Grant the *Yiggle Hive* permissions to a role, add a form under *Forms*, build its
   steps on *Steps & fields* and set its *Status* to *Online* on *Settings*.
9. Add a form block to your page templates ([how](https://github.com/Predjee/hive-bundle/blob/main/docs/user/installation.md#place-a-form-on-a-page)) and select the form on a page.

The [installation guide](https://github.com/Predjee/hive-bundle/blob/main/docs/user/installation.md) has every
step in full, including the cron lines for shared hosting.

## Documentation

| Guide | For |
|-------|-----|
| [How it all fits together](https://github.com/Predjee/hive-bundle/blob/main/docs/user/how-it-works.md) | The whole of Hive in pictures: the parts, a product, a form and an order from beginning to end |
| [User guide](https://github.com/Predjee/hive-bundle/blob/main/docs/user/README.md) | Installing, configuring, building forms, submissions and operating |
| [Developer guide](https://github.com/Predjee/hive-bundle/blob/main/docs/developer/README.md) | Your first extension in fifteen minutes, every extension point, what happens when, the data model, reference and testing |
| [Architecture decisions](https://github.com/Predjee/hive-bundle/blob/main/docs/adr/README.md) | Why the bundle is built the way it is |
| [UPGRADE](https://github.com/Predjee/hive-bundle/blob/main/UPGRADE.md) | Steps for every release |
| [CHANGELOG](https://github.com/Predjee/hive-bundle/blob/main/CHANGELOG.md) | What changed in every release |

## Contributing

```bash
composer install
composer qa
```

`composer qa` runs ECS, the dependency analyser, Rector, Deptrac, PHPStan, PHPUnit and the JavaScript tests. How the tests are set up is in
[Contributing](https://github.com/Predjee/hive-bundle/blob/main/CONTRIBUTING.md#how-the-bundle-tests-itself).

## License

MIT, see [LICENSE](https://github.com/Predjee/hive-bundle/blob/main/LICENSE).
