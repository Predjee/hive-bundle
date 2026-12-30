# Configuration

> **Who is this for:** site builders tuning the bundle for their project.
> **What you will know:** what every option does, its default, and when to change it.

All options live under `yiggle_hive` in `config/packages/yiggle_hive.yaml`, a file you only need when you change one.
Every option has a working default; the sender and the Mollie settings are read from the environment variables
`YIGGLE_HIVE_DEFAULT_FROM_EMAIL`, `YIGGLE_HIVE_DEFAULT_FROM_NAME`, `YIGGLE_HIVE_MOLLIE_API_KEY` and
`YIGGLE_HIVE_MOLLIE_WEBHOOK_URL_BASE` unless you set them here. The full reference with descriptions:

```bash
bin/console config:dump-reference yiggle_hive
```

`bin/console debug:hive` shows the configuration that is actually in use, with secrets masked.

## A typical configuration

```yaml
# config/packages/yiggle_hive.yaml
yiggle_hive:
    notifiers:
        email:
            default_from_name: 'Avond4daagse Utrecht'
    brand:
        colors:
            primary: '#a3c644'
        logo:
            path: '/images/logo-mail.png'
    mail:
        footer_text: "Avond4daagse Utrecht\ninfo@example.com"
    retention:
        months: 24
```

## Which parts the site has

| Option | Default | What it adds |
|--------|---------|--------------|
| `forms.enabled` | `true` | Forms, submissions, uploads and mails. Turn it off for a site that only shows its catalogue. |
| `commerce.enabled` | `false` | Prices, payments, discount codes, VAT, orders and invoices. Needs forms. |
| `catalog.enabled` | `false` | Products with properties, variants and categories. Needs nothing else. |
| `shop.enabled` | `false` | Selling what is in the catalogue. Needs the catalogue and commerce. |
| `picking.enabled` | `false` | Order picking, for the orders of our shop or another. |
| `warehouse.enabled` | `false` | A warehouse: what lies on which place. Needs the catalogue. |
| `tickets.enabled` | `false` | Tickets for who registers, and a door that scans them. Needs forms. |
| `crm.enabled` | `false` | Contacts: who sent what. Needs forms. |
| `account.enabled` | `false` | The customer account. Needs contacts. |

What is off has no menus, fields, pages or services. Its tables stay, so nothing is lost when you turn it off. Clear the cache after a change.

```mermaid
flowchart BT
    forms["forms.enabled"]
    commerce["commerce.enabled"] --> forms
    catalog["catalog.enabled"]
    shop["shop.enabled"] --> commerce
    shop --> catalog
    warehouse["warehouse.enabled"] --> catalog
    tickets["tickets.enabled"] --> forms
    crm["crm.enabled"] --> forms
    account["account.enabled"] --> crm
    picking["picking.enabled"]
```

An arrow means *needs*. Switch on a part without what it needs and the site says so when it clears the cache.

## Sender of the mails

| Option | Default | Change it when |
|--------|---------|----------------|
| `notifiers.email.default_from_email` | `YIGGLE_HIVE_DEFAULT_FROM_EMAIL`, else `noreply@domain.tld` | Always. Use an address your mailer may send from (SPF/DKIM), or mails end up as spam. |
| `notifiers.email.default_from_name` | `YIGGLE_HIVE_DEFAULT_FROM_NAME`, else `Yiggle Hive` | Always; visitors see this name. |

A form can set its own sender on its *Emails* tab, under *Sender*.

## Sending and daily limit

