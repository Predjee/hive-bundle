# Data model

> **Who is this for:** developers who read the tables, write a report on them or wonder where something is kept.
> **What you will know:** every table of the bundle, what a row in it says, and how the tables hang together.

A site has the tables of the slices it uses ([ADR 084](../adr/084-a-site-has-the-tables-it-uses.md)); the migrations of each are in `modules/<slice>/migrations`
([ADR 012](../adr/012-bundle-owned-migrations.md)). Never write to them from your own code: call an `@api` service or listen to an event ([Reference](reference.md)). For
data of your own, make a table of your own that points at the uuid of ours ([Own data](extending/own-data.md)).

Four habits explain most of what you see:

- **A slice points at another one by id, without a foreign key.** `item_id` and `product_id` in the shop are ids of the catalogue. In the diagrams these are dotted.
- **What was sold is a copy.** Orders, invoices and refunds repeat names, prices and tax, and are never worked out again.
- **Money is a whole number of the smallest unit**: `amount_cents` is 1250 for € 12.50. There are no floats.
- **Tokens are kept as a hash.** Who reads the table can open no cart, account or saved form with it.

## The heart of it

```mermaid
erDiagram
    hive_forms ||--o{ hive_submission : receives
    hive_submission ||--o{ hive_submission_payment : "is paid with"
    hive_submission ||--o| hive_orders : "is an order"
    hive_orders ||--|{ hive_order_lines : contains
    hive_orders ||--o{ hive_invoices : "is billed with"
    hive_orders ||--o{ hive_refunds : "gives back"
    hive_orders ||--o| hive_shop_fulfilments : "is sent"
    hive_catalog_products ||..o{ hive_order_lines : "item_reference"
    hive_submission ||--o| hive_crm_contact_links : "came from"
```

Everything somebody sends is a submission. It is an order too as soon as it has a price.

## Forms

```mermaid
erDiagram
    hive_forms ||--o{ hive_steps : has
    hive_steps ||--o{ hive_step_fields : places
    hive_step_fields }o--|| hive_fields : configures
    hive_forms ||--o{ hive_form_versions : "went live as"
    hive_forms ||--o{ hive_saved_answers : "is halfway in"
    hive_forms ||--o{ hive_submission : receives
    hive_form_definitions ||--o{ hive_submission : "was answered as"
    hive_submission ||--o{ hive_reservations : holds
    hive_submission ||--o{ hive_sent_notifications : "was mailed"
    hive_submission ||..o{ hive_webhook_attempts : "was passed on"
```

| Table | One row says |
|-------|--------------|
| `hive_forms` | A form: its settings, mails, webhooks and language; `changes_waiting` when the editor saved something that is not live |
| `hive_steps`, `hive_step_fields`, `hive_fields` | A step; a question on it, with its width, order and rules; what the question is |
| `hive_form_versions` | The questions as visitors got them from one moment on |
| `hive_form_definitions` | The questions as they were answered, stored once per content, so an old submission keeps its own |
| `hive_form_brand` | The look, colour and logo of one form that differ from the house style |
| `hive_submission` | What somebody sent: `data` holds the answers per step, `status` where it stands |
| `hive_reservations` | So many places, or units of a product, held or taken by a submission: `form:…` or `shop:…` |
| `hive_saved_answers` | What a visitor filled in so far, sealed with the key in the link they got |
| `hive_sent_notifications` | A mail of a submission, claimed before it is sent, so it goes out once |
| `hive_sent_digests` | The daily summary of a form that was sent |
| `hive_webhook_attempts` | A delivery to another system and what it answered |

## Money

```mermaid
erDiagram
    hive_submission ||--o{ hive_submission_payment : "one row per attempt"
    hive_submission ||--o| hive_orders : places
    hive_orders ||--|{ hive_order_lines : contains
    hive_orders ||--o{ hive_order_received_payments : "by hand"
    hive_orders ||--o{ hive_refunds : "gives back"
    hive_submission_payment ||--o{ hive_refunds : "is refunded by"
    hive_orders ||--o{ hive_invoices : "invoice, credit notes"
    hive_invoice_layout_versions ||--o{ hive_invoices : "looks like"
    hive_invoices ||..o| hive_einvoice_delivery : "went out as"
    hive_orders ||--o{ hive_order_handovers : "is known elsewhere"
    hive_discount_code_series ||--o{ hive_discount_codes : made
```

