# ADR 006: Treat every website request as untrusted visitor input and secure each surface on the server

## Status

Accepted (2026-11-27). Amended (2026-12-02): permissions per task, see [Amendment](#amendment-permissions-per-task).
Amended (2026-12-04): permissions per form, see [Amendment](#amendment-permissions-per-form).
Amended (2026-12-07): money, documents and customer data, see [Amendment](#amendment-money-documents-and-customer-data).
Amended (2026-12-14): offline payments, extra payments and missed invoices, see
[Amendment](#amendment-offline-payments-extra-payments-and-missed-invoices).
Amended (2026-12-21): invoice layout, e-invoices and pay on invoice, see
[Amendment](#amendment-invoice-layout-e-invoices-and-pay-on-invoice).
Amended (2026-12-23): the catalogue, see [Amendment](#amendment-the-catalogue).
Amended (2026-12-24): the whole bundle reviewed before 1.0, see
[Amendment](#amendment-the-whole-bundle-before-10).
The own fixed-window counters (`AttemptLimiter`) are superseded by [ADR 044](044-rate-limits-use-symfony-rate-limiter.md)
(2026-12-14).

## Context

0.5.0 is the first release recommended for production hosts. The website side of the bundle accepts anonymous input:
wizard steps, file uploads, page links that fill in answers, discount codes, receipt previews and payment callbacks.
The admin side is reached through Sulu's admin API, and outgoing webhooks post submission data to third parties.

Before 0.5.0 the controls existed, but nobody had written down which party is trusted for what. A review of the
public surface (uploads, webhooks, payment callbacks, discount codes, spam guard, CSRF, admin authorisation, mail
headers, Twig escaping and exports) found four real gaps: a race between two payment callbacks, discount codes that
the receipt preview applied without the step's checks, mail templates that expanded placeholders inside answers, and
CSV exports that left full-width formula prefixes active. They are fixed; this ADR records the model they were fixed
against, so the next feature does not reopen it.

## Decision

1. **Trust boundaries.** There are four parties, and only the server decides:

   ```mermaid
   flowchart LR
       V[Visitor browser<br/>untrusted] -->|wizard, uploads, previews, links| W[Website kernel]
       P[Payment provider<br/>trusted only via its API] -->|callback with transaction id| W
       W -->|fetchStatus| P
       E[Editor in Sulu admin<br/>trusted per permission] -->|/admin/api/fw| A[Admin kernel]
       W --> D[(fw_* tables, upload storage)]
       A --> D
       D -->|Messenger worker| R[Webhook receiver<br/>verifies signature]
   ```

2. **Visitor input is validated per field on the server.** Every step is a Symfony form built by
   `DynamicWizardStepType`, with CSRF protection from `framework.csrf_protection`. Field type handlers validate the
   value; client-side checks are a convenience only. Values from a page link (`WizardPrefill`) pass the same field
   validation. Fixed-value and locked fields are *enforced*: the server writes the configured or linked value and
   ignores what the browser posts.
3. **Spam and abuse limits run per session and per IP address.** `SpamGuard` combines a honeypot field
   (`_fw_hp`), a minimum time between opening and finishing a wizard, and fixed-window limits in the application
   cache (`AttemptLimiter`) for finished wizards, receipt previews and live validation. `DiscountCodeCheck` limits
   wrong discount codes per IP address and is the only place that decides whether a code applies, for both the step
   and the receipt preview. A captcha (`yiggle_form_wizard.spam_protection.captcha`) is opt-in per form.
4. **Uploads are private files.** Files are checked against the field's `FileKind` MIME types and its size limit
   (capped by `yiggle_form_wizard.uploads.max_file_size_mb`), stored through `WizardFileStorageInterface` outside the
   web root, and never served by a public URL. During the wizard, `SessionUploadOwnership` ties each file to the
   visitor's session; afterwards only `SubmissionFileDownloadController` serves it, behind the Sulu security context
   `SubmissionAdminKeys::SECURITY_CONTEXT`, with a `Content-Disposition` attachment header built by `HeaderUtils`.
5. **Payments follow a pull model.** `PaymentWebhookController` accepts only a transaction id. `PaymentStatusProcessor`
   asks the provider for the status (`PaymentProviderInterface::fetchStatus`) instead of trusting the callback body,
   and `SubmissionPaymentRepositoryInterface::claimTransition` moves the status with a compare-and-set, so two
   concurrent callbacks complete a submission once. The amount is set by the server when the payment is created and
   never read from the browser or the callback.
6. **Admin access goes through Sulu permissions.** Every admin controller implements `SecuredControllerInterface`
   with one of three security contexts in the *Form Wizard* group:
   - `FormAdminPermissions::SECURITY_CONTEXT`: forms, discount codes, webhook attempts and test mails;
   - `SubmissionAdminKeys::SECURITY_CONTEXT`: submissions, exports, file downloads and resent confirmations;
   - `ProcessingAdminKeys::SECURITY_CONTEXT`: the processing dashboard.

   The admin classes (`FormAdmin`, `SubmissionAdmin`, `ProcessingAdmin`, `CommerceAdmin`, `WebhookAdmin`) only
   register views the user has permission for. Form settings, webhook secrets included, are readable with view
   permission on forms; answers need view permission on submissions.
7. **Output is escaped where it is rendered.** Twig auto-escaping stays on for mails and admin templates; answers are
   never marked safe. `MailTemplateRenderer` replaces placeholders in a single pass, so a placeholder typed into an
   answer stays literal text. Mail headers are built through Symfony Mime, which rejects line breaks in addresses and
   subjects. CSV and spreadsheet exports prefix values that start with a formula character, full-width forms included.
8. **Outgoing webhooks are signed, and receivers verify.** `SendWebhookHandler` sends
   `X-Form-Wizard-Signature: t=<unix time>,v1=<hex HMAC-SHA256 of "<t>.<body>">` with the webhook's secret, plus
   `X-Form-Wizard-Event` and an `X-Form-Wizard-Delivery` id derived from submission, webhook and event, so retries
   repeat it. Replay protection is the receiver's job: it checks
   the signature, rejects old timestamps and ignores a delivery id it has already seen. Deliveries go through
   `NoPrivateNetworkHttpClient`, so a webhook URL cannot reach private or loopback addresses (no SSRF into the host's
   network); such a delivery fails once and is not retried.

9. **Editors preview through a signed link.** `FormPreviewLinkController` (view permission on forms) returns a link
   to the website route `/_wizard/form-preview/{id}`, signed with `yiggle_form_wizard.uri_signer` and valid for five
   minutes. Opening it stores a grant for that one form in the session (`FormPreviewAccess`, one hour) and redirects
   to the address without the signature. The preview runs on the website, because only there the host's layout and
   assets load. `WizardRuntime` in preview mode never calls `WizardCompletionService::complete()`, so no submission,
   mail, payment or webhook exists; finishing only marks the session as completed. Responses carry `no-store` and
   `X-Robots-Tag: noindex`. The receipt preview accepts an unpublished form only with the same grant.

### Accepted risks

- **A preview link opens an unpublished form for whoever has it.** Within its five minutes the signed link works in
  any browser, and the grant then lasts an hour in that session. It only shows the form; nothing can be stored or sent
  through it. Files uploaded in a preview stay in temporary upload storage until `yiggle:hive:purge-uploads`
  removes them.

- **Prefilled and locked values are visitor input.** Anyone can change a page link. A locked field stops the visitor
  from editing the value in the wizard, not from opening a link with another value. Never put a price, a discount or
  an access decision in a link parameter; use a discount code or a separate form instead.
- **IP-based limits need `trusted_proxies`.** Behind a load balancer or CDN every visitor shares the proxy's address
  unless `framework.trusted_proxies` and `trusted_headers` are set. The limits then hit all visitors at once, or none
  when the proxy rotates addresses.
- **The fake payment provider can be forced on.** It is enabled in debug mode only, unless a host sets
  `yiggle_hive.commerce.payment.fake.enabled: true`. Its `fw_fake_payment` route lets anyone mark a payment as
  paid, so that setting must never reach production. The bundle still boots with it, because staging environments
  without a provider account need it, but `yiggle:hive:check` reports an error for it outside debug mode.
- **Webhook secrets are stored in plain text.** HMAC needs the secret itself, so it lives in the form's webhook
  settings in `hive_forms`. Anyone with database access can read it; in the admin only users with view permission on
  integrations (see the amendment below). Rotate a secret by
  changing it in the admin and in the receiver.
- **Limits are best effort.** The fixed-window counters live in the application cache; clearing the cache or using
  a per-server cache on several servers resets or splits them. They stop casual abuse, not a distributed attack.

### Amendment: permissions per task

Point 6 gives anyone who may view a form its webhook secrets, and anyone who may edit it its payment and integration
settings. With the settings tabs of [ADR 015](015-settings-screens-for-editors.md) permissions follow the tasks:

- **New security contexts** in the *Form Wizard* group, each with view and edit:
  `yiggle.hive.integrations` (the *Integrations* tab, webhook log, test message, secret rotation) and
  `yiggle.hive.payment` (the *Payment* tab and discount codes, registered by `Commerce` only when it is
  installed).
- **Export is its own permission** on the submissions context, because an export moves personal data out of the
  admin in bulk; viewing submissions no longer implies it.
- **Same rule on every path.** Tabs and toolbar actions are only registered when permitted, and every admin controller
  and the form payload enforce the same rule server-side: without integrations view the secret is never sent to the
  browser, and without integrations or payment edit those values in a form `PUT` are rejected, not ignored.
- **Read-only mode.** With view but not edit on forms, the builder and the settings tabs render read-only and offer no
  action that would fail.
- **No role loses access on upgrade.** A bundle migration grants the new contexts to every role with the matching
  form permissions and export to every role with view on submissions; this is the one migration that writes Sulu's
  `se_permissions` table ([ADR 012](012-bundle-owned-migrations.md), exception).

Sulu permission types are fixed, so export is its own context, `yiggle.hive.submissions_export`, with
view only. Point 6 is superseded where it differs.

### Amendment: permissions per form

Security contexts are per area, so a role that may view submissions sees those of every form, which blocks
organisations with several teams. Forms now carry Sulu object permissions:

- **Sulu's own model.** Permissions per role are stored in Sulu's `se_access_controls` table against the configured
  form class and the form's uuid, edited on a *Permissions* tab built from Sulu's `permission_details` form. The tab
  and saving need the *security* permission on `FormAdminPermissions::SECURITY_CONTEXT`. `FormAccessControlProvider`
  accepts the form class for Sulu, so the domain entity does not implement Sulu's `SecuredEntityInterface`.
- **One form, every context.** `FormAccessInterface::isGranted()` checks a `SecurityCondition` with the endpoint's own
  security context and the form as object. Sulu then narrows that context's permission by the form's permissions, so
  one setting covers the form, its submissions, exports, file downloads, resent confirmations and integrations.
- **Off by default.** A form without permissions of its own falls back to the security contexts, as before.
- **Every path is checked on the server.** Each admin endpoint for a form or one of its submissions checks the form,
  with the permission Sulu's security listener derives from the HTTP method. The forms list (and with it the form
  picker on pages) leaves out `deniedFormUuids()` in SQL; the submissions list is per form.

Accepted risks: Sulu's admin search filters by security context only, so a restricted form's title can appear in its
results; opening it is refused. The processing dashboard lists across forms and is for technical roles (ADR 017).

Discount codes and code series limited to forms are checked against every one of those forms under the payment
security context, view for reads and edit for writes, both for the stored forms and for the forms in a write
payload. Codes for every form stay governed by the payment context alone. Their lists leave out denied forms in SQL
(`DeniedForms`), through the tables that hold the forms of a discount.

### Amendment: money, documents and customer data

Phase 10 (orders, VAT, invoices, refunds, availability) added the most sensitive surfaces. A security review checked
them against the threat table of the commerce plan and OWASP ASVS level 2. The rules:

- **Amounts only from the server.** Order lines are built from field configuration and order line sources;
  quantities are capped at the field's bounds, the currency comes from the form's payment settings, and an order
  whose lines do not add up to the receipt is refused. A refund is posted as quantities per line and an idempotency
  key, never as an amount; the order row is locked while it is reserved and the key is passed to the provider.
- **Signed customer links.** Invoice links (30 days) and payment retry links (14 days) are signed with
  `yiggle_hive.uri_signer`; an invoice link also names its order. Every failure is a 404. Opening a retry link only
  shows a button, and the payment starts on a same-host POST.
- **Documents served locked down.** Invoices go out with `default-src 'none'`, `frame-ancestors 'none'`,
  `nosniff`, `no-referrer`, `noindex` and `no-store`. An HTML invoice may only add its inline stylesheet and `data:`
  images and fonts (the embedded logo, QR code and brand fonts), never a network source or a script. Dompdf runs without remote resources, PHP or JavaScript.
- **Outbound calls to fixed hosts.** VIES is called on a fixed URL with the number in the body, a 5 second timeout,
  no redirects and a per-IP limit; no answer leaves the number *pending* and VAT is charged. Webhooks keep
  `NoPrivateNetworkHttpClient`.
- **Shop settings are their own permission.** `yiggle.hive.shop_settings` (view, edit) covers the business details,
  bank account, VAT and invoice numbering, which apply to every form; it is separate from `yiggle.hive.payment`, which
  object permissions narrow per form. Every change is logged and the old and new invoice address are mailed.
- **Refunds need payment view and edit plus submissions view, per form.** The *Payment* and *Documents* sections
  and the invoice download in the inbox need submissions view on the form.
- **No personal data in logs.** Identifiers only; spam and limit warnings log the network with the host part zeroed.

Accepted risks:

- **Admin API writes rely on Sulu's session cookie.** Like Sulu's own API, the refund, shop settings and discount
  endpoints carry no CSRF token; the `SameSite=Lax` session cookie (Symfony default) protects them. A host that sets
  `cookie_samesite: none` opens every Sulu admin write, not only these.
- **Signed customer links are bearer links.** Whoever has the mail has the invoice and the pay page until the link
  expires. The link's host comes from the submission's return URL, so `trusted_hosts` is required.
- **Submission viewers see the money.** Payment lines and documents are part of the person's record.
- **No VIES answer means VAT is charged.** Correcting it later takes a credit note.
- **The fresh-install scan runs without Commerce.** The OWASP ZAP baseline therefore does not reach the payment and
  invoice routes; their headers and access rules are locked by tests instead (see *Enforcement*).

### Amendment: offline payments, extra payments and missed invoices

0.7 added admin actions that move money or issue documents, reviewed the same way:

- ***Mark as paid…* and *Undo "paid"* need submissions view and edit on the form.** The day received lies between the
  day the order was placed and today; an undo is refused once the order has an invoice.
- ***Send back…* needs payment view and edit plus submissions view on the form.** Only a completed payment of the
  same submission that the order does not keep qualifies, for its stored amount, once, under an idempotency key.
- **One order changes one at a time.** Marking, undoing and issuing a missed invoice reload the order under its row
  lock (`OrderStoreInterface::exclusively()`), as reserving a refund does, so a double click or a worker running at
  the same moment sees what the other did.
- **Provider amounts come from the provider call.** Refunded and charged-back amounts are read by `fetchPayment()`,
  never from the webhook body; they cannot be negative, a chargeback only grows and is capped at the payment.

Accepted risks:

- **A submissions editor can record money as received.** Handling a cash or transfer payment is part of handling the
  person, so it needs no payment permission; it issues the invoice when the form sends one. Every mark and undo is in
  the activity log.
- **The new admin writes rely on Sulu's session cookie**, as the earlier ones do (see the amendment above).

### Amendment: invoice layout, e-invoices and pay on invoice

0.8 added surfaces that shape, send and collect on invoices, reviewed the same way:

- **A real invoice is shown only to who may read it.** Downloads, the *Invoices* list and the layout preview with the
  latest invoice all need submissions view on the invoice's form; the shop settings permission alone shows only the
  sample invoice.
- **The invoice document takes no markup.** Every value in the invoice HTML is escaped, block texts are plain text,
  the house style reaches its stylesheet only through validated values (a `#rrggbb` colour, font families of letters,
  digits, spaces and dashes, fonts read from inside `public/`), and the logo is a PNG or JPEG by its own bytes.
  dompdf runs without remote fetches, PHP or JavaScript, chrooted to the temporary directory.
- **The UBL is written through DOM**, so markup is escaped, and characters XML 1.0 does not allow are left out.
- **Peppol talks only to the configured access point, over HTTPS.** Its address is configuration, never input; the
  buyer's Peppol ID only goes in a JSON body. A delivery-status webhook counts only when signed (HMAC-SHA256 with the
  registered secret, compared in constant time); a settled status never changes, so a replay does nothing, and the
  scheduled check asks the access point for anything a lost webhook left open.
- **Credit is only for an identified business on a form that offers it.** The payment-method answer is dropped
  server-side unless the form allows transfer and the buyer gives a company name and a tax number that the register
  did not reject.

Accepted risks:

- **Credit rests on a claimed business identity.** A tax number that exists says nothing about who typed it, and a
  register that is down does not count against the buyer. The seller decides whether to offer transfer per form,
  and an unpaid invoice gets reminders and an overdue webhook.
- **A shop settings editor can change the bank account** that new invoices and their QR codes name. Issued invoices
  keep the seller's details they were issued with, and every change is in the activity log.
- **Without dompdf the preview opens as HTML** from a `blob:` URL in the admin's origin, where the response's
  Content-Security-Policy does not apply. It holds only escaped values and the host's own block templates.

### Amendment: the catalogue

The catalogue (0.9) adds products and their values, a public product search, bulk changes, file import and export,
and Sulu links, teasers, sitemaps and references. Its surfaces:

- **Three security contexts.** Products, categories and the setup (types, properties, tabs) each have their own
  context; every admin endpoint checks view, add, edit or delete on its own context before it reads input. Export
  needs view, bulk changes and import need edit, duplicating needs add.
- **Values only through their property type.** The product form, bulk changes and import all write through the same
  value writer, which takes only the product type's own properties (any other key is ignored, never stored) and lets
  the property type validate and normalise each value: lengths, numbers, choices of that property, references that
  exist and are of the kinds the property allows. Rich text is sanitised on save to an allowlist of elements, with
  `href` only on links and only `http`, `https`, `mailto` or relative.
- **The website prints text, not markup.** Product pages print every value's plain text through Twig's escaping;
  rich text reaches a template as sanitised HTML in the value's raw part only. Pages, links, teasers and the sitemap
  only offer products that are active and complete in the language.
- **Visitor search and filters are data, never query text.** Filter choices are kept only when they are codes of the
  property's own choices, bounds are whole numbers, the text is cut at 200 characters, and the page number stays
  within the pages a visitor can reach; everything goes to the search engine or the database as parameters.
- **Bulk changes and imports are bounded jobs.** A change reaches at most 20,000 products and a file at most 10,000
  rows of 20 MB; both run in the background, each item saved on its own so a refused one leaves no half change. An
  uploaded file is kept outside the web root under a random name, read by the format its extension names, and
  forgotten after a day; its columns only fill columns the catalogue derives from its setup.
- **An export does not run in a spreadsheet.** A cell that a spreadsheet would read as a formula is written as
  text.

Accepted risks:

- **The admin list shows a product's picture as Sulu serves it** without checking the editor's rights on the media
  collection; the picture was chosen by an editor of that product.
- **An import or bulk change acts with the starting editor's rights**, checked once when it starts.

### Amendment: the whole bundle before 1.0

An attacker's review of every surface against OWASP ASVS 4 level 2 (website, admin API, background work, outbound
calls) added two rules:

- **The admin API refuses what another site could send.** It takes no form tokens, so a POST to `/admin/api/hive/*`
  must be JSON or carry `X-Requested-With: XMLHttpRequest`. A form on another site can send neither, and a script there
  cannot add them without a CORS preflight the admin never answers. CSRF protection therefore holds when a host sets
  the session cookie to `SameSite=None` or an attacker controls a sibling subdomain. PUT, PATCH and DELETE cannot be
  sent by a form at all.
- **A permission on settings does not open the records behind them.** A screen that shows real records as an example,
  such as the invoice layout preview on the latest invoice, checks the records' own permission as well as the
  setting's.

Reviewed and kept as they are: object permissions per form on every route that takes a submission, order, invoice or
payment id; signed, expiring links for invoices, payment retries, form previews and return pages; payment and
e-invoice webhooks that act only on what the provider or access point confirms; webhooks over HTTPS to public
addresses only, also after DNS and on redirects; exports with formula cells written as text; uploads typed by content
and served as attachments with `nosniff`; import files under random names outside the web root; visitor search
bounded to known choices and reachable pages; no inline script or handler in the bundle's templates.

Accepted risks:

- **An import token is not bound to the editor who uploaded the file.** Another editor with the import permission
  could use it within a day, and only by knowing its random UUID.
- **A permission check runs per request, not per item of a background job**, as in the catalogue amendment.

### Amendment: the shop

The shop (0.10) adds an anonymous cart, prices, delivery, orders to send and an online withdrawal. Its surfaces:

- **The cart is a random token, stored as its hash.** The cookie holds 256 random bits, is `HttpOnly` and
  `SameSite=Lax`, and names nothing but products and numbers. A cart changes only for a request from the site itself
  (`Sec-Fetch-Site`, else `Origin`), at most `shop.max_cart_changes` times per interval.
- **The browser never says what something costs.** A request names a product and a number; price, tax, stock, name and
  delivery cost are read when the order is priced. A price or number that differs from what the cart showed sends the
  visitor back, and an order above what the amount columns hold is refused.
- **Units are held only by an order, under a lock per item.** A cart holds nothing. Ordering again frees the visitor's
  own earlier hold, never the units of an order that is paid.
- **A withdrawal tells the visitor nothing about orders.** A known and an unknown order get the same page and mail; the
  withdrawal reaches an order only when its number and an email address of that order both match, and changes nothing
  by itself. It goes through the form's own spam protection.
- **Orders follow the rights of their form.** The list, moving an order, settling a withdrawal and the packing slip
  need submissions view or edit on the form the order was placed with. A link to follow a parcel is `http(s)` only.

Accepted risks:

- **Unpaid orders can hold the last units** until their hold ends, as with places on a form. The limit on submissions
  per visitor and a short `reservation` period bound it.
- **A form with a copy of the answers mails what a visitor typed to the address they typed.** The withdrawal form has
  to; the limit per address and per visitor bounds it.

## Consequences

*Positive.* A feature that adds a website surface has a checklist: validate per field on the server, limit per IP or
session, keep files private, read state from the provider, escape on output. Hosts know exactly which settings they
own (`trusted_proxies`, the fake provider, secrets, captcha).

*Negative.* Some protection depends on host configuration the bundle cannot check, such as proxies and cache
sharing. Webhook receivers must implement timestamp and delivery-id checks themselves.

## Alternatives considered

- **Sign prefill links.** Makes links tamper-proof but forces editors to generate them through the admin and breaks
  links shared by hand. Links stay convenience only; anything that must not be changed does not go in a link.
- **Symfony RateLimiter.** Adds `symfony/rate-limiter` and lock configuration for counters the cache already holds.
  `AttemptLimiter` keeps the dependency list and hosting requirements small; hosts that need more can put a limiter
  or WAF in front.
- **Encrypt webhook secrets at rest.** Moves the problem to a key the same server must read; it protects against a
  leaked database dump only, at the cost of a key-management step for every host.
- **Refuse the fake provider when `kernel.debug` is false.** Blocks staging environments that run without debug and
  without a provider account.

## Affected contexts

`Submission` (UserInterface: flow, field types, spam guard, file download), `Upload`, `Commerce` (payment
processing, discount codes, orders, VAT and VIES, invoices, refunds, shop settings), `Mail` (templates), `Webhook` (delivery), `Form` (webhook settings, admin permissions).

## Enforcement

- `tests/Unit/Submission/UserInterface/Security/SpamGuardTest.php` and
  `tests/Functional/Submission/SpamProtectionFunctionalTest.php`: honeypot, timing and per-IP limits.
- `tests/Unit/Submission/UserInterface/Flow/WizardPrefillTest.php` and
  `tests/Functional/Submission/WizardPrefillFunctionalTest.php`: link values are validated and locked fields
  enforced.
- `tests/Unit/Commerce/UserInterface/Discount/DiscountCodeCheckTest.php`: one decision and limit for discount codes.
- `tests/Unit/Mail/Application/Template/MailTemplateRendererTest.php`: placeholders inside answers stay literal.
- `tests/Unit/Submission/Infrastructure/Export/XlsxWriterTest.php` and
  `tests/Functional/Submission/ExportControllerFunctionalTest.php`: formula prefixes and export access.
- `tests/Functional/Webhook/WebhookDeliveryFunctionalTest.php`: signature header format and private addresses
  refused.
- `tests/Functional/Shared/FormObjectPermissionFunctionalTest.php`: a role without access to a form reaches none of
  its admin endpoints, and other forms stay reachable.
- `tests/Functional/Commerce/StoredOrderLinesFunctionalTest.php`: order lines from the server only.
- `tests/Functional/Commerce/RefundAdminFunctionalTest.php` and
  `tests/Integration/Commerce/Infrastructure/Doctrine/RefundReservationMySqlTest.php`: refund permissions, server
  amounts, replayed and parallel refunds.
- `tests/Functional/Commerce/InvoiceDownloadFunctionalTest.php` and
  `tests/Unit/Commerce/UserInterface/Http/InvoiceResponseTest.php`: signed, expiring, order-bound invoice links,
  escaped invoice HTML and the invoice response headers.
- `tests/Functional/Commerce/PaymentRetryFunctionalTest.php`: signed retry links and same-host POST.
- `tests/Functional/Invoicing/InvoiceLayoutAdminFunctionalTest.php`: the layout preview shows only an invoice the
  editor may read.
- `tests/Unit/Invoicing/Application/EInvoice/Ubl/UblDocumentTest.php`: any customer text keeps the UBL well-formed.
- `tests/Unit/Invoicing/Infrastructure/Recommand/RecommandAccessPointTest.php`: signed webhooks only, and the keys
  never over plain HTTP.
- `tests/Unit/Payment/Application/PaymentMethodProcessorTest.php`: transfer only for an identified business on a
  form that offers it.
- `tests/Functional/Commerce/ShopSettingsAdminFunctionalTest.php` and
  `tests/Functional/Shared/AdminPermissionFunctionalTest.php`: the shop settings permission.
- Guardrails a build fails on:
  - SQL: `tests/Support/PHPStan/SqlLiteralStringRule.php` (registered in `phpstan.neon`) requires literal query text
    for `QueryBuilder::where/andWhere/orWhere/having/andHaving/orHaving` (ORM and DBAL),
    `Connection::executeQuery/executeStatement/prepare/fetch*/iterate*` and `EntityManager::createQuery/createNativeQuery`;
    values go in as parameters. Only the migration tests, which replay generated migration SQL, are exempt.
  - Templates: `tests/Unit/Shared/TwigRawOutputTest.php` fails on a `|raw` or `autoescape false` in `templates/` that
    is not allowlisted with a reason. Rich text goes through `sanitize_html`.
  - JavaScript: `tests/js/dom_sinks.test.mjs` fails on `innerHTML`, `outerHTML`, `insertAdjacentHTML`,
    `document.write`, `eval` and `new Function` in `assets/` outside its allowlist, and on `dangerouslySetInnerHTML`
    in `assets/admin/`.
  - Dependencies: `composer audit` in CI, `npm audit --omit=dev` on the admin build of the fresh-install job,
    Dependabot for Composer, npm and GitHub Actions.
  - Dynamic scan: `tests/Browser/zap-baseline.sh` runs an OWASP ZAP baseline nightly against the wizard page, its
    Turbo frame, the payment return page and the receipt preview, and fails on a medium or high alert. The CSP and
    anti-clickjacking headers are left to the host ([ADR 020](020-frontend-contract.md)).
  - Disclosure: `SECURITY.md`.
- Admin API: `tests/Unit/Shared/AdminRoutePermissionTest.php` fails on an admin route without
  `#[RequiresPermission]` that is not listed with a reason; `tests/Functional/Catalog/CreateWhereChosenFunctionalTest.php`
  shows a POST another site could send refused.
- Code review for the rest: auto-escaping is a framework default a test cannot meaningfully lock.

### Amendment: who may post

- **One rule for every post of a visitor.** `SameSite` asks `Sec-Fetch-Site`, and else compares the whole origin: host, port, and never an insecure page for a secure one. It passes a request that says nothing, as
  no browser does that with a cookie. The page behind a signed link to pay asks more: it refuses that as well. `WebsitePostsAreGuardedTest` fails when a website controller takes a post without it, without a
  signed link and without a Symfony form.
- **Uploads are copied, then forgotten.** The copy for the submission is the last step before the submission is stored, and is removed when that fails. The temporary file goes after it, or with the daily purge.
  A server that stops between the copy and the commit leaves a file nobody refers to. Hive does not remove those by itself, as two sites can share one storage.
