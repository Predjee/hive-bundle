# Reference

> **Who is this for:** developers integrating with the bundle at runtime.
> **What you will know:** every event, message, injectable service, tag, Twig function, console command and translation domain.

Class names are relative to `Yiggle\Hive\`. Everything here is `@api`, except the Twig blocks and
templates, whose contract is described in [Templates and styling](extending/templates.md).

## Events

All events are dispatched synchronously with Symfony's event dispatcher, after the state they describe is saved
([ADR 002](../adr/002-domain-events.md)). No listener can stop or undo the step: a listener that throws fails the
current request (or payment webhook), while the stored state stays. Use them to react, see [Events](extending/events.md).

| Event | When | Payload |
|-------|------|---------|
| `Submission\Domain\Event\SubmissionCreatedEvent` | Once per submission, right after it is stored, before mails, webhooks and payment | `form`, `submission`, `payload` (answers as entered) |
| `Submission\Domain\Event\SubmissionCompletedEvent` | Once per submission, when it reaches `completed`: when stored if nothing holds it, else when its payment completes | `form`, `submission` |
| `Submission\Domain\Event\SubmissionCancelledEvent` | Once per submission, when an editor cancels it in the inbox; never refunds | `form`, `submission`, `placesReleased` |
| `Submission\Domain\Event\SubmissionAnswersCorrectedEvent` | Each time an editor corrected the details, after they are stored | `submission` |
| `Submission\Domain\Event\SubmissionAnonymizedEvent` | Once the answers are erased and the record stays, before it is stored | `submission` |
| `Submission\Domain\Event\SubmissionEmailCorrectedEvent` | Each time an editor corrects the address the confirmation goes to | `submission`, `previous`, `email` |
| `Payment\Domain\Event\PaymentInitiatedEvent` | Per payment attempt, retries included, before the redirect to the provider | `form`, `submission`, `paymentUrl`, `payment` |
| `Payment\Domain\Event\PaymentFailedEvent` | When starting an attempt fails; the error is rethrown after the listeners | `form`, `submission`, `error`, `payment` (or `null`) |
| `Payment\Domain\Event\PaymentChargedBackEvent` | Once per payment, when the customer's bank takes a paid payment back | `form`, `submission`, `payment` |
| `Ordering\Domain\Event\OrderPlacedEvent` | Once per order, when a submission with prices is stored | `order` |
| `Ordering\Domain\Event\OrderPaidEvent` | Once per order, when an online payment completes or the amounts an editor recorded reach the total | `order` |
| `Ordering\Domain\Event\OrderCancelledEvent` | Once per order, when its registration is cancelled before any money came in | `order` |
| `Ordering\Domain\Event\OrderAddressChangedEvent` | Each time an editor corrects where an order goes, before it is sent | `order` |
| `Ordering\Domain\Event\OrderRefundedEvent` | Once per refund, when money goes back to the customer, all or part of it | `order`, `refundKey`, `refund` |
| `Ordering\Domain\Event\OrderRefundFailedEvent` | Once per refund that the payment provider refuses, at once or days later; the customer has no money yet | `order`, `refund` |
| `Ordering\Domain\Event\OrderPaymentReceivedEvent` | Once per amount an editor records as received for an order paid outside the site, before `OrderPaidEvent` when it pays the order in full; not for a settled difference or money paid back | `order`, `paymentId`, `amount`, `receivedOn` |
| `Ordering\Domain\Event\ExtraPaymentReceivedEvent` | Once per payment that completes on a paid order or a cancelled registration | `order`, `payment` |
| `Shop\Domain\Event\OrderFulfilmentChangedEvent` | Each time an editor sends the goods of an order, gets them ready, hands them over or puts that back | `order`, `way`, `state`, `changedAt`, `trackingUrl` |
| `Shop\Domain\Event\OrderParcelSentEvent` | When a part of an order goes out and the rest follows | `order`, `sentAt`, `trackingUrl` |
| `Shop\Domain\Event\ParcelStateChangedEvent` | When a [shipping service](extending/shipping-services.md) tells that a parcel is under way, at a pick-up point, delivered, or in trouble | `order`, `state`, `changedAt`, `trackingUrl` |
| `Shop\Domain\Event\OrderWithdrawnEvent` | Once per withdrawal that names an order; it cancels and refunds nothing | `order`, `withdrawal` (the submission of the withdrawal form) |
| `Returns\Domain\Event\ReturnChangedEvent` | Once when a return is announced, and again when it arrives, is settled or is called off | `order`, `number`, `state`, `units` by the id of the order line |
| `Shop\Domain\Event\StockRanLowEvent` | When an order takes the last units above a product type's *Running low at*, at most once per order; not for counts changed by hand | `order`, `items` (`itemId`, `name`, `left`) |
| `Shop\Domain\Event\GoodsMovedEvent` | Goods of an order left, with a parcel or with the customer, or came back because that was undone | `order`, `units` by item, `cameBack` |
| `Picking\Domain\Event\BoxSentEvent` | A box of a round went out, of our shop or another | `orderId` (`shop:…` for our own), `reference`, `units` by item |
| `Crm\Domain\Event\MailConsentGivenEvent` | When a submission is linked to its contact and says yes to mailings; on the queue | `contactId`, `email`, `words`, `givenAt` |
| `Crm\Domain\Event\MailConsentWithdrawnEvent` | Once per contact, when somebody or an editor withdraws it | `contactId`, `email`, `withdrawnAt` |
| `Invoicing\Domain\Event\InvoiceIssuedEvent` | Once per invoice, after it is stored | `invoice` |
| `Invoicing\Domain\Event\CreditNoteIssuedEvent` | Once per credit note, after it is stored | `invoice` |
| `Invoicing\Domain\Event\InvoiceOverdueEvent` | Once per invoice, by the daily check at 06:00, when its due date passed in the shop's time zone and money is open; after it is stored as told | `invoice` |
| `Ordering\Domain\Event\BusinessDetailsCompletedEvent` | When a save of the business settings completes the business details an invoice needs; before they are stored | none |
| `Catalog\Domain\Event\ProductCreatedEvent` | Once per product made in the admin, a copy included; in the transaction that saves it, so a listener that throws undoes the change | `productId`, `locale` |
| `Catalog\Domain\Event\ProductChangedEvent` | When an editor changes a product, its variants or a language of it, in the same transaction; not for imports and *Change products*, which act on many at once | `productId`, `locale` (`null` for every language) |
| `Catalog\Domain\Event\ProductRemovedEvent` | When a product goes to the trash, in the same transaction | `productId`, `name` |
| `Catalog\Domain\Event\CategoryCreatedEvent` | Once per category, in the transaction that saves it | `categoryId`, `locale` |
| `Catalog\Domain\Event\CategoryChangedEvent` | When a category is renamed, reordered or moved, in the same transaction | `categoryId`, `locale` |
| `Catalog\Domain\Event\CategoryRemovedEvent` | When a category goes to the trash, in the same transaction | `categoryId`, `name` |
| `Catalog\Domain\Event\CatalogSetupChangedEvent` | When a product type, property or tab is made or changed, in the same transaction | `resourceKey`, `id`, `name` (in `locale`), `locale`, `created` |
| `Catalog\Domain\Event\CatalogSetupRemovedEvent` | When a product type, property or tab is removed, in the same transaction | `resourceKey`, `id`, `name` |
| `Catalog\Domain\Event\StockChangedEvent` | When the count of a product without variants or of a variant is set, added to or taken from, in the same transaction | `productId`, `itemId`, `onHand` and `previous` (`null` when not counted) |

## Messages

Only the class names are `@api`, for `framework.messenger.routing`; constructing or dispatching these messages is
internal ([ADR 010](../adr/010-asynchronous-submission-processing.md)).

| Message | Transport | Handled |
|---------|-----------|---------|
| `Submission\Application\Message\ProcessSubmission` | Async: route to `processing.queue_transport` | Confirmation and notification mails of a completed submission. |
| `Shared\Application\Mail\Message\SendMailLater` | Async | A mail the mail server did not take during a request, sent again from the queue. |
| `Notification\Application\Mail\Message\SendStatusMail` | Async | One lifecycle mail, also delayed reminders. |
| `Notification\Application\Webhook\Message\SendWebhook` | Async | One webhook delivery. |
| `Invoicing\Application\Invoice\Message\IssueMissedInvoices` | Async, with invoices | The invoices paid orders missed, once the business details are complete. |
| `Notification\Application\Mail\Message\SendAdminDigest` | Async | The daily summary of one form for your organisation. |
| `Invoicing\Application\EInvoice\Delivery\Message\SendEInvoice` | Async, with invoices | One e-invoice, to its access point. |
| `Invoicing\Application\EInvoice\Delivery\Message\ReconcileEInvoiceDeliveries` | Async, with invoices | Asks access points what became of e-invoices on their way. |
| `Payment\Application\Message\FollowPayment` | Async, with payments | One payment that stayed open or was interrupted: asks the provider and finishes it. |
| `Ordering\Application\Handover\Message\TellOtherSystems` | Async, with a connected system | One order, to the systems that want every order. |
| `Catalog\Application\Job\Message\RunCatalogJob` | Async, with the catalogue | An import, or *Change products*. |
| `Catalog\Application\Product\Message\RefreshCompleteness` | Async, with the catalogue | What products miss, after their type changed. |
| `Catalog\Application\Product\Message\ProductsChanged` | Async, with the catalogue | Indexes changed products again. |
| `Crm\Application\Linking\Message\LinkContact` | Async, with contacts | Finds or makes the contact of one submission. |
| `Crm\Application\Linking\Message\RelinkContact` | Async, with contacts | Moves a submission to the contact of its corrected address. |
| `Ticket\Application\Message\MakeTicketsOfForm` | Async, with tickets | Tickets for who registered before the form gave any. |
| `Ticket\Application\Message\TellTicketHolders` | Async, with tickets | News for everybody with a ticket, and their money when it is called off. One message each. |
| `Account\Application\Login\Message\SendLoginLink` | Async, with the account | The mail with a link to log in. |
| `Shop\Application\Stock\Message\TellBackInStock` | Async, with the shop | Mails who waits for an item that has stock again. |
| `Shop\Application\GiftCard\Message\IssueGiftCards` | Async, with the shop | Makes and mails the gift cards of a paid order. |
| `Submission\Application\Message\CompleteSubmission` | Sync: never route it | Stores the finished form; the request needs its result. |

```yaml
# config/packages/messenger.yaml
framework:
    messenger:
        routing:
            Yiggle\Hive\Submission\Application\Message\ProcessSubmission: async
            Yiggle\Hive\Notification\Application\Mail\Message\SendStatusMail: async
            Yiggle\Hive\Notification\Application\Webhook\Message\SendWebhook: async
            Yiggle\Hive\Invoicing\Application\Invoice\Message\IssueMissedInvoices: async
