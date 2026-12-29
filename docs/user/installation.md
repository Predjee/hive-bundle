# Installation

> **Who is this for:** site builders adding the bundle to a Sulu 3 project.
> **What you will know:** how to go from `composer require` to a working first form, including the Messenger worker and scheduled commands.

```mermaid
flowchart TD
    A["yiggle/hive-bundle with Composer"] --> B["yiggle:hive:install<br/>tick what the site uses"]
    B --> C["doctrine:migrations:migrate<br/>messenger:setup-transports"]
    C --> D["Build the Sulu admin"]
    D --> E["Start the worker"]
    E --> F["yiggle:hive:check"]
    F -->|Something is missing| G["Do what the line says"] --> F
    F -->|All fine| H["yiggle:hive:grant-rights<br/>for the role of your editors"]
    H --> I([First form online])
```

Steps 1 to 8 below are these blocks, with what to do when your project differs. Run `yiggle:hive:install` again later to switch on another part.

## Requirements

| Component | Version |
|-----------|---------|
| PHP | 8.4+ (the `zip` extension enables Excel exports) |
| Symfony | 7.4 / 8.x |
| Sulu | 3.x |
| Doctrine ORM | 3.x (DBAL 4.5+) |

You also need a working Symfony Mailer DSN and a Messenger transport. The Doctrine transport is enough; no Redis or
RabbitMQ is needed, so the bundle runs on shared hosting.

### Starting from the Sulu skeleton

A new `sulu/skeleton` project has no AssetMapper and no Doctrine Messenger transport, and its base template loads no
JavaScript. Install both first, so the Stimulus and Turbo recipes the bundle pulls in can register their packages:

```bash
composer require symfony/asset-mapper symfony/doctrine-messenger
```

The AssetMapper recipe loads the importmap in your base template; check that this line is there (in the `<head>` or
before `</body>`) and add it only when it is missing, as Twig refuses a second block of the same name:

```twig
{# templates/base.html.twig #}
{% block importmap %}{{ importmap('app') }}{% endblock %}
```

AssetMapper maps the whole `assets/` directory, and in a Sulu project that holds the admin build with its
`node_modules`. Leave it out, or `bin/console asset-map:compile` stops at the first Sulu admin file:

```yaml
# config/packages/asset_mapper.yaml
framework:
    asset_mapper:
        paths:
            - assets/
        excluded_patterns:
            - '*/assets/admin/*'
```

The form needs no inline scripts or styles, so it runs under a strict Content Security Policy
(`script-src 'self'; style-src 'self'`). The importmap itself is an inline script: give it a nonce, for example
`importmap('app', { nonce: csp_nonce('script') })` with NelmioSecurityBundle, which also adds it to `script-src`.
Turbo adds one small `<style>` for its progress bar and reads its nonce from `<meta name="csp-nonce" content="…">`;
give it the style nonce of your policy (`csp_nonce('style')` with NelmioSecurityBundle). Load your own CSS with a
`<link>` rather than `import './styles/app.css'` in `assets/app.js`: AssetMapper turns a CSS import into a `data:`
script, which such a policy blocks, and with it every controller of the page.

The skeleton's `.env` also sets `APP_ENV=prod`; set `APP_ENV=dev` in `.env.local` while you build locally.

## 1. Install the bundle

```bash
composer require "yiggle/hive-bundle:^1.0@dev"
```

Until 1.0 is out, `:^1.0@dev` gets the version these pages are about; without it Composer installs the older 0.8.

That is every part of Hive. You switch on what the site will use; the rest has no tables, no menu and no services.

Symfony Flex registers the bundle in `config/bundles.php`; without Flex, add
`Yiggle\Hive\YiggleHiveBundle::class => ['all' => true]` yourself. The bundle has no Flex recipe: one command adds
the website routes (`/_hive/…`), the admin routes, the Stimulus controllers, the queue for its background messages and its admin, and shows
what you can install:

```bash
bin/console yiggle:hive:install
```

