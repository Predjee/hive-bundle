# Extending the bundle

> **Who is this for:** developers adding behaviour without modifying the bundle.
> **What you will know:** which extension points exist, which `@api` types each uses and how it is registered.

New here? [Getting started](../getting-started.md) builds one extension end to end. Only here for how it looks or
behaves in the browser? Start with [Frontend](frontend.md).

You extend the bundle in five ways only: attributes for plug-ins with a key, autoconfigured interfaces, service
aliases, entities of your own for own data, and template overrides ([ADR 008](../../adr/008-extension-model.md)).
Every type on these pages is `@api` and keeps its signature within a minor version
([ADR 005](../../adr/005-public-api-boundary.md)). Interfaces you implement, such as field types and form
kinds, get no new methods outside a major release unless the matching `Abstract*` class supplies them. Interfaces
marked `@use-only`, such as the form and submission models and repositories, are for injecting and calling: extend the
`Base*` classes instead of implementing them, because a minor release may add methods. A class may implement several of these
interfaces; without autoconfiguration, tag its service with the interface's name. Anything else, such as decorating an `@internal` service or
extending a class that is not `Base*` or `Abstract*`, is unsupported and may break in any release.

```mermaid
flowchart TD
    Start([What do you want?]) --> Q1{"Change how it looks?"}
    Q1 -->|Yes| T["Template override or theme.*"]
    Q1 -->|No| Q2{"React to what happened?"}
    Q2 -->|Yes| E["#[AsEventListener]"]
    Q2 -->|No| Q3{"Add one of a kind an<br/>editor picks from a list?"}
    Q3 -->|Yes| A["An attribute with a key,<br/>such as #[AsFieldType]"]
    Q3 -->|No| Q4{"Add to what is there, or<br/>answer a question of Hive?"}
    Q4 -->|Yes| I["Implement an interface,<br/>it is found by itself"]
    Q4 -->|No| Q5{"Replace the one answer?"}
    Q5 -->|Yes| S["Alias of the interface<br/>in services.yaml"]
    Q5 -->|No| O["Your own entity, beside ours"]
```