| Table | One row says |
|-------|--------------|
| `hive_form_payment_settings`, `hive_form_invoice_settings` | How one form is paid; whether it sends invoices, with which term and reminders |
| `hive_submission_payment` | One attempt to pay. A retry is a new row. `follow_up` holds what still has to be told about its last change |
| `hive_orders` | What was sold to whom: state, currency, total, the tax profile and the addresses of the customer. Never calculated again |
| `hive_order_lines` | A line as the customer saw it, with its tax decision and where its price came from. Lines with the same position are one line on the receipt |
| `hive_order_received_payments` | Money an editor recorded by hand |
| `hive_refunds` | Money that goes back, for which lines; the idempotency key makes clicking twice harmless, and `told_at` says that invoices, mails and stock heard of it |
| `hive_order_handovers` | What another system knows about an order, and when it is told again |
| `hive_invoices` | An invoice or credit note: a snapshot that never changes |
| `hive_invoice_sequences` | The last number of a series and year, raised in the transaction that stores the invoice |
| `hive_invoice_layouts`, `hive_invoice_layout_versions` | The layout, and every version an invoice was made with |
| `hive_einvoice_delivery` | How an invoice went out over Peppol, and what became of it |
| `hive_discount_codes`, `hive_discount_code_series` | A code; a series of codes that share their terms |
| `hive_discount_code_forms`, `hive_discount_code_series_forms` | The forms a code or series is for, when it is not for all |
| `hive_tax_rates`, `hive_tax_rate_findings` | A rate somebody added, from a day on; a difference with the official rates |
| `hive_shop_settings` | The business settings. One row |

## Catalogue

```mermaid
erDiagram
    hive_catalog_product_types ||--o{ hive_catalog_products : types
    hive_catalog_product_types ||--o{ hive_catalog_product_type_attributes : has
    hive_catalog_attributes ||--o{ hive_catalog_product_type_attributes : "used in"
    hive_catalog_attributes ||--o{ hive_catalog_attribute_options : offers
    hive_catalog_products ||--o{ hive_catalog_variants : has
    hive_catalog_products ||--o{ hive_catalog_values : "is filled with"
    hive_catalog_attributes ||--o{ hive_catalog_values : "gives meaning"
    hive_catalog_products ||--o{ hive_catalog_stock : "is counted"
    hive_catalog_products ||--o{ hive_catalog_product_categories : in
    hive_catalog_categories ||--o{ hive_catalog_product_categories : holds
```

| Table | One row says |
|-------|--------------|
| `hive_catalog_product_types`, `hive_catalog_product_type_attributes` | A kind of product; a property it has, required or not, the same for all variants or not |
| `hive_catalog_attributes`, `hive_catalog_attribute_groups`, `hive_catalog_attribute_options` | A property; the tab it is on; a choice it offers |
| `hive_catalog_products`, `hive_catalog_variants` | A product; one version of it |
| `hive_catalog_values` | One value, in the column of its kind, per language when it has one |
| `hive_catalog_skus` | An article number in use, so it exists once over products and variants |
| `hive_catalog_stock` | Units on hand. No row: not counted, always available |
| `hive_catalog_set_parts` | So many units of another item in a set |
| `hive_catalog_categories`, `hive_catalog_product_categories` | A category; a product in it, at its place |
| `hive_catalog_product_drafts` | Changes to a product in one language that are not live yet: only what differs |
| `hive_catalog_product_seo` | The texts for search engines and the URL part of a product in one language |
| `hive_catalog_completeness` | How many required values a product or variant has in a language |
| `hive_catalog_hidden_channels` | A website that does not show a product |
| `hive_catalog_item_feeds`, `hive_catalog_product_syncs` | Which system keeps a field; when a system last named a product |
| `hive_catalog_jobs`, `hive_catalog_job_items` | An import or bulk change; one row or product of it |
| `hive_catalog_product_type_translations`, `hive_catalog_attribute_translations`, `hive_catalog_attribute_group_translations`, `hive_catalog_attribute_option_translations`, `hive_catalog_category_translations` | A name in one language |

Columns, keys and how a value is found are in [Catalog model](catalog/model.md).

## Shop

```mermaid
erDiagram
    hive_catalog_products ||..o{ hive_shop_prices : costs
    hive_catalog_products ||..o{ hive_shop_sales : "is in the sale"
    hive_catalog_products ||..o{ hive_shop_terms : "is sold as"
    hive_shop_carts ||--o{ hive_shop_cart_lines : holds
    hive_shop_gift_cards ||..o{ hive_shop_carts : "pays for"
    hive_shop_gift_cards ||--o{ hive_shop_gift_card_uses : "went up and down"
    hive_orders ||--o| hive_shop_fulfilments : "is handled"
    hive_shop_delivery_methods ||..o{ hive_shop_fulfilments : by
    hive_orders ||--o{ hive_shop_parcels : "goes out in"
    hive_shop_parcels ||--o| hive_shop_parcel_labels : wears
    hive_orders ||--o{ hive_shop_withdrawals : "is withdrawn"
    hive_orders ||--o{ hive_returns : "comes back in"
    hive_returns ||--o| hive_return_labels : wears
```