![The installer: the mark of Hive, and the modules to tick with what each one gives](https://raw.githubusercontent.com/Predjee/hive-bundle/main/docs/images/installer.png)

Move with the arrows, tick with the space bar, go on with enter. What a module needs is ticked with it: a webshop brings the catalogue, payments and forms. A
[bridge](../developer/extending/switching.md) you installed, such as to another shop, is in the same list.

Then it asks **which services you work with**, when you chose something they are for:

```
Who takes your payments?

 › ● Mollie     iDEAL, cards, Bancontact, PayPal and more
   ○ Stripe     cards, wallets, iDEAL, SEPA and more, worldwide

Who makes your shipping labels?

 › ○ Sendcloud  PostNL, DHL, DPD, UPS and more, with one contract
   ○ MyParcel   for a shop in the Netherlands
   ○ DHL Paket  for a shop in Germany, with a contract of its own
```

It gets the package of each with Composer, writes its configuration and routes, and puts the names of the keys it needs in `.env`. The keys themselves go in `.env.local`. Choose none
and add one later: `bin/console yiggle:hive:install --services=stripe`. When Composer cannot get a package, the rest goes on and it says what to run.

Then it asks for your **house style**: the main colour, the corners, the logo and the font. It proposes what it finds in your own files: a
colour such as `--color-primary` in `assets`, a `logo.svg` and fonts such as `inter-regular.woff2` and `inter-bold.woff2` in `public`. The colours
of text on buttons and of links follow from the main colour, so they can always be read. Editors change all of it later, with a live preview.

The answers go to `config/packages/yiggle_hive.yaml`.

Last, it offers to **set everything up**: clear the caches, run the database migrations, make the queue, give editors their rights and build the admin. Say yes on a new
site and steps 2 and 3 below are done. Say no when you do these in your own deployment; it then lists them. When one fails, it stops and says what to run.

**Another module later?** Run it again: what you have stays ticked, and it adds the rest. Once you edited `yiggle_hive.yaml` yourself, it leaves the file
alone and shows what to add.

In a script, answer on the command line: `bin/console yiggle:hive:install --modules=shop,account --color=#0f766e`. Add `--services=mollie,sendcloud` for the services, `--addresses` for pages at `/cart` in place of `/_hive/en/cart`, and `--setup` to do the rest as well. The other options are `--corners`
(`square`, `soft` or `round`), `--font` and `--logo`. `--modules=catalog` is a site that only shows its products, `--modules=picking` one that only picks orders.

| It writes | Unless |
|-----------|--------|
| `config/routes/yiggle_hive.yaml` | your routes already import the bundle's |
| `assets/controllers.json` | a controller is in it already ([step 4](#4-enable-the-website-controllers)) |
| `config/packages/yiggle_hive_messenger.yaml` | you route the message or define the transport yourself ([step 5](#5-route-the-background-messages)) |
| `assets/admin/package.json` and `app.js` | the bundle is in them ([step 3](#3-add-the-admin-to-the-sulu-build)) |

It never overwrites what is there, so running it again is safe. Do so after an update, or after you add a part: it may have new messages.

### What needs what

| Module | Part | Comes with |
|--------|------|------------|
| `forms` | Forms, submissions and mails | |
| `commerce` | Payments, VAT, discount codes, orders and invoices | forms |
| `catalog` | Products | |
| `shop` | Selling them | catalogue, commerce, forms |
| `picking` | [Order picking](picking.md) | |
| `warehouse` | [Places in a warehouse](warehouse.md) | catalogue |
| `tickets` | [Tickets and the door](tickets.md) | forms |
| `crm` | [Contacts](contacts.md) | forms |
| `account` | [Customer account](account.md) | contacts, forms |

What connects another system is a package beside it: `composer require "yiggle/hive-stripe:^1.0@dev"`, `yiggle/hive-sendcloud` or `yiggle/hive-woocommerce`.

A site with forms only needs no configuration file. Set the sender, and the Mollie key when you take payments, in `.env.local`:

```dotenv
# The address of the site. Mails leave from the queue, which does not know it, so without this their links go to http://localhost.
DEFAULT_URI=https://www.example.com
YIGGLE_HIVE_DEFAULT_FROM_EMAIL=forms@example.com
YIGGLE_HIVE_DEFAULT_FROM_NAME="My Organisation"
YIGGLE_HIVE_MOLLIE_API_KEY=test_…
# Only when Mollie cannot reach this site's own URL, for example a tunnel to localhost.
YIGGLE_HIVE_MOLLIE_WEBHOOK_URL_BASE=
```

The sender must be a full address mails can be sent from: an address such as `example@localhost` is refused, and a
form without its own sender then sends no mail at all; `yiggle:hive:check` fails on it.

Everything else has a working default; [Configuration](configuration.md) lists the options, which take precedence
over these variables when you set them in `config/packages/yiggle_hive.yaml`.

Composer also installs `symfony/stimulus-bundle` and `symfony/ux-turbo`. Check that your website's script imports
`./stimulus_bootstrap.js`; the Stimulus recipe adds it to `assets/app.js` only when that file already exists, and
the Sulu skeleton has none.

## 2. Create the tables

The bundle owns its tables (`hive_*`), ships the migrations for them and registers them with DoctrineMigrationsBundle
itself, so there is no migrations path to configure.

```bash
bin/console doctrine:migrations:migrate
```

You get the tables of the parts you use: a site with only forms has no tables of a shop. **Switch a part on later, and run the
same command again**: it makes the tables of that part. `yiggle:hive:check` says so when you forget. Switch a part off, and its
tables stay with everything in them, also when you run `doctrine:schema:update` or `doctrine:migrations:diff`.

When Sulu's own `bin/console sulu:build` made the tables first, the migrations find them and leave them as they are. On a site
from before 1.0 they bring the tables you have up to date.

Never generate migrations for the bundle tables in your project. Once the bundle migrations ran,
`doctrine:migrations:diff` contains no `hive_*` changes; if it does, delete that migration and report it. Why the bundle
works this way: [ADR 012](../adr/012-bundle-owned-migrations.md).

## 3. Add the admin to the Sulu build

The installer added the bundle's admin code as a package of the Sulu admin build. This is what it looks like:

```json
// assets/admin/package.json
{
    "dependencies": {
        "@yiggle/hive-bundle": "file:../../vendor/yiggle/hive-bundle/assets/admin/"
    }
}
```

```javascript
// assets/admin/app.js
import '@yiggle/hive-bundle';
```

Sulu brings its own words in English and German. Hive also speaks Dutch; for the rest of the admin in Dutch, or in any
other language, download it once:

```bash
bin/adminconsole sulu:admin:download-language nl
```

Rebuild the admin (Sulu's build does not run with npm 12 yet; use npm 11 or older):

```bash
bin/adminconsole sulu:admin:update-build
```

Answer `n` when the build asks to overwrite `webpack.config.js` and `package.json`. Rebuild after every bundle update;
remove the copy in `node_modules` first (`rm -rf node_modules/@yiggle && npm install` in `assets/admin`): npm
keeps a copied `file:` package without a version, so `npm install` alone leaves the old admin in place. If you commit the build
(`public/build/admin`), production needs no Node.js.

## 4. Enable the website controllers

The form uses Stimulus controllers for conditional fields, live validation, the receipt and repeatable groups. With
`symfony/stimulus-bundle` and AssetMapper they need no build step. `bin/console yiggle:hive:install` (step 1) adds
them to `assets/controllers.json`, keeping any setting you changed; the result looks like this:

```json
{
    "controllers": {
        "@yiggle/hive-bundle": {
            "condition": { "enabled": true, "fetch": "lazy" },
            "field-validation": { "enabled": true, "fetch": "lazy" },
            "frame-exit": { "enabled": true, "fetch": "lazy" },
            "receipt-trigger": { "enabled": true, "fetch": "lazy" },
            "repeatable": { "enabled": true, "fetch": "lazy" },
            "count": { "enabled": true, "fetch": "lazy" },
            "calendar": { "enabled": true, "fetch": "lazy" },
            "row-list": { "enabled": true, "fetch": "lazy" },
            "step-focus": { "enabled": true, "fetch": "lazy" },
            "captcha": { "enabled": true, "fetch": "lazy" }
        }
    },
    "entrypoints": []
}
```

`lazy` loads a controller only on pages that show a form, so the rest of your site loads none of the bundle's
JavaScript.

The optional stylesheet gives the form a neutral look to build on. The bundle maps it for AssetMapper; link it in
your base template:

```twig
{# templates/base.html.twig #}
<link rel="stylesheet" href="{{ asset('yiggle/hive-bundle/hive.css') }}">
```

The pages of the bundle itself, such as a product, the cart and *Pay again*, show in a plain page of their own until you give them the layout of your site. It needs a
block `content`, as Sulu's has, or `body`:

```yaml
# config/packages/yiggle_hive.yaml
yiggle_hive:
    theme:
        page_template: base.html.twig
```

To use the classes of your own CSS framework instead, see [Look of the form](configuration.md#look-of-the-form).

## 5. Route the background messages

Mails, webhooks and the processing after a submission run in the background. The installer routed the bundle's messages to an
asynchronous transport, also those of parts you have off:

```yaml
# config/packages/yiggle_hive_messenger.yaml
framework:
    messenger:
        failure_transport: failed
        transports:
            async: '%env(MESSENGER_TRANSPORT_DSN)%'
            failed: 'doctrine://default?queue_name=failed'
        routing:
            'Yiggle\Hive\Shared\Application\Mail\Message\SendMailLater': async
            'Yiggle\Hive\Submission\Application\Message\ProcessSubmission': async
            'Yiggle\Hive\Notification\Application\Mail\Message\SendStatusMail': async
            'Yiggle\Hive\Notification\Application\Mail\Message\SendAdminDigest': async
            'Yiggle\Hive\Notification\Application\Webhook\Message\SendWebhook': async
            'Yiggle\Hive\Invoicing\Application\Invoice\Message\IssueMissedInvoices': async  # with invoices
            'Yiggle\Hive\Invoicing\Application\EInvoice\Delivery\Message\SendEInvoice': async  # with invoices
            'Yiggle\Hive\Invoicing\Application\EInvoice\Delivery\Message\ReconcileEInvoiceDeliveries': async  # with invoices
            'Yiggle\Hive\Crm\Application\Linking\Message\LinkContact': async  # with contacts
            'Yiggle\Hive\Crm\Application\Linking\Message\RelinkContact': async  # with contacts
            'Yiggle\Hive\Ticket\Application\Message\MakeTicketsOfForm': async  # with tickets
            'Yiggle\Hive\Ticket\Application\Message\TellTicketHolders': async  # with tickets
            'Yiggle\Hive\Account\Application\Login\Message\SendLoginLink': async  # with the account
            'Yiggle\Hive\Shop\Application\Stock\Message\TellBackInStock': async  # with the shop
            'Yiggle\Hive\Shop\Application\GiftCard\Message\IssueGiftCards': async  # with the shop
            'Yiggle\Hive\Payment\Application\Message\FollowPayment': async  # with online payments
            'Yiggle\Hive\Ordering\Application\Handover\Message\TellOtherSystems': async  # with orders in another system
            'Yiggle\Hive\Catalog\Application\Product\Message\RefreshCompleteness': async  # with the catalogue
            'Yiggle\Hive\Catalog\Application\Product\Message\ProductsChanged': async  # with the catalogue
            'Yiggle\Hive\Catalog\Application\Job\Message\RunCatalogJob': async  # with the catalogue
```

Without this routing everything is handled during the request: a slow mail server or webhook receiver then slows down
the visitor's last step, and payment reminders cannot be delayed. Why: [ADR 010](../adr/010-asynchronous-submission-processing.md).

With the Doctrine transport, create its table once, also on production; the Sulu skeleton sets `auto_setup=0` in
`MESSENGER_TRANSPORT_DSN`, so Messenger does not create it on its own:

```bash
bin/console messenger:setup-transports
```

## 6. Run the worker and the scheduled commands

A worker has to consume the `async` transport. On a server with Supervisor or systemd, keep it running:

```bash
bin/console messenger:consume async --time-limit=3600
```

On shared hosting, start it from cron every minute; the time limit stops it before the next one starts:

```cron
* * * * *   cd /path/to/project && bin/console messenger:consume async --time-limit=55 --quiet
17 * * * *  cd /path/to/project && bin/console yiggle:hive:purge-uploads --older-than=24 --quiet
17 3 * * *  cd /path/to/project && bin/console yiggle:hive:purge --quiet
0 7 * * *   cd /path/to/project && bin/console yiggle:hive:send-digests --quiet
```

What the worker and the scheduler do, and what happens without them:

```mermaid
flowchart LR
    Visitor([Visitor]) --> Web["Website<br/>stores the answers"]
    Web --> Async[("async")]
    Async --> Worker["messenger:consume async"]
    Worker --> Out["Mails, webhooks,<br/>search index, contacts"]
    Worker -->|Keeps failing| Failed[("failed")]
    Failed --> Admin["Settings > Processing<br/>Retry"] --> Async
    Cron([Scheduler or cron]) --> Tasks["Reminders, summaries, purge,<br/>sales that begin or end"]
```

Without the worker a form still stores what visitors send, and orders are still paid; the mails wait until it runs.

| Command | How often | Why |
|---------|-----------|-----|
| `messenger:consume async` | Always running, or every minute | Sends mails, webhooks and payment reminders. |
| `yiggle:hive:purge-uploads` | Hourly | Deletes files of forms that were never finished. |
| `yiggle:hive:purge` | Daily | Deletes submissions past their retention period, see [Submissions](submissions.md#retention-and-purging). |
| `yiggle:hive:send-digests` | Daily | Sends the daily summary of new submissions to forms that chose it, see [Building forms](building-forms.md#emails). The links in it need `framework.router.default_uri` set to the site's address, because no request is running. |
| `yiggle:hive:tax-rates:check` | Weekly, only with `commerce.tax_rate_check.enabled` | Compares your VAT rates with the official rates, see [Business settings](shop-settings.md#checking-against-the-official-rates). |
| `yiggle:hive:turn-sales` | Every 5 minutes, only with `shop.enabled` | Shows a sale or promotion that began or ended in lists, in the search and on cached pages. The cart and the checkout charge the right price without it. |
| `yiggle:hive:clean-shop` | Daily, only with `shop.enabled` | Deletes carts nobody changed for `shop.cart_days` days, and the prices of products that are gone for good. |
| `yiggle:hive:send-shop-mails` | Hourly, only with `shop.enabled` | Mails who waits for a product that is back in stock, reminds customers of a cart they left and asks for reviews. |

With `symfony/scheduler` installed, the bundle schedules the hourly upload purge (at minute 17), the nightly purge
(03:17), the check for overdue invoices (06:00), the invoice reminders (06:30), the daily summaries (07:00) and, when
switched on, the weekly rate check (Monday 04:41) the shop's cleanup (03:43), its mails (hourly) and, every 5 minutes, sales that begin or end itself. It keeps their last runs in the app cache, so a worker that
was not running at that time catches up once when it starts. Overdue invoices and invoice reminders have no command:
a form that invoices when the order is placed needs the scheduler for them. Consume its transport instead of the
second, third and fourth cron line:

```cron
* * * * *   cd /path/to/project && bin/console messenger:consume scheduler_yiggle_hive --time-limit=55 --quiet
```

## 7. Check the setup

```bash
bin/console yiggle:hive:check
```

The command checks the migrations, the Messenger routing, the admin build, the upload directory, the mailer and the
payment configuration, and gives the fix for every problem it finds. What needs you comes first, and what is fine takes one line; add `-v`
to read that too. With invoices it also fails when a form invoices
when the order is placed but `symfony/scheduler` is missing. It exits non-zero on errors, so you can run it after every deploy.

## 8. Give editors access and build a first form

1. Run `bin/adminconsole yiggle:hive:grant-rights` and choose the role of your editors, or grant the *Yiggle Hive* permissions yourself in
   *Settings > User roles* (see [Operating](operating.md#before-you-go-live)). Editors who are logged in log in again.
2. Open *Forms*, add a form, give it one step and one field on *Steps & fields*,
   and set its *Status* to *Online* on *Settings*. Do you sell? *Sales > Orders* then says what to do first
   ([Selling products](shop.md#start-here)).
3. Add a form block to a page and select the form (see [Place a form on a page](#place-a-form-on-a-page)).

Forms show up in Sulu's admin search by title and open their edit view. To find forms that existed before the bundle
was installed or updated, index them once with `bin/adminconsole cmsig:seal:reindex --index=admin`.

[Building forms](building-forms.md) covers everything a form can do.

### Place a form on a page

The bundle ships the field type `single_hive_form_selection`, not a block: add it to a block or page template of your
own, so the form sits in your layout. For example `config/templates/blocks/form.xml`:

```xml
<?xml version="1.0" ?>
<template xmlns="http://schemas.sulu.io/template/template"
          xmlns:xsi="http://www.w3.org/2001/XMLSchema-instance"
          xsi:schemaLocation="http://schemas.sulu.io/template/template http://schemas.sulu.io/template/template-1.0.xsd">
    <key>form</key>
    <meta>
        <title lang="en">Form</title>
    </meta>
    <properties>
        <property name="form" type="single_hive_form_selection">
            <meta>
                <title lang="en">Form</title>
            </meta>
        </property>
    </properties>
</template>
```

Add the block to the `blocks` property of your page templates and render it in its Twig template; `block.form` is
the selected form, or empty when the editor chose none:

```twig
{% if block.form %}
    {{ hive_form(block.form.uuid) }}
{% endif %}
```

Selecting a form records the page as a place where it is used: deleting the form shows that page first, and
clicking the selected form opens it in the admin.

### Outside Sulu content

To place a form in any Twig template, for example on the page of your own controller:

```twig
{{ hive_form('0193f5c2-…') }}

{# or, with symfony/ux-twig-component #}
<twig:HiveForm id="0193f5c2-…" class="my-form" />
```

The form posts to `/_hive/form/{id}` inside its Turbo frame, so the page needs no code for it. After finishing, the
visitor returns to the page the form is on.