| You want to | Page | Registered by |
|-------------|------|---------------|
| Add an input type editors can pick | [Field types](field-types.md) | `#[AsFieldType('key')]` |
| Add a section to every product, such as selling details | [Property types](property-types.md#a-section-on-every-product) | `ProductTabInterface` |
| Add fields to every product and variant, such as a price, with a column in files | [Property types](property-types.md#fields-on-every-sellable-item) | `ItemFieldsInterface` |
| Let visitors filter and sort on a number you keep, such as a price | [Property types](property-types.md#a-number-to-filter-and-sort-on) | `CatalogNumberInterface` |
| Let visitors say what they have by a licence plate or serial number, or put the finder in a page | [The finder](finder.md) | `FinderLookupInterface`, `hive_finder()` |
| Add a part to a product's page, such as a size guide | [Templates](templates.md) | `ProductSectionInterface`, or `LeadingSectionInterface` to stand above the linked products |
| Recommend products in your own way | [What goes with the order](../../user/shop.md) | `BoughtTogetherInterface` |
| Let customers pay with money from before, such as points or a balance of your own | [Gift cards](../../user/shop.md#gift-cards) | `PrepaidMeansInterface` |
| Say yourself what can be ordered when nothing is left | [Selling products](../../user/shop.md#not-today-a-wish-list-and-a-mail-when-it-is-back) | `KeepsSellingInterface` |
| Add a field to the product feed for Google Shopping and others | [Selling products](../../user/shop.md#google-shopping-and-price-comparison) | `ProductFeedFieldsInterface` |
| Decide on which websites or other channels a product can be shown, and which one a visitor is on | [Products](../../user/catalog/products.md#more-than-one-website) | `SalesChannelsInterface` |
| Add a part of your own at the end of a product's page, such as its reviews, and what search engines read of it | [Property types](property-types.md#show-it-on-the-website) | `ProductSectionInterface` |
| Say what a product costs in the admin's product list, when the prices come from your own system | This row | `ProductListPricesInterface`: `prices($productIds, $locale, $adminLocale)` gives a text per product id |
| Show something of your own with every product on the website, or tell search engines what it costs | [Property types](property-types.md#show-it-on-the-website) | `ProductDisplayInterface`, `ProductOfferInterface` |
| Bring in products from a PIM or another system, and keep them up to date | [Products from another system](products-from-elsewhere.md) | Call `ProductSyncInterface` |
| Sell products of this catalogue in another shop, any that has an API | [Connecting another shop or stock](another-shop.md) | `ConnectedShopInterface` |
| Count stock in an ERP, till or warehouse | [Connecting another shop or stock](another-shop.md#the-stock) | `ConnectedStockInterface` |
| Have every order in the back office of a webshop, an ERP or a till too | [Orders, stock and prices of another system](orders-elsewhere.md) | `ConnectedOrdersInterface` |
| Keep stock, prices or a field of your own equal to another system | [Orders, stock and prices of another system](orders-elsewhere.md#stock) | Call `StockFeedInterface`, `PriceFeedInterface`, `ItemFeedsInterface` |
| Make labels and offer pick-up points with a carrier | [Shipping services](shipping-services.md) | Implement `ShippingServiceInterface` |
| Send money of an order back from your own code | [Money back](money-back.md) | Use `MoneyOfOrdersInterface` |
| Add a link to an order in the account | [Customer account](account.md#a-link-on-an-order) | Implement `OrderLinksInterface` |
| Report an order as sent from a warehouse or carrier | [Orders, stock and prices of another system](orders-elsewhere.md#sent) | Call `OrderHandlingInterface` |
| Check what the law asks in the countries you sell to, or refuse an order | [Rules of a market](market-rules.md) | `MarketRulesInterface`, `SubmittedDataProcessorInterface` |
| Tell whoever scans tickets something | [Something the door has to know](door-notes.md) | `DoorNotesInterface` |
| Open gates and turnstiles, for a ticket or for something of your own | [Gates and turnstiles](access.md) | `POST /_hive/access`, `AccessPointsInterface`, `GateOpenerInterface` |
| Pick the orders of another shop, a marketplace or an ERP | [Orders to pick](orders-to-pick.md) | `OrdersToPickInterface` |
| Move a running site to another PIM or shop, or back | [Moving to another PIM or shop](switching.md) | `shop.selling`, `ProductSyncInterface` |
| Keep contacts in another CRM than Sulu | [Contacts in another CRM](people-elsewhere.md) | Alias of `PeopleInterface` |
| Add to the customer account, or use your own login | [The customer account](account.md) | `AccountSectionInterface`, alias of `CurrentCustomerInterface` |
| Give the cart, the checkout and the account addresses of your own | [Your own addresses](addresses.md) | `yiggle_hive.pages` |
| Agree prices with groups from another system | [Your own groups for prices](account.md#your-own-groups-for-prices) | Alias of `BuyerGroupsInterface` |
| Offer your PIM or shop in the installer | [Connecting another shop or stock](another-shop.md#offer-it-in-the-installer) | `InstallChoiceInterface` |
| Import and export products in another file format | [Catalogue file formats](catalog-formats.md) | `CatalogFormatInterface` |
| Add a change editors make to many products at once | [Bulk operations](bulk-operations.md) | `BulkOperationInterface` |
| Add a kind of catalogue property or measurement | [Property types](property-types.md) | `#[AsAttributeType('key')]`, `#[AsMeasurementFamily('key')]` |
| Add a kind of form with its own field types, steps and admin list | [Form kinds](form-kinds.md) | `#[AsFormKind('key')]` |
| Fill a choice field's options and prices from a catalogue | [Option sources](option-sources.md) | `#[AsOptionSource('key')]` |
| Let rules of a form look at what you know of the visitor | [Option sources](option-sources.md#what-the-site-knows-by-itself) | `KnownChoicesInterface` |
| Offer an example an editor can start a form with | [Form examples](form-examples.md) | `FormTemplateInterface` |
| Show something of your own with a submission or order in the admin, with buttons, or add to its history | [Beside a submission](submission-sections.md) | `SubmissionSectionsInterface`, `SubmissionTimelineInterface` |
| Check a form before it is saved or goes online, show something beside it, add a chip to its inbox or a line to its daily summary | [Around a form](around-a-form.md) | Autoconfigured interfaces |
| Fill in answers a visitor can still change | [Beside a submission](submission-sections.md#answers-filled-in-already) | `SuggestedAnswersInterface` |
| Say something under *Needs your attention* on a form | Implement `Form\Application\Admin\Overview\FormOverviewWarningsInterface` | Autoconfigured interface |
| Show a figure of your own on *Settings > Processing*, or name what a failed message was about | [Processing](processing.md) | `ProcessingSignalProviderInterface`, `ThroughputInterface`, `MessageSubjectsInterface` |
| Store and edit own data on forms or submissions | [Own data](own-data.md) | Own entity, autoconfigured interfaces |
| React to a submission or payment | [Events](events.md) | `#[AsEventListener]` |
| Hold a submission until an approval or check | [Completion gates](completion-gates.md) | Service alias |
| Count stock kept elsewhere, with places held while a payment is open | [Availability and reservations](availability.md) | Autoconfigured interface |
| Send mails for own lifecycle states, or own mail designs | [Mails](mails.md) | Autoconfigured interface, `mail.templates` |
| Offer editors a variable of your own in mails, show a button in them, or attach a file such as a ticket | [Mails](mails.md#variables-files-and-data-of-your-own) | `MailVariablesInterface`, `MailPartsInterface`, `MailAttachmentProviderInterface`, `MailContextProviderInterface` |
| Include own data in privacy exports | [Personal data](personal-data.md) | Autoconfigured interface |
| Send own data to webhook receivers or the export | [Webhook keys and export columns](webhook-and-export-data.md) | Autoconfigured interface |
| Use another captcha than Turnstile | [Captcha](captcha.md) | Service alias |
| Keep the house style in code, or one per webspace | [Brand](brand.md) | Autoconfigured interface |
| Change markup and styling | [Templates and styling](templates.md) | `theme.*`, template overrides |
| Add or replace browser behaviour | [Stimulus controllers](stimulus.md) | `assets/controllers.json`, `hive_form_attributes()` |

To read forms and submissions from your own code, inject `FormProviderInterface`; see [Reference](../reference.md#services).

## Money for forms

These extension points belong to the money contexts (`Pricing`, `Discount`, `Tax`, `Payment`, `Ordering`) and work
once `commerce.enabled` is on.

| You want to | Page | Registered by |
|-------------|------|---------------|
| Add lines from a cart to the order of a form kind | [Order line sources](order-line-sources.md) | `#[AsOrderLineSource('key', kind: 'kind')]` |
| Take payments through another provider | [Payment providers](payment-providers.md) | `#[AsPaymentProvider('alias')]` |
| Let payers refer to an invoice the way your country does | [Payment references](payment-references.md) | `#[AsPaymentReferenceScheme(alias: 'alias')]` |
| Send e-invoices through another Peppol access point or network | [E-invoice channels](e-invoice-channels.md) | `#[AsPeppolAccessPoint(alias: 'alias')]`, `#[AsEInvoiceChannel(alias: 'alias')]` |
| Change how tax is decided, or sell from another country | [Tax rates and decisions](tax.md), [Writing a tax regime](tax-regime.md) | `#[AsTaxRegime('alias')]` |

## Not an extension point

Some things look like they should be pluggable but are fixed on purpose. Use the alternative instead.

| Wanted | Why it is fixed | Do this instead |
|--------|-----------------|-----------------|
| A new condition operator | The PHP evaluator and its JavaScript mirror must agree exactly ([ADR 011](../../adr/011-one-condition-evaluator.md)). | Choose which operators your field type offers with `getSupportedConditionOperators()`, from `ConditionOperator`. |

When you need a hook that is not on this page, open an issue: adding one is a minor release with a new `@api` type.