| Table | One row says |
|-------|--------------|
| `hive_shop_prices` | What an item costs from a moment on. Rows are only added, so what it cost before stays known |
| `hive_shop_sales`, `hive_shop_price_agreements`, `hive_shop_promotions` | A sale of a product; other prices for a group or for more at once; 3 for 2 |
| `hive_shop_terms` | How an item is sold: tax category, goods or a service, withdrawal, on order, gift card, what the customer writes |
| `hive_shop_carts`, `hive_shop_cart_lines` | A cart; units of an item in it, with the price the visitor saw |
| `hive_shop_delivery_methods` | A way to get the goods, with its prices per country and weight |
| `hive_shop_fulfilments` | Where the goods of an order are |
| `hive_shop_parcels`, `hive_shop_parcel_labels` | What went out at one moment; its label and where it is now |
| `hive_shop_withdrawals` | An order somebody withdrew from |
| `hive_returns`, `hive_return_labels` | What comes back of an order, how many arrived and can be sold again; the label for the way back |
| `hive_return_settings` | How this shop takes goods back; one row |
| `hive_shop_gift_cards`, `hive_shop_gift_card_uses` | A gift card; money that went on or off it |
| `hive_shop_reviews`, `hive_shop_wishes`, `hive_shop_stock_alerts` | A review; a product on a wish list; somebody who waits for a mail when it is back |

## Order picking and warehouse

```mermaid
erDiagram
    hive_picking_rounds ||--|{ hive_picking_orders : "has boxes"
    hive_picking_orders ||--|{ hive_picking_goods : "needs"
    hive_picking_shelf_places ||..o{ hive_picking_goods : "lies at"
    hive_warehouse_places ||--o{ hive_warehouse_goods : holds
    hive_warehouse_places ||..o{ hive_warehouse_moves : "by code"
```

| Table | One row says |
|-------|--------------|
| `hive_picking_rounds`, `hive_picking_orders`, `hive_picking_goods` | A walk past the shelves; an order in it, with its box; units to take for it |
| `hive_picking_shelf_places` | Where a product lies, for a site without the warehouse |
| `hive_warehouse_places` | A place with its code |
| `hive_warehouse_goods` | So many units of an item on a place |
| `hive_warehouse_moves` | What happened to goods: received, put away, moved, counted, sent, returned |

## Tickets

```mermaid
erDiagram
    hive_ticket_occasions ||--|{ hive_ticket_parts : "checks"
    hive_ticket_occasions ||--|{ hive_ticket_kinds : "has"
    hive_ticket_occasions ||--o{ hive_ticket_slots : "at"
    hive_ticket_parts |o--o{ hive_ticket_slots : "at its own"
    hive_ticket_occasions ||--o{ hive_ticket_time_rules : "is planned by"
    hive_ticket_parts |o--o{ hive_ticket_time_rules : "has its own"
    hive_ticket_time_rules ||--o{ hive_ticket_time_hours : "is open at"
    hive_ticket_kinds ||--|{ hive_ticket_access : "opens"
    hive_ticket_access }o--|| hive_ticket_parts : "for"
    hive_forms ||--o| hive_ticket_forms : "gives"
    hive_ticket_forms }o--|| hive_ticket_occasions : "tickets of"
    hive_ticket_kinds ||--o{ hive_ticket_products : "is sold as"
    hive_ticket_kinds ||--o{ hive_ticket_sales : "sold at the door"
    hive_submission |o--o{ hive_tickets : "has"
    hive_ticket_sales |o--o{ hive_tickets : "has"
    hive_tickets ||--|{ hive_ticket_has_kind : "is"
    hive_ticket_has_kind }o--|| hive_ticket_kinds : "of"
    hive_ticket_slots |o--o{ hive_tickets : "for"
    hive_tickets ||--o{ hive_ticket_has_slot : "also comes at"
    hive_ticket_has_slot }o--|| hive_ticket_slots : "of a part"
    hive_ticket_occasions ||--o{ hive_ticket_news : "is told"
    hive_ticket_news ||--o{ hive_ticket_news_receivers : "to"
    hive_ticket_news_receivers }o--|| hive_submission : "of"
    hive_ticket_news |o--o{ hive_tickets : "calls off"
    hive_tickets ||--o{ hive_ticket_entries : "let somebody in"
    hive_ticket_occasions ||--o{ hive_ticket_gates : "has doors"
    hive_ticket_gates }o--o| hive_ticket_parts : "checks"
    hive_ticket_gates ||--o{ hive_ticket_gate_phones : "is scanned by"
    hive_ticket_gates }o--o{ hive_ticket_machines : "opens by itself with"
```

