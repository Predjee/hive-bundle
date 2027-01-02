# Architecture Decision Records

> **Who is this for:** contributors and integrators who want to know *why* the bundle is built the way it is.
> **What you will know:** which decisions are in force, where each one is enforced, and when a change needs a new ADR.

An ADR records one architectural decision: the problem, the choice, what it costs and what keeps it true. The code
shows *what* the bundle does; the ADRs explain *why*, so the reasoning survives refactors and new contributors do not
reopen settled questions without new arguments.

## Index

| ADR | Title | Status | Contexts |
|-----|-------|--------|----------|
| [001](001-one-language-per-form.md) | One language per form, without draft/live stages | Accepted, draft/live superseded by 078 | `Form`, `Notification`, `Submission`, `Pricing`, `Discount`, `Tax`, `Payment`, `Ordering` |
| [002](002-domain-events.md) | Publish lifecycle facts as synchronous domain events in `<Context>/Domain/Event` | Accepted | `Submission`, `Pricing`, `Discount`, `Tax`, `Payment`, `Ordering`, `Notification` |
| [003](003-admin-writes-via-sulu-message-bus.md) | Send admin writes as messages over `sulu_message_bus` | Accepted | `Form`, `Pricing`, `Discount`, `Tax`, `Payment`, `Ordering` |
| [004](004-sulu-activity-trash-references.md) | Integrate forms with Sulu Activity, Trash and References | Accepted | `Form`, `Submission` |
| [005](005-public-api-boundary.md) | Mark every type `@api` or `@internal` and let a test keep `@api` signatures closed | Accepted | all |
| [006](006-security-model.md) | Treat every website request as untrusted visitor input and secure each surface on the server | Accepted | `Submission`, `Upload`, `Pricing`, `Discount`, `Tax`, `Payment`, `Ordering`, `Notification`, `Form` |
| [007](007-bounded-contexts-as-vertical-slices.md) | Split the bundle into bounded contexts as vertical slices with one-way dependencies | Accepted, amended by 031 and 070 | all |
| [008](008-extension-model.md) | Extend the bundle through attributes, autoconfigured interfaces, aliases, own data and template overrides only | Accepted, amended by 030 and 069 | `Form`, `Submission`, `Notification`, `Pricing`, `Discount`, `Tax`, `Payment`, `Ordering`, `Shared` |
| [009](009-forms-core-commerce-optional.md) | Keep forms and mails as the core and make Commerce an optional context the core never depends on | Accepted | `Pricing`, `Discount`, `Tax`, `Payment`, `Ordering`, `Form`, `Submission` |
| [010](010-asynchronous-submission-processing.md) | Store the submission in the request and send mails and webhooks through Messenger afterwards | Accepted | `Submission`, `Notification`, `Processing`, `Pricing`, `Discount`, `Tax`, `Payment`, `Ordering` |
| [011](011-one-condition-evaluator.md) | Evaluate visibility conditions with one evaluator on the server and a tested port in the browser | Accepted | `Form`, `Submission`, `Notification`, `Pricing`, `Discount`, `Tax`, `Payment`, `Ordering` |
| [012](012-bundle-owned-migrations.md) | Ship the schema as bundle migrations with explicit column names and keep Doctrine behind repository interfaces | Accepted, amended by 038 and 084 | all with persistence |
| [013](013-frontend-assets-per-context.md) | Ship website assets for AssetMapper without a build and admin assets as a Sulu admin package | Accepted | `Submission`, `Pricing`, `Discount`, `Tax`, `Payment`, `Ordering`, `Form`, `Notification`, `Processing`, `Shared` |
| [014](014-visual-form-builder.md) | Build the visual form builder as a Sulu field type that edits the existing `steps` value | Accepted | `Form`, `Submission` |
| [015](015-settings-screens-for-editors.md) | Build every form settings screen as task-based tabs on Sulu form metadata, in the builder's pattern | Accepted, rendering superseded by 024 | `Form`, `Notification`, `Pricing`, `Discount`, `Tax`, `Payment`, `Ordering`, `Submission`, `Shared` |
| [016](016-settings-sections-in-php.md) | Define every form settings section, admin list and admin form in PHP | Accepted | `Form`, `Notification`, `Pricing`, `Discount`, `Tax`, `Payment`, `Ordering`, `Submission`, `Processing` |
| [017](017-admin-follows-editor-tasks.md) | Show the state first and open details on demand, in tabs that follow the editor's tasks | Accepted, extended by 022, point 3 superseded by 024 | `Form`, `Notification`, `Pricing`, `Discount`, `Tax`, `Payment`, `Ordering`, `Submission`, `Shared` |
| [018](018-form-pages-and-http-cache.md) | Share only a visitor's first view of a form page, and clear it when the form changes | Accepted | `Form`, `Submission` |
| [019](019-order-in-core-shop-in-bridge-product-in-pim.md) | The order is of the money contexts, the shop sells, the catalogue owns the product | Accepted, amended by 021 and 023 | `Pricing`, `Discount`, `Tax`, `Payment`, `Ordering`, `Form`, `Submission`, `Notification`, `Shared` |
| [020](020-frontend-contract.md) | The server decides, the browser shows, and the frontend holds to a written contract | Accepted | `Submission`, `Pricing`, `Discount`, `Tax`, `Payment`, `Ordering`, `Form`, `Notification`, `Shared` |
| [021](021-shop-settings-and-tax-rates.md) | Settle each commerce setting on one level, and let administrators keep tax rates current | Accepted | `Pricing`, `Discount`, `Tax`, `Payment`, `Ordering`, `Form` |
| [022](022-admin-workspaces-over-records.md) | Build the admin around editor workspaces, not around records | Accepted | `Submission`, `Pricing`, `Discount`, `Tax`, `Payment`, `Ordering`, `Notification`, `Form`, `Shared` |
| [023](023-one-package-with-catalog-and-shop.md) | Ship forms, commerce, an own PIM and a shop as switchable slices of one package, Yiggle Hive | Accepted, amended by 038, 053, 054, 057 and 059 | `Catalog`, `Shop`, `Pricing`, `Discount`, `Tax`, `Payment`, `Ordering`, `Form`, `Submission`, `Shared` |
| [024](024-own-settings-screens.md) | Render the Yiggle Hive settings screens ourselves, as one document with an index | Accepted, palette superseded by 040 | `Form`, `Notification`, `Pricing`, `Discount`, `Tax`, `Payment`, `Ordering`, `Shared` |
| [025](025-what-a-form-costs-follows-from-its-prices.md) | Derive whether a form costs money from its prices, and ask only how visitors pay | Accepted, no invoices offline superseded by [042](042-money-received-by-hand-pays-the-order.md) | `Form`, `Pricing`, `Discount`, `Tax`, `Payment`, `Ordering`, `Submission` |
| [026](026-tax-category-is-shared-rates-are-the-shops.md) | Keep the tax category with what is sold and let administrators choose which categories their shop uses | Accepted | `Shared`, `Form`, `Pricing`, `Discount`, `Tax`, `Payment`, `Ordering` |
| [027](027-vat-follows-the-place-of-supply.md) | Decide whose VAT applies from what is sold, not only from where the customer lives | Accepted, points 1 and 5 superseded by [041](041-tax-facts-belong-to-seller-and-product.md) | `Shared`, `Pricing`, `Discount`, `Tax`, `Payment`, `Ordering`, `Form` |
| [028](028-vat-where-the-seller-is-registered-outside-the-eu.md) | Charge VAT outside the EU only where the seller says they are registered, for digital services | Accepted | `Shared`, `Pricing`, `Discount`, `Tax`, `Payment`, `Ordering` |
| [029](029-tax-regimes-around-a-neutral-core.md) | Model tax as regimes around a neutral core, with EU VAT as one regime | Accepted | `Shared`, `Pricing`, `Discount`, `Tax`, `Payment`, `Ordering`, `Form`, `Notification` |
| [030](030-target-architecture-before-1-0.md) | Settle the target architecture before 1.0, and land every host-visible break in 0.6 | Accepted | all |
| [031](031-contexts-after-the-commerce-split.md) | Split Commerce into Pricing, Discount, Tax, Payment and Ordering, and merge Mail and Webhook into Notification | Accepted | `Pricing`, `Discount`, `Tax`, `Payment`, `Ordering`, `Notification`, `Shared` |
| [032](032-names-in-the-domain-language.md) | Name types, Twig functions and makers in the domain language | Accepted, point 4 superseded by [039](039-no-old-names-in-0-6.md) | all |
| [033](033-money-questions-through-a-port-and-contributors.md) | Ask money questions through one port and let the money contexts contribute | Accepted | `Form`, `Submission`, `Notification`, `Processing`, `Pricing`, `Payment`, `Ordering` |
| [034](034-field-type-parts.md) | Build a field type from parts and let Pricing price it | Accepted | `Form`, `Submission`, `Pricing`, `Payment` |
| [035](035-aggregates-guard-their-invariants.md) | Let aggregates change through intention methods that guard their invariants | Accepted | `Form`, `Submission`, `Discount`, `Payment`, `Ordering` |
| [036](036-submissions-keep-what-they-answered.md) | Let a submission keep the definition it was answered against | Accepted | `Form`, `Submission`, `Notification` |
| [037](037-definition-warnings-outside-the-aggregate.md) | Keep definition warnings outside the aggregate and price checks in Pricing | Accepted | `Form`, `Pricing`, `Payment`, `Shared` |
| [038](038-release-based-contracts.md) | Measure every contract from release to release, and stabilise one context group per release | Accepted | all |
| [039](039-no-old-names-in-0-6.md) | Leave no name of the form wizard in 0.6, also not outside PHP | Accepted | all |
| [040](040-own-admin-look.md) | Give the Yiggle Hive screens their own look inside Sulu's chrome | Accepted, amended by 048 | `Shared`, admin screens |
| [041](041-tax-facts-belong-to-seller-and-product.md) | Keep tax facts with the seller and the product, never with the form | Accepted | `Shared`, `Payment`, `Ordering`, `Tax`, `Pricing` |
| [042](042-money-received-by-hand-pays-the-order.md) | Let an editor mark money paid in cash or by transfer as received, and invoice it like an online payment | Accepted | `Ordering`, `Payment`, `Submission` |
| [043](043-use-a-symfony-component-where-it-solves-a-generic-problem.md) | Use a Symfony component where it solves a generic problem without taking rules out of the model | Accepted | all |
| [044](044-rate-limits-use-symfony-rate-limiter.md) | Count rate limits with Symfony RateLimiter | Accepted | `Shared`, `Submission`, `Discount`, `Notification`, `Tax` |
| [045](045-invoices-and-customer-account-get-their-own-release.md) | Give invoices and the customer account a release of their own | Accepted | `Ordering`, `Catalog`, `Shop`, `Crm`, `Account` |
| [046](046-invoices-get-their-own-context.md) | Give invoices their own context, laid out from zones and blocks | Accepted, amended by 049 | `Invoicing`, `Ordering`, `Payment`, `Tax` |
| [047](047-pay-on-invoice.md) | Let an order be paid on invoice: invoice first, money after, followed until paid | Accepted | `Ordering`, `Invoicing`, `Payment`, `Notification`, `Submission` |
| [048](048-admin-styles-in-scss-modules.md) | Keep admin styles in a SCSS module next to each component | Accepted | `Shared`, admin screens |
| [049](049-one-brand-for-form-mails-and-invoices.md) | Read one Brand in the form, the mails and the invoices | Accepted, amended by 051 | `Shared`, `Form`, `Notification`, `Invoicing` |
| [050](050-e-invoices-go-out-through-channels.md) | Send e-invoices through channels, written from one EN 16931 document | Accepted | `Invoicing`, `Ordering`, `Notification`, `Processing` |
| [051](051-invoices-take-the-house-style-when-issued.md) | Take the house style into a new layout version when an invoice is issued | Accepted | `Invoicing`, `Shared` |
| [052](052-help-lives-in-the-admin.md) | Build each screen's help from its own metadata and from facts the contexts report | Accepted | `Shared`, admin screens |
| [053](053-catalog-model-after-sulu-product-bundle.md) | Give the catalogue attribute modes, values in parts, measurements and external identifiers, and show products without draft and live | Accepted | `Catalog`, `Shop`, `Shared` |
| [054](054-bulk-edit-and-import-export-in-the-catalogue.md) | Ship bulk editing and import/export in the catalogue as background jobs with extension points | Accepted | `Catalog` |
| [055](055-four-screen-types-one-action-model.md) | Build every Yiggle Hive screen from four screen types with one action model | Accepted | `Shared`, `Form`, `Submission`, `Discount`, `Invoicing`, `Ordering`, `Catalog`, `Processing` |
| [056](056-the-admin-follows-the-task-not-the-model.md) | Let the admin follow the editor's task, and let the code carry the model | Accepted | `Catalog`, `Shared` |
| [057](057-stock-in-the-catalogue-reservations-in-the-shop.md) | Keep stock in the catalogue as its own record per sellable item, and leave reservations to the shop | Accepted, amended by 059 | `Catalog`, `Shop` |
| [058](058-product-preview-and-seo-on-the-record.md) | Show products and categories as visitors see them while editing, and keep their SEO on the record | Accepted | `Catalog` |
| [059](059-what-the-shop-owns-beside-the-catalogue.md) | Let the shop own the offer, and open the catalogue where the offer shows | Accepted | `Catalog`, `Submission`, `Form`, `Tax`, `Ordering`, `Shop` |
| [060](060-replace-whole-blocks-not-parts.md) | Let a site choose per block, and replace a block as a whole | Accepted | `Catalog`, `Shop`, `Shared` |
| [061](061-a-field-has-one-owner.md) | Give every field of a product from another system one owner | Accepted | `Catalog` |
| [062](062-move-between-blocks-in-steps.md) | Move from one block to another in steps, with the old one finishing its work | Accepted | `Catalog`, `Shop` |
| [063](063-a-crm-is-told-and-asked.md) | A CRM is told what people did and asked who they are | Accepted, amended by 066 | `Submission`, `Shop`, `Shared` |
| [064](064-ask-hive-first-then-what-is-connected.md) | Ask Hive first, then whatever is connected | Accepted | `Catalog`, `Shop` |
| [065](065-hive-sells-the-other-system-is-reached-by-its-api.md) | Hive sells, the other system is reached by its API | Accepted | `Catalog`, `Ordering`, `Shop` |
| [066](066-the-crm-uses-sulus-contacts.md) | The CRM uses Sulu's contacts | Accepted | `Crm`, `Submission` |
| [067](067-a-customer-proves-an-address.md) | A customer proves an address, and Sulu shows content by who that is | Accepted | `Account`, `Crm` |
| [068](068-bridges-live-beside-the-bundle.md) | Bridges live beside the bundle and are released on their own | Accepted | `Ordering`, `Shop`, `Shared` |
| [069](069-an-extension-point-answers-one-question.md) | An extension point answers one question and is tagged with its own name | Accepted | `Form`, `Submission`, `Notification`, `Catalog`, `Shared` |
| [070](070-one-way-for-every-admin-controller.md) | Every admin controller works the same way | Accepted | all with admin screens |
| [071](071-slices-that-can-be-packages.md) | A slice says itself what it is made of | Accepted | all with admin screens |
| [072](072-what-fits-is-a-property-and-the-thing-a-product.md) | What fits is a property, and what it fits is a product | Accepted | `Catalog` |
| [073](073-what-the-site-knows-is-an-answer.md) | What the site knows is an answer | Accepted | `Form`, `Submission`, `Shop`, `Account` |
| [074](074-the-law-of-a-market-is-content-and-a-check.md) | The law of a market is content and a check | Accepted | `Shop`, `Notification`, `Submission`, `Catalog` |
| [075](075-slices-know-each-other-by-interface.md) | Slices know each other by interface, in the database too | Accepted | all |
| [076](076-a-sale-is-a-record-of-its-own.md) | A sale is a record of its own | Accepted | `Shop` |
| [077](077-one-clock-between-people-and-the-database.md) | One clock between people and the database | Accepted | all |
| [078](078-a-form-is-worked-on-beside-what-visitors-see.md) | A form is worked on beside what visitors see | Accepted | `Form`, `Submission`, `Pricing`, `Shop` |
| [079](079-one-agreement-for-groups-and-quantities.md) | One agreement for groups and quantities, and pages that stay the same for everybody | Accepted | `Shop`, `Catalog`, `Account` |
| [080](080-a-promotion-splits-the-line.md) | A promotion splits the order line | Accepted | `Shop`, `Account` |
| [081](081-the-account-is-made-of-parts.md) | The account is made of parts a site places | Accepted | `Account`, `Shop` |
| [082](082-picking-is-a-slice-on-the-shop.md) | Order picking is a slice on the shop | Accepted | `Picking`, `Shop` |
| [083](083-a-shipping-service-makes-the-label.md) | A shipping service makes the label, Hive does the rest | Accepted | `Shop`, `Picking` |
| [084](084-a-site-has-the-tables-it-uses.md) | A site has the tables it uses | Accepted | all |
| [085](085-order-picking-asks-for-its-orders.md) | Order picking asks for its orders | Accepted | `Picking`, `Shop`, `Catalog` |
| [086](086-places-and-stock-are-two-numbers.md) | Places and stock are two numbers | Accepted | `Warehouse`, `Catalog`, `Shop`, `Picking` |
| [087](087-a-package-for-every-slice.md) | A package for every slice, written from one repository | Superseded by 090 | all |
| [088](088-stripe-is-a-package-with-a-webhook-of-its-own.md) | Stripe is a package, with a webhook of its own | Accepted | `Payment` |
| [089](089-a-package-brings-its-own-texts.md) | A package brings its own texts; its screens stay in one build | Accepted | all |
| [090](090-one-package-with-modules.md) | One package, with a module for every slice | Accepted | all |
| [091](091-goods-that-come-back.md) | Goods that come back are a context of the shop | Accepted | `Returns`, `Shop`, `Ordering` |
| [092](092-stored-first-told-second.md) | What happened is stored first, who has to know is told second | Accepted | `Returns`, `Shop`, `Ordering` |
| [093](093-pages-have-addresses-of-the-project.md) | The pages of Hive have the addresses a project gives them | Accepted | `Shared` |
| [094](094-a-coding-agent-asks-the-package.md) | A coding agent asks the package itself | Accepted | `Shared` |
| [095](095-a-ticket-is-one-person-of-a-registration.md) | A ticket is one person of a registration | Accepted, amended by 096 and 101 | `Ticket`, `Submission` |
| [096](096-a-kind-of-ticket-says-what-it-opens.md) | A kind of ticket says what it opens | Accepted, amended by 097 | `Ticket`, `Submission` |
| [097](097-a-visit-ends-when-somebody-looks.md) | A visit ends when somebody looks who goes | Accepted | `Ticket` |
| [098](098-a-busy-time-has-a-surcharge.md) | A busy time has a surcharge | Accepted | `Ticket` |
| [099](099-news-goes-to-registrations.md) | News goes to registrations, and calling off is news | Accepted | `Ticket`, `Ordering` |
| [100](100-another-time-is-on-the-ticket.md) | Another time is on the ticket, not in the answers | Accepted | `Ticket` |
| [101](101-a-door-is-a-page-of-its-own.md) | A door is a page of its own, and a phone needs no account | Accepted | `Ticket` |
| [102](102-a-planning-says-when-people-can-come.md) | A planning says when people can come | Accepted | `Ticket` |
| [103](103-a-gift-card-is-a-way-of-paying.md) | A gift card is a way of paying, not a discount | Accepted | `Shop`, `Payment`, `Ordering` |
| [104](104-a-sold-file-stays-in-the-media-library.md) | A file that is sold stays in the media library, and the website keeps it closed | Accepted | `Catalog`, `Shop` |
| [105](105-an-event-can-look-different-from-the-site.md) | An event can look different from the site, by a name in the configuration | Accepted | `Shared`, `Form`, `Notification`, `Ticket` |
| [106](106-a-decision-is-checked-like-code.md) | A decision is checked like code | Accepted | none |
| [107](107-the-quality-of-code-is-a-gate.md) | The quality of code is a gate, not an opinion | Accepted | all |
| [108](108-times-that-meet-count-together.md) | Times that meet count together | Accepted | `Ticket`, `Submission` |
| [109](109-a-gate-asks-one-question.md) | A gate asks one question at one address | Accepted | `Shared`, `Ticket` |

