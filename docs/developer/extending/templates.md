# Templates and styling

> **Who is this for:** developers who make the form match their site's design system or change its markup.
> **What you will know:** the class map of the forms and the catalogue, which templates and blocks to override, the Twig functions, and the markup the JavaScript relies on.

The bundle does not depend on a CSS framework. Templates render semantic HTML with stable `hive-*` hook classes; how it looks is up to the host:

1. **Class map (recommended).** Add your framework's classes per element; they are appended to the hook classes:

   ```yaml
   yiggle_hive:
       theme:
           classes:
               field: 'flex flex-col gap-1.5'
               input: 'w-full rounded-md border border-border px-3 py-2'
               button_primary: 'btn btn-primary'
               width_6: 'md:col-span-6'      # width_1 … width_12 for the 12-column field grid
           heading_level: 2                  # step title <h2>, sub headings h3, h4
           page_template: 'base.html.twig'   # the pages of the bundle render in its block "content" or "body"
   ```

   With Tailwind, let it scan the config file and the bundle templates, e.g. `@source "../../config/packages/yiggle_hive.yaml";` and `@source "../../vendor/yiggle/hive-bundle/modules/*/templates";`.
2. **Bundle stylesheet.** `assets/styles/hive.css` styles the hook classes with CSS custom properties (`--hive-primary`, `--hive-radius-md`, …) inside the cascade layers `yiggle.tokens`, `yiggle.base` and `yiggle.components`, so unlayered host CSS wins without extra specificity. Import it only if you want the default look; the tokens are listed in [Styling](../../user/styling.md).
3. **Override one block.** Nearly every template is cut into blocks. Let the bundle start the override, so your site
   holds only what you change and the rest keeps following updates:

   ```bash
   bin/console yiggle:hive:template                                        # every template and its blocks
   bin/console yiggle:hive:template shop/_cart_line --block=cart_line_name
   ```

   That puts this in `templates/bundles/YiggleHiveBundle/shop/_cart_line.html.twig`, with the original code to edit:

   ```twig
   {#- yiggle:hive:template cart_line_name=9f2c41d07a -#}
   {% extends '@!YiggleHive/shop/_cart_line.html.twig' %}

   {% block cart_line_name %}…{% endblock %}
   ```

   `--whole` copies a template when you want to change its structure. After an update `bin/console yiggle:hive:check` warns
   when an original you replaced changed, naming the block. Compare the two, then run the command with `--accept`. An
   override you wrote yourself has no first line to compare with; `--accept` adds it.

```mermaid
flowchart TD
    Want([You want it to look different]) --> C{"Colours, corners, fonts?"}
    C -->|Yes| H["House style in the admin,<br/>or --hive-* in your CSS"]
    C -->|No| K{"Your own CSS framework?"}
    K -->|Yes| M["theme.classes"]
    K -->|No| B{"Other HTML in one place?"}
    B -->|Yes| O["yiggle:hive:template,<br/>one block"]
    B -->|No| P["Something extra beside it?"] --> S["A section or Twig function<br/>of your own"]
```

Go down only as far as you need: the higher you stop, the less there is to look after when you update.

## Templates and blocks