```

`bin/console yiggle:hive:install` writes the routing of every message your configuration needs, and `yiggle:hive:check` names
what is missing. A message of your own can say what it does on *Settings > Processing*
([Beside a submission](extending/submission-sections.md#work-of-your-own-on-the-queue)).

The admin writes through its own messages on `sulu_message_bus`; they are internal, see
[Architecture](architecture.md#admin-writes).

## Services

Inject these by interface. They are the supported way to read and act on forms and submissions from your code.

| Service | Use it to |
|---------|-----------|
| `Submission\Application\Provider\FormProviderInterface` | Read forms, a submission by reference, and paged submissions per form with their count. Public, so also usable from a controller. |
| `Form\Domain\Repository\FormRepositoryInterface` | Load and save forms when you change your own fields on them. |
| `Submission\Domain\Repository\SubmissionRepositoryInterface` | Load and save submissions, for example to complete one your gate held. |
| `Form\Domain\Condition\ConditionEvaluatorInterface` | Ask which fields and options are visible for a set of answers. |
| `Notification\Application\Mail\Port\SubmissionMailerInterface` | Send a submission's mails again, or test mails to an address. |
| `Submission\Application\Security\ReturnUrlServiceInterface` | Validate and sign return URLs, for example in a payment provider. |
| `Payment\Domain\Repository\SubmissionPaymentRepositoryInterface`, `Payment\Domain\Repository\FormPaymentSettingsRepositoryInterface` | Read payment attempts and price settings. Commerce only. |
| `Catalog\Application\Stock\StockInterface` | Read how many units of a product without variants or a variant are on hand (`null`: not counted, always available), or of several at once with `onHandOf()`, take sold units, put returned ones back and run something while nobody else can change the count (`exclusively()`); `take()` throws `Catalog\Domain\Model\NotEnoughStock` and changes nothing when too few are left. A decorator that knows more about some items implements `StockOnTopInterface`, so `yiggle:hive:check` still sees whose count it is. Catalog only. |
| `Catalog\Application\Stock\LowStockLevelsInterface` | Read from how many units left an item runs low. |
| `Catalog\Application\Sync\ProductSyncInterface` | Bring in products from another system and keep them up to date ([Products from another system](extending/products-from-elsewhere.md)). |
| `Catalog\Application\View\ProductViewProviderInterface` | Read a product or a variant, in one language. |
| `Catalog\Application\View\LinkedProductsInterface` | The products behind the links of a product (`ProductView::links()`). |
| `Catalog\Application\Fit\FinderLookupInterface` | Implement it to find what a visitor has by a licence plate or serial number ([The finder](extending/finder.md)). |
| `Catalog\Application\View\ProductViewsInterface` | Read many products at once, with their variants. |
| `Catalog\Application\Product\ProductDirectoryInterface` | Find the product of a variant, the article numbers of items, and which of the products you keep data for are gone for good. |
| `Catalog\Application\Product\ItemCardsInterface` | The name, article number, barcode and picture of items, and the items for a scanned code or a part of a name. |
| `Catalog\Application\Website\ProductCollectionsInterface` | List categories and product types, and the ids of the products shown in one. |
| `Catalog\Application\Website\OfferChangesInterface` | Tell that a price or number you keep yourself changed: the product's cached pages go and it is indexed again. |
| `Shared\Application\Time\SiteClock` | Read and write a date and time as an editor means it, know which day it is where the business is, and write a date out for people. Use it instead of PHP's own clock, which is that of the server. |

Replaceable by alias: `Shared\Application\Time\SiteTimeZoneInterface` (whose clock the site follows), `Submission\Application\Completion\CompletionGateInterface`
([Completion gates](extending/completion-gates.md)), `Submission\Application\Security\CaptchaVerifierInterface`
([Captcha](extending/captcha.md)), `ReturnUrlServiceInterface`, `StockInterface` and
`LowStockLevelsInterface`. To add a system beside Hive's own instead of replacing it, see
[Connecting another shop or stock](extending/another-shop.md).

## Tags

Attributes and interfaces add their tag through autoconfiguration; you rarely write one yourself. The tag of an interface is
its own name, so one class can implement several. Without autoconfiguration, tag the service with that name. To see what is
registered:

```bash
bin/console debug:container --tag='Yiggle\Hive\Submission\Application\Admin\SubmissionSectionsInterface'
```

An attribute with a key has a tag of its own:

| Tag | Added by |
|-----|----------|
| `yiggle_hive.field_type_handler` | `#[AsFieldType]` |
| `yiggle_hive.payment_provider` | `#[AsPaymentProvider]` |
| `yiggle_hive.payment_reference_scheme` | `#[AsPaymentReferenceScheme]` |