Many shared hosts accept only about 500 mails a day. A paid submission sends two (one to the customer, one to
your organisation), so a busy opening day can reach the limit. The mail host then refuses the rest: they wait under
*Failed messages* until someone retries them. See [Mail limits of your host](operating.md#mail-limits-of-your-host).

```yaml
framework:
    mailer:
        transports:
            main: '%env(MAILER_DSN)%'
            hive: '%env(HIVE_MAILER_DSN)%'

yiggle_hive:
    mail:
        transport: hive
        daily_limit: 500
```

| Option | Default | Change it when |
|--------|---------|----------------|
| `mail.transport` | `null` (the mailer's default transport) | Only the mails of Yiggle Hive should go through another transport, for example a transactional mail service, while the site's own mails stay on the hosting. Name a transport under `framework.mailer.transports`; another name stops the container from building. |
| `mail.daily_limit` | `null` (the count is only shown) | Your mail host has a daily limit. Set the number of recipients it accepts per 24 hours; the setup check and *Processing* warn from 80 % and report an error at the limit. |

## House style

The colours, fonts, corners and logo of the forms, the mails and the invoices. Editors change them under
*Hive settings > House style*; what you set here is what an empty field there falls back to. Every key is optional.

```yaml
yiggle_hive:
    brand:
        colors:
            primary: '#0f766e'
            on_primary: '#ffffff'
            primary_text: '#0f766e'
        fonts:
            inter:
                family: 'Inter'
                fallback: sans-serif
                regular: '/fonts/inter-regular.woff2'
                bold: '/fonts/inter-bold.woff2'
        typography:
            body: inter
            heading: classic
        radii:
            medium: 8
            large: 12
        logo:
            path: '/images/logo.svg'
            alt: 'Avond4daagse Utrecht'
```

| Option | Default | Change it when |
|--------|---------|----------------|
| `brand.colors.<role>` | the stylesheet's colours | Your house colours differ. Roles: `primary`, `on_primary`, `primary_text`, `text`, `muted`, `border`, `surface`, `background`, `danger`; hex `#rrggbb`. Left out, `primary_text` (links and accents) is your primary darkened until it reads on white, and `on_primary` is white or your text colour, whichever reads better on the primary. |
| `brand.fonts.<name>` | none | You host a font of your own. Files are paths under `public/`, `.woff2` or `.ttf`; `yiggle:hive:check` reports a missing one. Never from another host. |
| `brand.typography.body`, `.heading` | `system` | Another font for text or headings: `system`, `modern` (DejaVu Sans), `classic` (DejaVu Serif) or one of your own. |
| `brand.radii.<size>` | `small` 6, `medium` 12, `large` 16 | Rounder or squarer corners, 0–40 whole pixels. On the form, `medium` rounds fields and buttons, `large` the cards. |
| `brand.logo.path`, `.alt` | none | A logo for the mails and invoices: a path from the site root or an https URL. |

### A look for one event

One site, but a concert that should not look like the walk of Sunday? Give it a look, with the same keys and any
[token of the stylesheet](styling.md):

```yaml
yiggle_hive:
    brand:
        looks:
            night_tide:
                label: 'Night Tide'
                colors:
                    primary: '#d7ff3e'
                    on_primary: '#0b0a12'
                    background: '#0b0a12'
                    surface: '#17132b'
                    text: '#f4f1ff'
                typography:
                    heading: big_shoulders # one under brand.fonts
                tokens:
                    offer-radius: '0'
                    offer-case: uppercase
```

Editors choose it under *Appearance* on the form's *Settings* tab. The form, its pages, its tickets and its mails wear it. What the look leaves
out keeps the house style, and a main colour or logo of the form itself comes on top.

| Option | Default | Change it when |
|--------|---------|----------------|
| `brand.looks.<name>` | none | Some forms look different from the rest. `label` is what editors read; `colors`, `typography`, `radii`, `logo` and `tokens` work as above. |
| `brand.tokens.<token>` | none | You want to set a property of the stylesheet for every form here instead of in CSS: `offer-radius` for `--hive-offer-radius`. |

A developer can add sources of their own, for example one brand per webspace: see
[Brand](../developer/extending/brand.md).

## Look of the mails

The colours, fonts and logo of the mails come from the [house style](#house-style).

| Option | Default | Change it when |
|--------|---------|----------------|
| `mail.footer_text` | `null` (none) | You want your address or contact details below every mail. |
| `mail.templates.<name>` | none | Editors need a different mail layout for some forms. |

Editors can give a form its own main colour and logo under *Appearance* on its *Settings* tab, and its own footer
under *Mail design* on its *Emails* tab. Templates you register appear as a choice under *Mail design*:

```yaml
yiggle_hive:
    mail:
        templates:
            event:
                label: 'Event mail'
                html: 'emails/event.html.twig'
                text: 'emails/event.txt.twig' # optional, defaults to the bundle's plain-text template
```

To change one part of every mail, see [Mails](../developer/extending/mails.md#one-part-of-a-mail). To replace the
default template for the whole site, override it the standard Symfony way: copy
`modules/forms/templates/notification/mail/form_mail.html.twig` (and `form_mail.txt.twig`) from the bundle to
`templates/bundles/YiggleHiveBundle/notification/mail/`. A template receives `hiveForm`, `branding` (`theme`,
`logoUrl`, `footerText`), `senderName`, `introText`, `introPlain`, `fields`, `showData`, `receipt`, `currency` and
`reference`; with payments also `paymentStatus` and `paymentUrl` (use `|default(null)`, they are absent otherwise).

## Look of the form

| Option | Default | Change it when |
|--------|---------|----------------|
| `theme.classes.<element>` | none | You use a CSS framework. Adds classes per element, for example `button_primary: 'btn btn-primary'` or `input: 'form-control'`; `width_1` … `width_12` style the field widths. |
| `theme.heading_level` | `2` | The page around the form already uses `h2` for something else. Sets the step title level (1–5). |
| `theme.page_template` | `null` (minimal page) | The pages of the bundle, such as a product, the cart and *Pay again*, should use your site layout. The template needs a block `content` or `body`, as the `base.html.twig` of Sulu and Symfony have, and [load the stylesheet](installation.md) or bring your own. |
| `preview.template` | `null` (default page template of the webspace) | The editor *Preview* should use another page layout than your default page template. Set a Twig template that defines a `content` block, for example `pages/preview.html.twig`; `yiggle:hive:check` reports a template that does not exist. |

The editor *Preview* renders the form inside a page of the webspace that has the form's language (the first webspace
when none has it), so your layout, stylesheet and scripts load as on a page with the form block. It does not look for
a page that holds the form, so it also works for a form that is not on any page yet. Without a Sulu website, or when
the default page template cannot be found, the preview falls back to `theme.page_template`.

Developers who want to change the markup itself: see the [developer guide](../developer/README.md).

## Uploads

| Option | Default | Change it when |
|--------|---------|----------------|
| `uploads.directory` | `%kernel.project_dir%/var/hive_uploads` | The default is not writable or not kept between deploys. Keep it outside the web root. |
| `uploads.filesystem` | `null` | Files must go to S3 or another storage. Set the service id of a `League\Flysystem\FilesystemOperator`; `directory` is then ignored. |
| `uploads.max_file_size_mb` | `10` | You allow larger or want smaller files. Editors can only choose a lower limit per field. |

Make sure PHP's `upload_max_filesize` and `post_max_size` are at least as large as `max_file_size_mb`.

## Limits

| Option | Default | Change it when |
|--------|---------|----------------|
| `limits.max_repeatable_rows` | `200` | A repeatable group needs more rows, such as a school that registers all its classes. Editors can only choose a lower maximum. PHP itself takes `max_input_vars` answers in one request, 1000 unless your server says more: with four questions per row that is 225 rows, and Hive then says so instead of losing the rest. |

## Background processing

| Option | Default | Change it when |
|--------|---------|----------------|
| `processing.queue_transport` | `async` | Your Messenger config routes the bundle messages to a transport with another name. |
| `processing.failure_transport` | `failed` | Your `framework.messenger.failure_transport` has another name. |

These only tell the [processing dashboard](operating.md#monitoring) where to look; the routing itself is set in
`framework.messenger`, see [Installation](installation.md#5-route-the-background-messages).

## Capacity

| Option | Default | Change it when |
|--------|---------|----------------|
| `capacity.reservation_minutes` | `30` | Payments regularly take longer, or places of abandoned payments should come free sooner. At most 1440 (one day). |

A submission waiting for payment holds its place, and a single-use discount code, this long after its payment started.

## Retention

| Option | Default | Change it when |
|--------|---------|----------------|
| `retention.months` | `null` (keep) | Your privacy policy sets a period for forms set to *Site default*, for example `24`. |
| `retention.anonymize_paid` | `false` | You want paid and refunded submissions kept for good, stripped of answers, files and internal note. Without it they stay for `commerce.invoices.keep_years`. |

See [Retention and purging](submissions.md#retention-and-purging).

## Spam protection

| Option | Default | Change it when |
|--------|---------|----------------|
| `spam_protection.honeypot` | `true` | Never, unless it conflicts with your own spam measure. |
| `spam_protection.min_seconds` | `3` | Visitors with a password manager or autofill get rejected. `0` switches it off. Does not apply to a first view served from a shared cache (see *HTTP cache and Varnish* in `operating.md`). |
| `spam_protection.max_completions` | `20` | Many visitors share one IP address, for example a school network. |
| `spam_protection.max_previews` | `600` | Long forms with many priced fields hit the limit. |
| `spam_protection.max_discount_attempts` | `10` | You see guessing of discount codes (lower) or visitors complain (higher). |
| `spam_protection.max_vat_checks` | `10` | Many VAT numbers are left "still to be checked" although the EU VAT register is up (higher). |
| `spam_protection.max_customer_mails` | `5` | One person legitimately registers many times, for example a parent for several children. |
| `spam_protection.interval` | `3600` | The window the limits above count in, in seconds (at least 60). |
| `spam_protection.captcha.provider` | `null` | Bots get through the checks above. Set `turnstile`. |
| `spam_protection.captcha.site_key` | `null` | With `provider: turnstile`. |
| `spam_protection.captcha.secret_key` | `null` | With `provider: turnstile`. |

Limits count per IP address. Behind a proxy or CDN, configure `framework.trusted_proxies` first, see
[Operating](operating.md#before-you-go-live).

```yaml
yiggle_hive:
    spam_protection:
        captcha:
            provider: turnstile
            site_key: '%env(TURNSTILE_SITE_KEY)%'
            secret_key: '%env(TURNSTILE_SECRET_KEY)%'
```

Then tick *Ask for a captcha* on the forms that need it. The widget appears on the last step and the server verifies it
before anything is stored.

## Payments

| Option | Default | Change it when |
|--------|---------|----------------|
| `catalog.enabled` | `false` | You keep products with properties and variants. `true` adds the catalogue and *Catalogue > Setup*; see [Setting up the catalogue](catalog/setting-up.md). |
| `currency` | `EUR` | You sell in another currency. Prices of products, amounts in discount codes and new forms are in this one; prices of products entered before a change are kept but no longer used, and forms you have keep theirs. |
| `pages` | none | The cart, checkout, account and other pages should not be under `/_hive`. See [Your own addresses](../developer/extending/addresses.md). |
| `webspace_pages` | none | One webspace has other addresses than the rest. |
| `catalog.count_stock` | on when something is sold | Another system counts the stock, through a developer's [`StockInterface`](../developer/extending/another-shop.md#the-stock): `false` takes the stock fields and bulk changes away from editors. A catalogue without a shop has no stock at all; `true` lets editors fill it in anyway. |
| `catalog.approval` | `false` | Changes to products should wait for somebody with the right to publish. See [Before it goes live](catalog/products.md#before-it-goes-live). |
| `catalog.page_size` | `24` | A category or the search should show more or fewer products per page (up to 100). |
| `catalog.linked_products` | `12` | A product page should show more or fewer accessories, or parts that fit (up to 50). |
| `catalog.picture_format` | `sulu-400x400` | Your product photos need another shape or quality: a Sulu image format, one of Sulu's or your own, for lists, the cart and forms. |
| `shop.enabled` | `false` | You sell what is in the catalogue. Needs `catalog.enabled` and `commerce.enabled`; the container build says so when one is off. |
| `shop.selling` | `true` | You move to another shop. `false` takes no new orders and shows no prices, while the orders there are can still be sent and refunded; see [Moving to another PIM or shop](../developer/extending/switching.md). |
| `shop.max_cart_changes` | `600` | Many visitors of the shop share one IP address. |
| `shop.cart_days` | `30` | Carts should be kept for a shorter or longer time after their last change. |
| `shop.cart_offers` | `4` | The cart should offer more or fewer products that go with it (up to 12); `0` offers none. |
| `shop.practice_carrier` | `false` | You want to see how labels, tracking links and pick-up points work before you connect a shipping service. **Not while you sell.** |
| `shop.product_feed` | `true` | `/_hive/<language>/products.xml` should not list what you sell. |
| `shop.returns` | `true` | You sell nothing that can come back: no page to announce a return, no menus and no mails. See [Returns](returns.md). |
| `shop.reviews` | `true` | Customers should not review what they bought. |
| `shop.bought_together` | `3` | *Often bought together* should need more or fewer orders in common over the last year; `0` turns it off. |
| `shop.gift_card_months` | `0` | Gift cards you sell should end, this many months after they were bought; 0 is never. The law of your country may ask for a minimum. |
| `shop.review_request_days` | `0` | Customers should be asked for a review by mail, this many days after their order was sent or collected (up to 90). Only who [agreed to mailings](contacts.md) is asked. |
| `shop.cart_reminder_hours` | `0` | Customers should get one mail about a cart they left, this many hours later (up to 168). Only who is logged in and [agreed to mailings](contacts.md) gets it. |
| `shop.stock_alerts` | `true` | A product that is sold out should not ask for an address to mail when it is back. |
| `shop.wish_list` | `true` | Your shop should not have a wish list. |
| `shop.lowest_price_days` | `30` | The law where you sell compares a reduction with another period; `0` shows no earlier price. |
| `shop.withdrawal_countries` | `[]` | Only customers in some countries may withdraw, such as `[NL, DE]`; empty offers it to everybody while a withdrawal form is online. |
| `shop.price_units` | `{weight: kg, volume: l, length: m}` | Prices per unit should be in another unit, such as `{weight: g}`, or your own [measurement](../developer/extending/property-types.md). |
| `picking.enabled` | `false` | Somebody gets the goods of several orders off the shelves at once, of our shop or of another. See [Picking orders](picking.md). |
| `picking.orders_per_round` | `10` | A round should start with more or fewer of the oldest orders, up to 50. |
| `picking.keep_days` | `90` | Rounds that are done should be kept shorter or longer. |
| `warehouse.enabled` | `false` | You want to know what lies on every place, not only where to look. It needs `catalog.enabled`. See [Warehouse](warehouse.md). |
| `tickets.enabled` | `false` | People should get a ticket that you scan at the entrance: from a form, from the shop or sold at the door. See [Tickets](tickets.md). |
| `crm.enabled` | `false` | You want to see who sent and bought what. `true` finds or makes a contact in Sulu for everybody who completes a form with an email address; say so in your privacy statement. See [Contacts](contacts.md). |
| `account.enabled` | `false` | Customers should find their own orders. It needs `crm.enabled`. See [Customer account](account.md). |
| `account.days` | `30` | A browser should stay logged in for a shorter or longer time. |
| `commerce.enabled` | `false` | Your forms have prices or take payments. `true` adds price fields, payments, discount codes and VAT to the bundle and the admin. `yiggle:hive:check` reports forms that took payments while it is off. |
| `commerce.discount_codes.max_codes_per_run` | `10000` | Editors need more codes in one series save (up to 100 000), or a smaller limit keeps saves short. |
| `commerce.tax_rate_check.enabled` | `false` | You want a weekly comparison of your VAT rates with the official rates of the European Commission. It sends the member state codes and dates to the Commission's Taxes in Europe Database and only reports differences in the business settings; it never changes a rate. |
| `commerce.invoices.enabled` | `false` | You send invoices. `true` adds *Send an invoice?* to the *Payment* tab, the invoice numbers and payment term to the business settings, and issues an invoice for every paid order of a form that sends one and a credit note for its refund. Invoices already issued stay readable while it is off. |
| `commerce.invoices.keep_years` | `7` | Your country asks for another period for your books. Until then, retention keeps a submission with an invoice or a paid order as a record without answers. |
| `commerce.invoices.peppol.enabled` | `false` | Invoices to businesses on Peppol should go straight to their accounting package. Needs `invoices.enabled` and an access point account; see [Invoices](invoices.md#over-peppol). |
| `commerce.invoices.peppol.access_point` | `recommand` | You send through an access point of your own (`#[AsPeppolAccessPoint]`). |
| `commerce.invoices.peppol.recommand.api_key`, `.api_secret`, `.company_id`, `.webhook_secret` | `YIGGLE_HIVE_RECOMMAND_API_KEY`, `_API_SECRET`, `_COMPANY_ID`, `_WEBHOOK_SECRET`, else none | You send through Recommand. Without a webhook secret the status is checked every 15 minutes instead. |
| `commerce.invoices.peppol.recommand.base_url` | `https://app.recommand.eu` | Recommand gives you another address. It must start with `https://`. |
| `commerce.payment.mollie.api_key` | `YIGGLE_HIVE_MOLLIE_API_KEY`, else none | You take payments with Mollie. A `test_` key locally, a `live_` key in production. |
| `commerce.payment.mollie.enabled` | `null` (on when a key is set) | You want Mollie off while a key is configured. `true` without a key is rejected. |
| `commerce.payment.mollie.webhook_url_base` | `YIGGLE_HIVE_MOLLIE_WEBHOOK_URL_BASE`, else the current URL | You test locally; Mollie cannot call `localhost`. Set the public URL of a tunnel, for example `https://abc123.ngrok.app`. |
| `commerce.payment.fake.enabled` | `null` (debug mode only) | You test payments in CI. **Never in production.** |

### Testing payments locally

- **Test payment provider** (no account needed). In debug mode, choose *Test payment* as the form's payment provider.
  Its checkout page offers *Paid*, *Cancelled* and *Failed* and runs the normal processing, so mails and status screens
  behave as in production.
- **Mollie through a tunnel.** Expose your local site with ngrok, Cloudflare Tunnel or Expose, set
  `webhook_url_base` to its public URL and use a Mollie test key. Without a tunnel, starting a Mollie payment on
  `localhost` fails with a clear error.

## Time zone

Dates and times that administrators enter and people read follow the time zone in the
[business settings](shop-settings.md#business-details). A site without payments has no business settings and follows PHP:
set `date.timezone` in `php.ini`. The website and the command line often have one each: give both the same, or the queue
notes its mails at another hour than the site its orders. `yiggle:hive:check` says when the command line has none. To take it from elsewhere, implement `Shared\Application\Time\SiteTimeZoneInterface` and
make it an alias of your service.

## Developer options

`enable_sulu` switches the Sulu admin integration. Leave it out: it is on when `SuluAdminBundle` is registered and
off in a plain Symfony application. `false` turns the admin off in a Sulu host; `true` without Sulu is a
configuration error.

`objects` is for developers who extend the bundle's entities; it is described in the
[developer guide](../developer/README.md).