| Template | Purpose |
|---|---|
| `submission/flow/_widget.html.twig` / `_widget_inner.html.twig` | Turbo frame and state switch (form, success, payment result) |
| `submission/flow/variants/card.html.twig`, `inline.html.twig` | Layout of the form; build your own with `form_start(form, { attr: hive_form_attributes(formId, {}, hive_shows_receipt(hiveForm)) })` |
| `submission/flow/_header.html.twig` | Progress segments and stepper |
| `submission/flow/_step_intro.html.twig` | Step title (`hive_heading()`) and instruction |
| `submission/flow/_error_summary.html.twig` | List of the step's errors after a failed validation, each linked to its field |
| `submission/flow/_fields.html.twig` | Field grid of the current step |
| `submission/flow/_actions.html.twig` | Back / next / finish / reset buttons |
| `submission/flow/_sidebar.html.twig`; `pricing/flow/_receipt.html.twig`, `_receipt_mobile.html.twig`, `_receipt_review.html.twig` | Receipt of a form in progress (sidebar, mobile `<details>`, in full above the order button on a phone, and streams); renders the order summary |
| `pricing/order_summary/_order_summary.html.twig` | Order summary, see [Order summary](#order-summary) |
| `submission/flow/_success.html.twig`, `_summary_details.html.twig`; `payment/flow/_payment_result.html.twig` | End states |
| `submission/flow/_answers.html.twig` | The visitor's answers per step on the thank-you step, when *Show a summary on the final step* is on; takes `answers` and `formId` |
| `submission/form/form_theme.html.twig` | Form theme; blocks `form_row`, `form_label`, `form_label_content`, `form_widget_simple`, `textarea_widget`, `choice_widget_collapsed`, `form_help`, `form_errors`, `choice_row`, `choice_widget_expanded`, `checkbox_row`, `hive_repeatable_group_row`, `hive_repeatable_row`, `hive_content_block_row`, `hive_content_block_body`, `hive_file_upload_row`, `hive_width`, `hive_describedby`, `hive_condition_row_attributes` |
| `payment/retry.html.twig` | Pay-again page, extends `theme.page_template` |
| `submission/pages/form_flow_page.html.twig` | A step answered without Turbo (no JavaScript, or the finish button) as a page, extends `theme.page_template` |
| `catalog/product.html.twig` | A product's page (catalogue on): `product` is a `ProductView` (`name`, `details` with labels, `seoTitle` and `seoDescription` (its own, else its name and description), `imageIds`, `available`: false when it is sold out, `listing` with its search engine settings), `description` the `ViewedValue` its type uses as description, or null), `variant` one of its shown variants or null (`?variant=<id>`), `chosen` the values chosen so far while no variant is (`?choose[colour]=Red`), `images` the resolved Sulu media of its picture. A value leads to a variant once every property is chosen. The gallery and the information sit in the Turbo frame `hive-catalog-product`, so a choice redraws only them. Blocks `meta` (in the page head when your page template has that block), `preview_notice` (in Sulu's preview, `preview` true: why visitors cannot see the product yet), `back`, `choices`, `description`, `details`, `selling` (for the Shop) and `linked` (`linked` has the products each *Linked products* property names, by its label), `fits_check` and `fits` (`fits` has a `FitView` per property that says what it fits) and `fitting` (`fitting` has the products that fit this one). Sulu's preview beside the product form renders it with `variant` null and then re-renders only its `body` block while the editor types, so what an override reads is set inside `catalog_content` |
| `catalog/category.html.twig`, `catalog/search.html.twig` | A category's page (`category` is a `CategoryPage` with its name, its shown products in order and its `place`, a `CategoryPlace` with the category above it and its subcategories; blocks `back` and `children`) and the search page (`search` is a `CatalogSearchPage`) |
| `catalog/_page.html.twig` | The frame of every catalogue page: the brand's stylesheet, the shell and the page; extends `theme.page_template`. A page names its element in block `catalog_element` and fills `catalog_content` |
| `catalog/_listing.html.twig`, `catalog/_choice.html.twig` | A list of products beside its filters (count, cards, paging, the text when nothing is found), and one property the variants differ in with a link per value. The list is the Turbo frame `hive-catalog-listing`: the filters inside it and a search form with `data-turbo-frame="hive-catalog-listing"` submit into it, a page that sets block `catalog_live` to `true` gets the `catalog-search` controller that submits them as the visitor types or ticks, and a link that leaves the list carries `data-turbo-frame="_top"`. The count keeps `data-yiggle--hive-bundle--catalog-search-target="count"` so it is read out |
| `catalog/_card.html.twig`, `catalog/_gallery.html.twig`, `catalog/_paging.html.twig`, `catalog/_filters.html.twig` | The parts of the catalogue's pages: a product in a list, a product's pictures, the links to other pages of a list, and the filter block. Override one to change that part on every page; every element's class comes from `hive_class()`, so the class map restyles them without an override. The pages are drawn in the house style, scoped by `data-hive-brand="catalog"` and `hive_catalog_brand()`; `hive_product_thumbnail(product)` gives a card's picture and `hive_product_category(id)` the category a product page leads back to |
| `catalog/_linked.html.twig` | Products that belong with the one on the page, as cards: `label` and `products`. Blocks `linked_title` and `linked_products` |
| `catalog/_finder.html.twig`, `catalog/_fit.html.twig`, `catalog/_fit_check.html.twig`, `catalog/_fits.html.twig`, `catalog/finder.html.twig` | Asking what a visitor has and saying what fits: see [The finder](finder.md#what-it-consists-of) |
| `catalog/_price.html.twig` | The price on a card and on a product's page: from-price, reduction with the lowest price before it (`days` long), the price per kilo, litre or metre (`offer.perUnit`), and whether VAT is in it. |
| `shop/_order.html.twig` | *Add to cart* on a product's page, or the hint to choose a variant first: `url`, `product`, `item` and `max`. The page is cached for every visitor, so show nothing of one visitor in it. The form submits into the Turbo frame `hive-cart-added` |
| `shop/cart.html.twig`, `shop/_cart_line.html.twig` | The cart: `cart` is a `CartView` (`lines`, `total`, `units`, `orderable`), a line a `CartLineView` (`name`, `units`, `item`, `total`, `was` when the price changed, `onlyLeft`, `tooMany`, `forSale`). Blocks `empty`, `checkout` and `cart_offers`. A changed number redraws the Turbo frame `hive-cart` |
| `shop/_cart_offers.html.twig` | What goes with the products in the cart: `offers`, each a `CartOffer` (`product`, and the `itemId` to add at once, null when a variant has to be chosen). Blocks `cart_offers_title`, `cart_offer_picture`, `cart_offer_name`, `cart_offer_price` and `cart_offer_button` |
| `shop/checkout.html.twig` | The page around the checkout form: `formId`. Blocks `back` and `form` |
| `shop/_added.html.twig` | What came of adding to or changing the cart, below the button and on the cart |
| `shop/withdrawal.html.twig` | The page around the withdrawal form: `formId`. Block `form` |
| `shop/_withdrawal_link.html.twig` | The link to withdraw from a purchase, for your site's footer: `{{ hive_withdrawal_link() }}`. Empty while no withdrawal form is online |
| `returns/return.html.twig`, `returns/_steps.html.twig`, `returns/start.html.twig` | What a customer sends back of an order, how to send it, and finding an order by its number: see the top of each. Blocks `return`, `return_form`, `return_reason`, `return_note`, `return_nothing`, `return_too_many` and `return_excluded` |
| `returns/_link.html.twig` | The link to announce a return, for your site's footer: `{{ hive_return_link() }}`. Empty while customers cannot do that on the site |
| `returns/mail/announced.html.twig`, `received`, `cancelled`, `to_shop`, each with a `.txt.twig`, and `returns/mail/_layout.html.twig` | The mails about a return: `number`, `reference`, `goods`, `instructions`, `path` and `site` |
| `shop/packing_slip.html.twig` | The page to print for a parcel: `locale` and `slips`, one per order. The blocks inside a slip read its `reference`, `date`, `address` (lines) and `lines`. Blocks `hive_packing_slip_styles`, `hive_packing_slip_head` for a logo and `hive_packing_slip_foot` |
| `shop/_stock_alert.html.twig`, `shop/stock_alert.html.twig`, `shop/mail/back_in_stock.html.twig`, `.txt.twig` | *Mail me when it is back*, what came of it and the mail |
| `shop/mail/cart.html.twig`, `shop/mail/cart.txt.twig` | *Mail me this cart*, and the reminder of a cart that was left |
| `shop/_rating.html.twig`, `shop/_reviews.html.twig`, `shop/review.html.twig`, `shop/mail/review.html.twig`, `shop/mail/review.txt.twig` | The stars of a product, its reviews, the page to write one and the mail that asks for it |
| `shop/_wish.html.twig`, `shop/_wishes.html.twig`, `shop/wish_list.html.twig`, `account/_wishes.html.twig` | *Keep on my wish list*, the products of a list, and the list as a page and in the account |
| `shop/_wish_list_link.html.twig` | The link to the wish list for your site's header: `{{ hive_wish_list_link() }}` |
| `shop/_cart_link.html.twig` | The link to the cart with the number of units, for your site's header: `{{ hive_cart_link() }}`. The browser fills in the number, so the page around it can be cached |
| `shared/pages/_site_page.html.twig` | The frame of pages that belong to no form, such as the account, in your house style: `hive_site_brand()` |
| `submission/flow/_later.html.twig` | *Save and go on later* below the buttons, when the form offers it |
| `submission/pages/later.html.twig`, `submission/pages/later_expired.html.twig` | What came of asking that link, and a link that is too old |
| `submission/mail/later.html.twig`, `submission/mail/later.txt.twig` | The mail with the link to go on |
| `account/login.html.twig`, `account/open.html.twig` | Where somebody asks a link to log in, and where that link goes |
| `account/account.html.twig` | The first page of the customer account; each section has its own template, such as `account/_orders.html.twig`. The blocks `account_title` and `account_menu` count for all its pages |
| `account/page.html.twig` | The page of one section; `account/_order.html.twig` is the one of an order |
| `account/_login.html.twig`, `account/_leave.html.twig` | The form to log in and the button to log out, on the pages of the account and on yours |
| `account/_frame.html.twig`, `account/part.html.twig` | A part of the account on a page of your own, from `{{ hive_account_part('orders') }}`: the frame on the page, and what fills it |
| `account/_link.html.twig` | The link to the account, for your site's header: `{{ hive_account_link() }}` |
| `account/mail/login.html.twig`, `account/mail/login.txt.twig` | The mail with the link |
| `catalog/_seo.html.twig` | The head of a product and a category page for search engines and social networks: description, `robots` `noindex`, canonical link (a variant's page points to its product), `hreflang` links, Open Graph and Twitter card tags, and a product's schema.org data from `hive_product_json_ld()`. `hive_catalog_head(kind, id)` gives the page's address and its address per language, `hive_category_search(id)` a category's search engine texts |
| `shared/pages/_layout.html.twig` | What every page of the bundle extends: `theme.page_template` or the page below, whichever block that one has |
| `shared/pages/_standalone.html.twig` | Page used when no `theme.page_template` is set, also for a step answered without Turbo; blocks `title`, `stylesheets` (the bundle's `hive.css` by default), `body` |
| `notification/mail/form_mail.html.twig`, `.txt.twig` | Mail, see [Mails](mails.md) |

The templates, their blocks, the form-theme blocks and the Twig functions on this page, the [JavaScript contract](#javascript-contract-keep-these-when-you-override)
and the hook classes are an extension point under the backward compatibility promise
([ADR 020](../../adr/020-frontend-contract.md) rule 10): a minor release does not rename or remove them. The markup
inside a template is not covered, so an override can still need a change after an upgrade.

Website templates must work under `script-src 'self'; style-src 'self'`: keep inline `<script>`, `style` attributes
and `on…` handlers out of your overrides and use a Stimulus controller instead.

## Twig functions

- `hive_class(element, extra = '')` – hook class(es) + configured classes + `extra`.
- `hive_width_class(width)` – `hive-col-N` + `classes.width_N`.
- `hive_heading(offset = 0)` – `h2` (or the configured level) plus offset.
- `hive_form_attributes(formId, attr = {}, receipt = false)` – Stimulus wiring of the form; pass `receipt` as
  `hive_shows_receipt(hiveForm)`, so the live receipt is wired only where the form shows one.
- `hive_page_template()` – configured page template or null.
- `hive_form_locale(hiveForm)` – the form's language, for `hive_money(currency, locale)`.
- `amountMinor|hive_money(currency, locale = null)` – an amount in minor units with its currency's decimals:
  `€ 12,50`, `¥1,500`, `KWD 1.250`. Use it instead of `(amount / 100)|format_currency(...)`.
- `moment|hive_date(locale = null)`, `moment|hive_datetime(locale = null)` – when something happened, written out in the
  language and the time zone of the site: `31 December 2026`, `31 Dec 2026, 18:00`. Twig's own `|date` shows the clock of the
  server.
- `hive_order_notices(hiveForm, receipt)` – the messages the order summary shows (commerce only).
- `hive_tax_label(row, locale = null)` – the name of a tax breakdown row: `VAT 21%`, `VAT 19% (Germany)`,
  `VAT reverse-charged`, `VAT exempt`, in the regime's name for the tax.
- `hive_product_url(id)`, `hive_category_url(id)` – the page of a product or category in the current language, or
  null when it has none (catalogue on).
- `hive_product_cards(products)` – what other slices show on the cards of these products, such as prices, by product id;
  `hive_product_selling(product, variant)` the same for a product's page, `hive_product_sections(product)` its parts, such as what is in a set (`true` as second argument: those of a `LeadingSectionInterface`, above the linked products) and reviews (`false`), `hive_product_facts(product)` what search engines read of those,
  `hive_product_offer(product, shown)` for its
  schema.org offer, `hive_product_comes_later(product, shown)` whether it can be ordered while nothing is there, and `hive_sells_products()` whether anything sells at all (catalogue on).
- `hive_finder(code, context = {})` – asks a visitor which car, printer or other thing they have, `hive_fit_url(code, productId)` the
  address of everything that fits one, `hive_fit_checks(product)` where to ask whether a product fits ([The finder](finder.md)). `hive_catalog_pages(total)` – how many pages a list has.
- `hive_tax_included(row, currency, locale = null)` – a consumer's line under the total: `Including €2.10 VAT (21%)`.

## Order summary

`pricing/order_summary/_order_summary.html.twig` renders what an order costs on the receipt step, the payment retry
page and the success page. It takes `receipt`, `locale` (the form's, from `hive_form_locale(hiveForm)`), `notices` (a
list of `OrderSummaryNotice`) `compact` (no title and no total, for the mobile bar) and `showTitle` (false when the page has its own heading). Everything is rendered on the
server, so it works without JavaScript; Turbo Streams replace it when an answer changes the price.

`receipt.buyer` says who the receipt is for, which decides how it shows tax: `receipt.buyer.business` is true for a business (subtotal excluding tax,
tax per rate, total) and false for a consumer (total and the tax it includes). The bundle decides it from who the form
sells to and what the customer filled in; a template only reads it. The confirmation mail follows the same view.

The tax rows are already decided, so a template only shows them:

- `receipt.vatBreakdown` – every row, for a business: `row.taxMinor`, `row.netMinor`, `row.grossMinor`,
  `row.percentage`, `row.kind` (`rate`, `foreign_rate`, `reverse_charge`, `zero_rated`, `exempt`) and `row.jurisdiction`.
  Lines taxed alike share a row, as on the invoice.
- `receipt.taxIncludedRows` – the rows a consumer is told about: tax their prices include, and an exemption.
- `receipt.notesReverseCharge` – whether the reverse-charge note belongs under the rows.

Name a row with `hive_tax_label(row, locale)` or `hive_tax_included(row, currency, locale)`, never from its kind in
Twig, so the order summary, the mails, the admin and the invoice say the same.

To change one part, override the template and extend the original:

```twig
{# templates/bundles/YiggleHiveBundle/pricing/order_summary/_order_summary.html.twig #}
{% extends '@!YiggleHive/pricing/order_summary/_order_summary.html.twig' %}

{% block order_summary_reverse_charge %}
    <p class="{{ hive_class('order_summary_note') }}">Reverse charge, article 196 VAT Directive.</p>
{% endblock %}
```

| Block | Shows |
|---|---|
| `order_summary_title` | The heading (not in compact mode or with `showTitle: false`) |
| `order_summary_notices` | Messages: VAT number being checked, VAT number not valid, item sold out, price changed, discount code that needs a larger order |
| `order_summary_lines` | The lines, grouped per repeated item, or the empty message |
| `order_summary_discount` | Discount lines, between the lines and the subtotal |
| `order_summary_subtotal` | Subtotal excluding tax (business view only) |
| `order_summary_tax_lines` | VAT per rate; "VAT reverse-charged" instead of 0 % on reverse charge (business view only) |
| `order_summary_reverse_charge` | The note under the VAT lines when VAT is reverse-charged |
| `order_summary_total` | The total (not in compact mode) |
| `order_summary_tax_included` | The VAT the total includes, one line per rate (consumer view only, not in compact mode) |

To add a message of your own, implement `Pricing\Application\OrderSummary\OrderSummaryNoticeProviderInterface`
(autoconfigured). It gets the form and the total, and is asked again whenever an answer changes the price:

```php
namespace App\Shop;

use Yiggle\Hive\Form\Domain\Model\FormInterface;
use Yiggle\Hive\Pricing\Application\OrderSummary\OrderSummaryNotice;
use Yiggle\Hive\Pricing\Application\OrderSummary\OrderSummaryNoticeProviderInterface;
use Yiggle\Hive\Shared\Domain\Money\Money;

final readonly class FreePresent implements OrderSummaryNoticeProviderInterface
{
    public function notices(FormInterface $form, Money $total): iterable
    {
        if ($total->minor >= 5000) {
            yield OrderSummaryNotice::message('You get a present with this order.');
        }
    }
}
```

The block names and the variables are covered by the backward compatibility promise like the templates above. A
sold-out message carries `data-hive-error-summary` and `tabindex="-1"`, so focus moves to it after a step render; keep
both in an override. Other messages use `role="status"` or `role="alert"`.

Editor HTML (success message, step instruction, mail introduction) is stored as entered. In an overridden template,
render it with `{{ value|sanitize_html('yiggle_hive.admin_html') }}` and never with `raw`; submitted answers
stay auto-escaped.

## JavaScript contract (keep these when you override)

- Every field row has class `hive-field`; required checkbox/radio groups are `fieldset.hive-field[data-required-group]`.
- Every field has an error container `.hive-errors` with id `{id}_errors`, also when empty; live validation streams `update` it.
- Visibility rules use `data-hive-condition*` / `data-hive-option-condition` on rows and options; a choice input sits inside its `<label>`.
- The step overview follows visibility rules live through `header[data-hive-stepper]`: segments and stepper items carry `data-hive-step`, later conditional steps `data-hive-step-condition` (rendered `hidden` while skipped), step numbers sit in `[data-hive-step-number]` and the total in `[data-hive-stepper-total]`. An overridden `_header.html.twig` without these attributes keeps the overview static until the next step.
- `_widget.html.twig` wraps the Turbo frame in the `step-focus` controller with an `aria-live` announcer next to the frame. After a frame render focus moves to the first shown `[data-hive-error-summary]` (the step's errors or a sold-out item), otherwise to the step heading `[data-hive-step-heading]` (`tabindex="-1"`), whose `data-hive-step-announcement` ("Step 2 of 3: title") is announced. Keep both attributes and `tabindex="-1"` in an overridden `_step_intro.html.twig` or `_error_summary.html.twig`.
- Repeatable groups use `data-controller="hive-repeatable"` and `data-hive-repeatable-*` targets. Their buttons are submit buttons named
  `hive_flow[navigator][rows]`, so they work without JavaScript; the script turns those with the target `button` into plain buttons.
- Receipt containers: `#hive-receipt-container`, `#hive-receipt-container-mobile`, `#hive-receipt-mobile-body`, `#hive-receipt-review`, and the visually hidden `#hive-receipt-announcer` (`aria-live="polite"`) that tells screen readers the new total. Keep it outside elements hidden by a media query, as `_sidebar.html.twig` does.
- Live validation listens to every `input`, `select` and `textarea` inside `.hive-field`, so your own input classes are fine.

## Element keys and hook classes

| Element | Hook classes |
|---|---|
| `shell` | `hive-shell` |
| `card` | `hive-card` |
| `inline` | `hive-inline` |
| `header` | `hive-header` |
| `progress` | `hive-progress` |
| `progress_bar` | `hive-progress-track` |
| `progress_segment` | `hive-progress-segment` |
| `progress_segment_done` | `hive-progress-segment is-done` |
| `progress_label` | `hive-progress-meta` |
| `stepper` | `hive-stepper` |
| `step` | `hive-stepper-item` |
| `step_current` | `hive-stepper-item is-current` |
| `step_done` | `hive-stepper-item is-done` |
| `step_marker` | `hive-stepper-dot` |
| `step_label` | `hive-stepper-label` |
| `layout` | `hive-layout` |
| `layout_with_receipt` | `hive-layout hive-has-receipt` |
| `main` | `hive-main` |
| `title` | `hive-title` |
| `lead` | `hive-lead` |
| `fields` | `hive-field-grid` |
| `field` | `hive-field` |
| `fieldset` | `hive-field hive-fieldset` |
| `label` | `hive-label` |
| `legend` | `hive-label hive-legend` |
| `required` | `hive-required` |
| `control` | `hive-control` |
| `input` | `hive-input` |
| `select` | `hive-input hive-select` |
| `textarea` | `hive-input hive-textarea` |
| `help` | `hive-help` |
| `errors` | `hive-errors` |
| `error` | `hive-error` |
| `error_summary` | `hive-error-summary` |
| `error_summary_title` | `hive-error-summary-title` |
| `error_summary_list` | `hive-error-summary-list` |
| `error_summary_item` | `hive-error-summary-item` |
| `choices` | `hive-selection-cards-container` |
| `choice` | `hive-selection-card` |
| `choice_input` | `hive-selection-input` |
| `choice_label` | `hive-selection-label` |
| `output` | `hive-output` |
| `offers` | `hive-offers` |
| `offer` | `hive-offer` |
| `offer_input` | `hive-offer__input` |
| `offer_date` | `hive-offer__date` |
| `offer_words` | `hive-offer__words` |
| `offer_name` | `hive-offer__name` |
| `offer_text` | `hive-offer__text` |
| `offer_left` | `hive-offer__left` |
| `offer_stub` | `hive-offer__stub` |
| `offer_price` | `hive-offer__price` |
| `count` | `hive-count` |
| `count_input` | `hive-count__input` |
| `count_button` | `hive-count__button` |
| `calendar` | `hive-calendar` |
| `calendar_month` | `hive-calendar__month` |
| `calendar_head` | `hive-calendar__head` |
| `calendar_title` | `hive-calendar__title` |
| `calendar_table` | `hive-calendar__table` |
| `calendar_day` | `hive-calendar__day` |
| `calendar_number` | `hive-calendar__number` |
| `calendar_note` | `hive-calendar__note` |
| `calendar_times` | `hive-calendar__times` |
| `scale` | `hive-scale` |
| `scale_steps` | `hive-scale__steps` |
| `scale_step` | `hive-scale__step` |
| `scale_input` | `hive-scale__input` |
| `scale_end` | `hive-scale__end` |
| `color` | `hive-color` |
| `color_picker` | `hive-color__picker` |
| `signature` | `hive-signature` |
| `signature_pad` | `hive-signature__pad` |
| `signature_tools` | `hive-signature__tools` |
| `signature_done` | `hive-signature__done` |
| `later` | `hive-later` |
| `later_row` | `hive-later__row` |
| `actions` | `hive-actions` |
| `actions_start` | `hive-actions-left` |
| `actions_end` | `hive-actions-right` |
| `button_primary` | `hive-btn hive-btn-primary` |
| `button_secondary` | `hive-btn hive-btn-secondary` |
| `button_link` | `hive-btn-link-muted` |
| `reset` | `hive-reset-wrapper` |
| `repeatable` | `hive-repeatable-field` |
| `repeatable_group` | `hive-repeatable-group` |
| `repeatable_rows` | `hive-repeatable-container` |
| `repeatable_row` | `hive-repeatable-row` |
| `repeatable_row_head` | `hive-repeatable-row-head` |
| `repeatable_row_title` | `hive-repeatable-row-title` |
| `repeatable_actions` | `hive-repeatable-actions` |
| `button_add` | `hive-btn-add` |
| `button_remove` | `hive-btn hive-btn-link hive-btn-remove` |
| `upload` | `hive-file-upload` |
| `file_list` | `hive-file-list` |
| `file_name` | `hive-file-name` |
| `file_size` | `hive-file-size` |
| `file_remove` | `hive-file-remove` |
| `file_limit` | `hive-file-limit` |
| `content_block` | `hive-content-block` |
| `content_block_title` | `hive-content-block-title` |
| `content_block_folded` | `hive-content-block-folded` |
| `content_block_image` | `hive-content-block-image` |
| `content_block_text` | `hive-content-block-text` |
| `aside` | `hive-aside` |
| `aside_card` | `hive-aside-card` |
| `receipt` | `hive-receipt` |
| `receipt_title` | `hive-receipt-title` |
| `receipt_empty` | `hive-receipt-empty` |
| `receipt_group` | `hive-receipt-group` |
| `receipt_group_title` | `hive-receipt-group-title` |
| `receipt_item_title` | `hive-receipt-group-item-title` |
| `receipt_lines` | `hive-receipt-lines` |
| `receipt_line` | `hive-receipt-line` |
| `receipt_line_description` | `hive-receipt-line-description` |
| `receipt_vat` | `hive-receipt-vat` |
| `receipt_total` | `hive-receipt-total` |
| `receipt_total_value` | `hive-receipt-total-value` |
| `receipt_tax_included` | `hive-receipt-tax-included` |
| `order_summary` | `hive-order-summary` |
| `order_summary_notices` | `hive-order-summary-notices` |
| `order_summary_notice` | `hive-order-summary-notice` |
| `order_summary_notice_blocking` | `hive-order-summary-notice hive-order-summary-notice-blocking` |
| `order_summary_discount` | `hive-order-summary-discount` |
| `order_summary_note` | `hive-order-summary-note` |
| `receipt_mobile` | `hive-receipt-mobile` |
| `receipt_mobile_summary` | `hive-mobile-header` |
| `receipt_mobile_body` | `hive-mobile-body` |
| `receipt_review` | `hive-receipt-review` |
| `captcha` | `hive-captcha` |
| `status` | `hive-success` |
| `status_card` | `hive-success-card` |
| `status_title` | `hive-success-title` |
| `status_text` | `hive-success-text` |
| `status_reference` | `hive-success-reference` |
| `status_actions` | `hive-success-actions` |
| `summary` | `hive-success-summary` |
| `summary_body` | `hive-summary-body` |
| `summary_section` | `hive-summary-section` |
| `summary_title` | `hive-summary-group-title` |
| `summary_list` | `hive-summary-list` |
| `summary_row` | `hive-summary-row` |
| `summary_item` | `hive-summary-item` |
| `summary_item_title` | `hive-summary-item-label` |
| `summary_item_details` | `hive-summary-item-details` |
| `summary_badge` | `hive-summary-badge` |
| `summary_price` | `hive-summary-price` |
| `answers` | `hive-answers` |
| `answers_step` | `hive-answers-step` |
| `answers_step_title` | `hive-answers-step-title` |
| `answers_list` | `hive-answers-list` |
| `answers_row` | `hive-answers-row` |
| `answers_entries` | `hive-answers-entries` |
| `answers_entry` | `hive-answers-entry` |
| `page` | `hive-page` |
| `page_card` | `hive-page-card` |
| `page_title` | `hive-page-title` |
| `page_amount` | `hive-page-amount` |
| `instead` | `hive-instead` |
| `alert_error` | `hive-alert hive-alert-error` |
| `preview_banner` | `hive-preview-banner` |

### Catalogue

The catalogue's pages use `shell` and `page` from the table above and these keys of their own:

| Element | Hook classes |
|---|---|
| `catalog_product` | `hive-catalog-product` |
| `catalog_category` | `hive-catalog-category` |
| `catalog_search` | `hive-catalog-search` |
| `catalog_back` | `hive-catalog-back` |
| `catalog_header` | `hive-catalog-header` |
| `catalog_title` | `hive-catalog-title` |
| `catalog_children` | `hive-catalog-category__children` |
| `catalog_children_nav` | `hive-catalog-category__subcategories` |
| `catalog_children_label` | `hive-catalog-category__subcategories-label` |
| `catalog_chip` | `hive-catalog-chip` |
| `catalog_gallery` | `hive-catalog-gallery` |
| `catalog_gallery_image` | `hive-catalog-gallery__image` |
| `catalog_info` | `hive-catalog-product__info` |
| `catalog_name` | `hive-catalog-product__name` |
| `catalog_sku` | `hive-catalog-product__sku` |
| `catalog_available` | `hive-catalog-product__available` |
| `catalog_sold_out` | `hive-catalog-product__sold-out` |
| `catalog_choice` | `hive-catalog-choice` |
| `catalog_choice_label` | `hive-catalog-choice__label` |
| `catalog_choice_options` | `hive-catalog-choice__options` |
| `catalog_details` | `hive-catalog-product__values` |
| `catalog_description` | `hive-catalog-product__description` |
| `catalog_notice` | `hive-catalog-product__notice` |
| `catalog_product_frame` | `hive-catalog-product__frame` |
| `catalog_listing` | `hive-catalog-listing` |
| `catalog_results` | `hive-catalog-listing__results` |
| `catalog_count` | `hive-catalog-listing__count` |
| `catalog_empty` | `hive-catalog-empty` |
| `catalog_products` | `hive-catalog-products` |
| `finder` | `hive-finder` |
| `finder_form` | `hive-finder__form` |
| `finder_field` | `hive-finder__field` |
| `finder_label` | `hive-finder__label` |
| `finder_error` | `hive-finder__error` |
| `finder_found` | `hive-finder__found` |
| `finder_answer` | `hive-finder__answer` |
| `finder_actions` | `hive-finder__actions` |
| `finder_again` | `hive-finder__again` |
| `fit` | `hive-fit` |
| `fit_chosen` | `hive-fit__chosen` |
| `fit_fold` | `hive-fit__fold` |
| `fit_summary` | `hive-fit__summary` |
| `fits` | `hive-fits` |
| `fits_check` | `hive-fits__check` |
| `fits_question` | `hive-fits__question` |
| `fits_all` | `hive-fits__all` |
| `fits_fold` | `hive-fits__fold` |
| `fits_summary` | `hive-fits__summary` |
| `fits_list` | `hive-fits__list` |
| `catalog_card` | `hive-catalog-card` |
| `catalog_card_picture` | `hive-catalog-card__picture` |
| `catalog_card_name` | `hive-catalog-card__name` |
| `catalog_card_badge` | `hive-catalog-card__badge` |
| `catalog_price` | `hive-catalog-price` |
| `catalog_price_amount` | `hive-catalog-price__amount` |
| `catalog_price_before` | `hive-catalog-price__before` |
| `catalog_price_note` | `hive-catalog-price__note` |
| `catalog_price_step` | `hive-catalog-price__step` |
| `catalog_price_promotion` | `hive-catalog-price__promotion` |
| `catalog_price_unit` | `hive-catalog-price__unit` |
| `shop_order` | `hive-shop-order` |
| `shop_order_units` | `hive-shop-order__units` |
| `catalog_order_button` | `hive-catalog-order__button` |
| `catalog_order_hint` | `hive-catalog-order__hint` |
| `shop_added` | `hive-shop-order__added` |
| `shop_notice` | `hive-shop-notice` |
| `stock_alert` | `hive-stock-alert` |
| `stock_alert_row` | `hive-stock-alert__row` |
| `wish` | `hive-wish` |
| `wish_button` | `hive-wish__button` |
| `wish_actions` | `hive-wish__actions` |
| `wishes` | `hive-wishes` |
| `cart` | `hive-cart` |
| `cart_frame` | `hive-cart__frame` |
| `cart_form` | `hive-cart__form` |
| `cart_lines` | `hive-cart__lines` |
| `cart_line` | `hive-cart__line` |
| `cart_picture` | `hive-cart__picture` |
| `cart_item` | `hive-cart__item` |
| `cart_name` | `hive-cart__name` |
| `cart_unit_price` | `hive-cart__unit-price` |
| `cart_note` | `hive-cart__note` |
| `cart_gain` | `hive-cart__gain` |
| `cart_one_short` | `hive-cart__one-short` |
| `cart_prices_of` | `hive-cart__prices-of` |
| `cart_units` | `hive-cart__units` |
| `cart_line_total` | `hive-cart__line-total` |
| `cart_remove` | `hive-cart__remove` |
| `cart_update` | `hive-cart__update` |
| `cart_summary` | `hive-cart__summary` |
| `cart_total` | `hive-cart__total` |
| `cart_checkout` | `hive-cart__checkout` |
| `checkout` | `hive-checkout` |
| `cart_link` | `hive-cart-link` |
| `cart_link_count` | `hive-cart-link__count` |
| `cart_withdrawal` | `hive-cart__withdrawal` |
| `withdrawal_link` | `hive-withdrawal-link` |
| `return_link` | `hive-return-link` |
| `return_form` | `hive-return-form` |
| `return_lines` | `hive-return-form__lines` |
| `return_line` | `hive-return-form__line` |
| `return_units` | `hive-return-form__units` |
| `return` | `hive-return` |
| `return_title` | `hive-return__title` |
| `return_steps` | `hive-return__steps` |
| `return_address` | `hive-return__address` |
| `account` | `hive-account` |
| `account_head` | `hive-account__head` |
| `account_section` | `hive-account__section` |
| `account_section_title` | `hive-account__section-title` |
| `account_rows` | `hive-account__rows` |
| `account_row` | `hive-account__row` |
| `account_row_main` | `hive-account__row-main` |
| `account_row_title` | `hive-account__row-title` |
| `account_row_detail` | `hive-account__row-detail` |
| `account_row_side` | `hive-account__row-side` |
| `account_state` | `hive-account__state` |
| `account_actions` | `hive-account__actions` |
| `account_empty` | `hive-account__empty` |
| `account_menu` | `hive-account__menu` |
| `account_menu_link` | `hive-account__menu-link` |
| `account_lines` | `hive-account__lines` |
| `account_line` | `hive-account__line` |
| `account_form` | `hive-account__form` |
| `account_addresses` | `hive-account__addresses` |
| `account_part` | `hive-account-part` |
| `account_link` | `hive-account-link` |
| `catalog_paging` | `hive-catalog-paging` |
| `catalog_search_form` | `hive-catalog-search__form` |
| `catalog_filters` | `hive-catalog-filters` |
| `catalog_filters_fold` | `hive-catalog-filters__fold` |
| `catalog_filters_summary` | `hive-catalog-filters__summary` |
| `catalog_filters_fields` | `hive-catalog-filters__fields` |
| `catalog_filter` | `hive-catalog-filters__filter` |
| `catalog_filter_legend` | `hive-catalog-filters__legend` |
| `catalog_filter_option` | `hive-catalog-filters__option` |
| `catalog_range` | `hive-catalog-filters__range` |
| `catalog_slider` | `hive-catalog-filters__slider` |
| `catalog_slider_handle` | `hive-catalog-filters__handle` |
| `catalog_checkbox` | `hive-catalog-checkbox` |
| `catalog_input` | `hive-catalog-input` |
| `catalog_button` | `hive-catalog-button` |

Before you upgrade, compare your overrides with the bundle's templates: overrides are copies and drift over releases.

The catalogue pages use the classes `hive-catalog-product`, `hive-catalog-category`, `hive-catalog-search` and
`hive-catalog-filters` with their `__` parts; `hive.css` styles them with the house style's colours in the
`yiggle.components` layer, so a host's own styles outside that layer win.