Implement `SubmissionRecordHoldInterface` when a submission has to stay as a record: retention then anonymises it instead of
deleting it. Implement `RemovalGuardInterface` when an editor may not delete it either, on its own or with its form.

## Twig functions

| Function | Returns |
|----------|---------|
| `hive_tickets(submissionUuid)` | With tickets: `count` and `url` of the page with those of a submission, or null when it has none. |
| `hive_form(form)` | The rendered form, inside its Turbo frame: a form from a page's form selection, or the UUID of one. Empty when there is none. |
| `hive_costs_money(form)` | Whether the form has prices. |
| `hive_shows_receipt(hiveForm)` | Whether the form shows a receipt. |
| `hive_class(element, extra = '')` | Hook class, configured classes and `extra`. |
| `hive_width_class(width)` | `hive-col-N` plus `theme.classes.width_N`. |
| `hive_heading(offset = 0)` | Heading tag name: `theme.heading_level` plus `offset`. |
| `hive_form_attributes(formId, attr = {}, receipt = false)` | The `<form>` attributes that wire the Stimulus controllers; pass `receipt` as `hive_shows_receipt(hiveForm)` to wire the live receipt. |
| `hive_mail_parts(place, format = 'html')` | What payments, the shop and your own code show at that place of a mail; see [Mails](extending/mails.md#something-of-your-own-in-every-mail). |
| `hive_flow_part(name, variables)` | What another slice shows there on a page of a form: `receipt` and `mobile_receipt` beside it, `review` above the last button, `ordered` after sending and `payment_result` after paying. Empty without payments. Keep it in your own copy of a template. |
| `hive_fills_in_for_somebody(formId)` | Whether an editor fills in this form for a customer now, opened from the admin. |
| `hive_page_template()` | `theme.page_template`, or `null`. |
| `hive_wish_list_link()` | The link to the visitor's wish list with its number of products, for your site's header. |
| `hive_cart_link()` | The link to the cart with its number of units, for your site's header. |
| `hive_withdrawal_link()` | The link to withdraw from a purchase, for your site's footer. |
| `hive_return_link()` | The link to announce a return, for your site's footer. |
| `hive_account_link()` | The link to the customer account, for your site's header. |
| `hive_account_part(part)` | A part of the account on a page of your own: `login`, `orders`, `sent`, `details` or a section you added. The page can stay cached; see [Customer account](extending/account.md#make-it-your-own). |
| `hive_account_url(slug = null, item = null)` | The address of the account, of one of its pages or of one thing on it, such as `hive_account_url('orders', reference)`. |
| `hive_paid_with_card(submissionUuid)` | The gift card that paid an order (`card`) and how much of it (`minor`), or null. |
| `hive_downloads_url(submissionUuid, locale)` | Where the customer of a paid order gets the files they bought, or null. |
| `hive_cart_url()`, `hive_cart_change_url()` | The addresses of the cart and of its form, for a template of your own. |
| `hive_product_url(id)`, `hive_category_url(id)` | The page of a product or category in the current language, or `null`. |
| `hive_brand(form)` | The stylesheet of a form with a look of its own, or `null`. |
| `hive_form_defaults(hiveForm)` | What the kind of form does unless its settings say otherwise, or `null`. |
| `hive_importmap()` | Your site's `importmap('app')`, on the bundle's own pages. |
| `hive_captcha(hiveForm)` | `{template, site_key}` of the captcha widget, or `null` when the form asks none. |

Templates, form-theme blocks and the `hive-*` element keys are listed in [Templates and styling](extending/templates.md).

## Console commands

| Command | Does |
|---------|------|
| `yiggle:hive:install` | Asks what the site will use and connects the bundle: configuration, routes, controllers, queue and admin. Safe to run again. |
| `yiggle:hive:grant-rights` | Gives a user role every right of the bundle it has no setting for yet. Run it with `bin/adminconsole`. |
| `yiggle:hive:template` | Lists the templates and their blocks, or starts an override of one ([Templates](extending/templates.md)). |
| `yiggle:hive:check` | Checks the host setup: migrations, Messenger, admin build (including the form builder), uploads, mailer and Commerce. |
| `yiggle:hive:validate` | Checks every form for empty steps, fields without a label, broken or contradicting rules, groups without fields, missing receivers and invalid prices. |
| `debug:hive` | Shows the registered field types, module sections such as payment providers, and the configuration. |
| `yiggle:hive:purge` | Deletes or anonymises submissions older than their retention period. |
| `yiggle:hive:purge-uploads` | Deletes uploads of forms that were never finished. |
| `yiggle:hive:turn-sales` | Shows sales and promotions that began or ended in lists, in the search and on cached pages. |
| `yiggle:hive:send-shop-mails` | Mails who waits for a product that is back in stock, reminds customers of a cart they left and asks for reviews. |
| `yiggle:hive:clean-shop` | Deletes unused carts, and prices of products that no longer exist. |
| `yiggle:hive:send-digests` | Sends the daily summary of every form that wants one. |
| `yiggle:hive:invoices:issue-missed` | Issues the invoices of paid orders that did not get one. |
| `yiggle:hive:tax-rates:check` | Compares the VAT rates with the official ones of the European Commission. |
| `yiggle:hive:link-contacts` | Finds or makes the contact of every completed submission that has none. |
| `yiggle:hive:forget-contacts` | Removes the contacts the bundle made that no submission is left of. |
| `yiggle:hive:personal-data` | Finds, exports or deletes the submissions that contain an e-mail address. |
| `make:hive-field-type`, `make:hive-payment-provider` | Generate a field type or payment provider (needs `symfony/maker-bundle`). |

How and when to run them is in [Operating](../user/operating.md).

## Translation domains

| Domain | Holds |
|--------|-------|
| `admin` | Sulu admin labels, including field type names (`yiggle_hive.form.field.type.<key>`). |
| `yiggle_hive` | Website and mail texts, validation messages. |

The bundle ships English and Dutch. Override a key in your own `translations/<domain>.<locale>.yaml`.

## Routes

| Route | Path | For |
|-------|------|-----|
| `hive_form` | `/_hive/form/{id}` | The form's Turbo frame; every step posts here. |
| `hive_form_entry` | `/_hive/form-entry/{id}` | Opens a form for an editor who fills it in for somebody, from a signed link in the admin. |
| `hive_access` | `POST /_hive/access` | [Gates and turnstiles](extending/access.md) ask whether a code may pass. |
| `hive_payment_webhook` | `POST /_hive/webhook/{provider}` | Payment provider notifications. |
| `hive_pay` | `/_hive/{_locale}/pay/{submission}` | The pay-again page. |
| `hive_receipt_preview` | `POST /_hive/receipt-preview/{id}` | Receipt preview while the visitor answers. |

The payment routes exist only when Commerce is enabled. Pages embed the form with `hive_form()` or the Sulu
content controller, see [Installation](../user/installation.md).