## Status legend

| Status     | Meaning                                                                      |
|------------|------------------------------------------------------------------------------|
| Proposed   | Under discussion; the code may not follow it yet.                            |
| Accepted   | In force. The code follows it and its Enforcement section keeps it that way. |
| Superseded | Replaced by a later ADR, linked from the Status line. Kept for the history.  |
| Deprecated | No longer applies and has no successor (the concern itself went away).       |

Until 1.0 the code leads: where a decision and the code differ, the page is brought in line with the code ([ADR 106](106-a-decision-is-checked-like-code.md)). From 1.0 on a decision that changes gets a
new ADR, and the status line of the old one points to it. *Context* and *Alternatives* may name what is gone; the other parts name only what exists.

## When to write an ADR

Write one when a change:

- adds, removes or merges a bounded context, or changes which context may depend on which;
- changes the public API boundary (`@api` / `@internal`) or the backward compatibility promise;
- adds an extension mechanism (attribute, tag, registry, object configuration, template block) or changes how one works;
- changes how data is persisted or migrated, or how work moves between requests (Messenger, events);
- picks one approach over a reasonable alternative that a future contributor would likely propose again.

Do not write one for a bug fix, a new field type or option that uses an existing extension point, or a refactor that
stays inside the rules of an existing ADR.

## How to write one

1. Copy [`template.md`](template.md) to `NNN-short-kebab-title.md` with the next free number.
2. Fill every section. *Enforcement* names the deptrac rule, test or PHPStan rule that fails when the decision is
   broken; "code review" is only acceptable when no tool can check it, and then say why.
3. Add a Mermaid diagram when the decision is about structure or flow (see [CONVENTIONS](../CONVENTIONS.md#diagrams)).
4. Add the ADR to the index above in the same commit as the code it describes.
5. Ask whether it is right: `vendor/bin/mate tools:call hive-decisions-check --decision=107` names what is missing, and `DecisionsTest` fails on the same.

## Earlier decision logs

0.5.0 starts a new log. The earlier ADRs described the layer-first layout and decisions that no longer match the code,
so they were removed instead of patched:

- ADR 001–007 as released: [tag `v0.4.2`](https://github.com/Predjee/hive-bundle/tree/v0.4.2/docs/adr).
- ADR 001–013 as last written before the reset (never released):
  [commit `e15f370`](https://github.com/Predjee/hive-bundle/tree/e15f370dfecf83cc6098a24e1531a3445730a7f9/docs/adr).

Numbers in code, docs and commit messages from before 0.5.0 refer to those logs; the numbers were reused.