| Table | One row says |
|-------|--------------|
| `hive_ticket_occasions` | What there are tickets for: an evening, a festival, a season |
| `hive_ticket_parts` | Something of it that is checked by itself, with its hours |
| `hive_ticket_kinds`, `hive_ticket_access` | A kind of ticket with its price and places; how often it opens a part |
| `hive_ticket_time_rules`, `hive_ticket_time_hours` | The planning: the usual week, or a period that differs from it, with the hours of each weekday. The shortest period that has a day counts; no hours is closed |
| `hive_ticket_slots` | A time people can choose, with its places and what a ticket costs more then. Made from the planning (`planned_as`); `by_hand` when somebody changed this one, `closed` when it cannot be chosen any more |
| `hive_ticket_forms`, `hive_ticket_products` | This form gives everybody that kind; this item of the shop is that kind |
| `hive_ticket_sales` | So many were sold at the door, and how they were paid |
| `hive_ticket_news`, `hive_ticket_news_receivers` | What everybody was told, also that it is called off; per registration whether they heard it and what happened to their money |
| `hive_tickets`, `hive_ticket_has_kind`, `hive_ticket_has_slot` | One person of a registration, an order or a sale, with the code, whether it still counts, what it is and what that cost; the times of parts that have their own |
| `hive_ticket_entries` | Somebody came in, once per ticket, part and `turn`: `#1` of a card, `2027-05-18#1` of a day. `left_at` when they were scanned on the way out |
| `hive_ticket_gates` | A door, until when it works and what its phones may do. Another `round` is another link; the link itself is not stored |
| `hive_ticket_gate_phones` | A phone that scans there, whose it is and a hash of what it proves itself with. Gone when it is disconnected |
| `hive_ticket_machines` | A turnstile or another gate of the site that opens by itself, a hash of its key and when it last asked |
| `hive_ticket_gate_has_machine` | At which doors it does |

Places that are taken are rows of `hive_reservations`, as for any form, with `ticket:` and the id of the kind or the time.

## Contacts and account

The contact itself is Sulu's (`co_contacts`). Hive keeps only what Sulu does not know ([CRM model](crm/model.md)).

```mermaid
erDiagram
    co_contacts ||..o{ hive_crm_contact_links : sent
    hive_crm_contact_links |o--|| hive_submission : "of"
    co_contacts ||..o{ hive_crm_mail_consents : gave
    co_contacts ||..o{ hive_crm_contact_notes : "is remembered with"
    co_contacts |o..o| hive_crm_contact_merges : "is the same person as"
    co_contacts ||..o{ hive_account_keys : "logs in with"
```

| Table | One row says |
|-------|--------------|
| `hive_crm_contact_links` | Which contact sent a submission |
| `hive_crm_contact_merges` | Two contacts are one person |
| `hive_crm_made_contacts` | Hive made this contact, so it may remove it too |
| `hive_crm_mail_consents` | Somebody said yes to mailings, when and to which words, and when they took it back |
| `hive_crm_contact_groups` | A group and its conditions; who is in it is worked out each time |
| `hive_crm_contact_notes` | A note about somebody, and when to come back to it |
| `hive_crm_forms_without_contacts` | Senders of this form become no contacts |
| `hive_account_keys` | A link to log in, or a browser that is logged in |
| `hive_account_shown_forms` | A form whose submissions show in the account |

## For the whole site

| Table | One row says |
|-------|--------------|
| `hive_brand` | The house style. One row |
| `hive_mail_volume` | A mail that went out, kept a day to count against the limit of the host |

## How long things stay

| What | Until |
|------|-------|
| Submissions, with their payments and orders | The time set on the form. An order with an invoice stays as a record, without the answers ([Retention](../user/submissions.md#retention-and-purging)) |
| Carts | `shop.cart_days` after the last change |
| Prices | The product is gone from the catalogue and its trash |
| Rounds | `picking.keep_days` |
| Form versions | The last fifty |
| Contacts made by Hive | `yiggle:hive:forget-contacts`, once nothing is left of them |
