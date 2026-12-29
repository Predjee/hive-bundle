# User guide

> **Who is this for:** site builders and editors who install and use the bundle; no knowledge of its internals needed.
> **What you will know:** which page answers your question, in the order you will need them.

Start with **[How it all fits together](how-it-works.md)**: every part, form, product and order from beginning to end, in pictures.

| Page | Covers |
|------|--------|
| [Installation](installation.md) | Composer, install command, migrations, admin build, Messenger worker, cron |
| [Configuration](configuration.md) | Every option, when to change it, mail and upload storage |
| [Styling](styling.md) | Colours and sizes you can change, how your CSS wins, what stays stable |
| [Form overview](form-overview.md) | The *Overview* tab of a form: status, submissions, settings at a glance, warnings |
| [Building forms](building-forms.md) | Steps, fields, repeatable groups, conditions, mails, places |
| [Integrations](integrations.md) | Sending submissions to other systems (webhooks), test messages, secrets, payload |
| [Submissions](submissions.md) | List, detail, export filters, retention and purging |
| [Permissions per form](form-permissions.md) | Limiting a form, its submissions and exports to the roles of one team |
| [Operating](operating.md) | Monitoring, failed messages, spam guard, troubleshooting |
| [Upgrading](upgrading.md) | Where to find the upgrade steps for your version |

## Money for forms

Prices, payments, discount codes, VAT, invoices and refunds are switched on with `commerce.enabled`
([Configuration](configuration.md#payments)). They are off by default; a form without prices is a plain form.

| Page | Covers |
|------|--------|
| [Payments](payments.md) | Prices, paying online or offline, VAT on a form, discount codes, what happens to a payment |
| [Revenue and VAT](revenue.md) | What was sold in a period, the VAT on it per country, and every order as a file |
| [Selling products](shop.md) | Prices, promotions, the cart, delivery, orders, returns, gift cards and reviews |
| [Returns](returns.md) | What customers send back: announce, take in, refund, labels |
| [Your order flow](order-flow.md) | Build the checkout yourself: steps, questions, extras, rules, mails and versions, with an example |
| [Picking orders](picking.md) | The goods of several orders off the shelves in one round |
| [Tickets](tickets.md) | What each ticket opens, how people get one, and a phone at the entrance that scans it |
| [Warehouse](warehouse.md) | What lies on which shelf: put away, move, count, and stickers |
| [Selling by the rules](selling-rules.md) | What the law asks per country, what Hive does and what you fill in, cookies |
| [Contacts](contacts.md) | Who sent and bought what, and how often they were here |
| [Customer account](account.md) | Customers see their orders, and content by what they bought |
| [Business settings](shop-settings.md) | Business details, tax status and invoice numbers for forms that take payments |
| [Tax](tax.md) | Which tax rules apply to your shop: EU VAT or your own rates, and where you set them up |
| [Invoices](invoices.md) | Turning invoices on, what an invoice holds, credit notes, numbering |
| [Invoice layout](invoice-layout.md) | Your logo, colour and texts on invoices, where each part goes, versions |
| [Refunds](refunds.md) | Sending money back from the inbox, partial refunds, what the customer gets |

## Catalogue

Products with properties and variants, switched on with `catalog.enabled` ([Configuration](configuration.md)).

| Page | Covers |
|------|--------|
| [Setting up the catalogue](catalog/setting-up.md) | Tabs, properties and product types, and what each choice means |
| [Examples](catalog/examples.md) | How to set up parts that fit a car, clothing, sets, a range without a shop, and products in a form |
| [Products and variants](catalog/products.md) | Adding products, filling in languages, making variants |
| [Categories](catalog/categories.md) | The category tree, ordering products, putting a product in categories |
| [Search and filters](catalog/search.md) | The search index, Loupe on shared hosting, reindexing, filters and search |
| [Import and export](catalog/import-export.md) | Products in a spreadsheet, and stock from another system |
