# Invoices: model

> **Status:** definitions for 0.8, approved 2026-12-16 ([ADR 046](../../adr/046-invoices-get-their-own-context.md)).

## Tables

### `hive_invoice_layouts`

| Column | Type | Notes |
|--------|------|-------|
| `id` | `varchar(36)` | UUID v7 |
| `name` | `varchar(100)` | shown in the admin |
| `current_version_id` | `varchar(36)` | FK `hive_invoice_layout_versions.id`, set once the first version is saved |
| `updated_at` | `datetime_immutable` | |

0.8 has one layout per installation; the table allows more so a layout per form can follow without a schema change.

### `hive_invoice_layout_versions`

| Column | Type | Notes |
|--------|------|-------|
| `id` | `varchar(36)` | UUID v7 |
| `layout_id` | `varchar(36)` | FK `hive_invoice_layouts.id`, `ON DELETE RESTRICT` |
| `number` | `int` | 1, 2, 3 … per layout; unique together with `layout_id` |
| `definition` | `json` | zones with their block placements, body mode and style (below) |
| `logo` | `mediumblob` null | the logo itself, PNG or JPEG, at most 500 KB |
| `logo_type` | `varchar(20)` null | `image/png` or `image/jpeg` |
| `brand` | `json` | the house style as published: accent, body and heading font with their `.ttf` paths |
| `hash` | `varchar(64)` | SHA-256 of the definition, brand and logo; saving an unchanged layout makes no new version |
| `created_at` | `datetime_immutable` | |
| `created_by` | `int` null | Sulu user id, for the activity log |

A version is never updated or deleted while an invoice refers to it.

The house style's logo is copied into the version instead of pointing to a Sulu media item, and its colour and fonts
are kept with it: changing the house style or the media later would otherwise change invoices that are already
issued.

### `hive_invoices` (existing)

Gains `layout_version_id` (`varchar(36)`, FK `hive_invoice_layout_versions.id`, `ON DELETE RESTRICT`, not null)
and what an invoice asks to be paid:

| Column | Type | Notes |
|--------|------|-------|
| `issue_date` | `date`, null | The seller's calendar day in the shop's time zone; empty before 0.8, when the day of `issued_at` is the date |
| `amount_due_cents` | `int`, default 0 | The total on an invoice issued before payment (`on_placement`), 0 once the money was in and on a credit note |
| `due_date` | `date`, null | Issue date plus the payment term, only with an amount due |
| `payment_term_days` | `int`, null | The form's term, or the shop's when the form has none |
| `payment_reference` | `varchar(40)`, null | Made from the invoice number by the shop's payment reference scheme |
| `overdue_noticed_at` | `datetime_immutable`, null | When the daily check first found it overdue and dispatched `InvoiceOverdueEvent`; overdue itself is derived |
| `reminders_sent` | `smallint`, default 0 | The number of the latest payment reminder sent, counted before its mail is queued |

Everything else stays as stored since 0.7. In the model these columns are `InvoicePaymentTerms`, which owns the overdue
and reminder rules; the lines, their sums, the tax breakdown, the currency and the total are `InvoiceLines`. Both are
Doctrine embeddables on the same table, so the columns keep their names.

### `hive_form_invoice_settings`

| Column | Type | Notes |
|--------|------|-------|
| `form_uuid` | `varchar(36)` | PK, FK `hive_forms.uuid`, `ON DELETE CASCADE` |
| `invoice_mode` | `varchar(20)` | `off`, `on_payment` or `on_placement` |
| `payment_term_days` | `int`, null | Overrides the shop's payment term for invoices issued on placement |
| `reminder_days` | `json`, null | Up to three days after the due date, ascending, on which an overdue invoice is reminded; null for none |

The answer to *Send an invoice?* moves here from `hive_form_payment_settings.invoice_mode`, so the payment settings
no longer know invoices.

## The definition

```json
{
  "bodyMode": "every_line",
  "style": {
    "accentColor": "#B45309",
    "font": "sans",
    "footerText": { "en": "Thank you!", "nl": "Bedankt!" }
  },
  "zones": {
    "header_left": [{ "block": "hive.logo", "settings": { "size": "medium" } }],
    "header_right": [{ "block": "hive.document_title", "settings": {} }, { "block": "hive.seller", "settings": {} }]
  }
}
```

- **Body mode** (`InvoiceBodyMode`): `every_line` shows each order line; `grouped` adds lines with the same label,
  unit price and tax decision into one line with their summed quantity. Both add up to the same totals.
- **Style** (`InvoiceStyle`): a footer text per language. The colour, fonts and logo are the house style's
  (`InvoiceBrand`, kept per version): the accent is the brand's *primary text* colour and must reach 4.5:1 against
  white, as it colours headings and totals.
- **Texts per language**: free text, payment details and the footer hold one text per locale. An invoice renders in
  its form's language and falls back to the application's default locale when that text is empty.

## Rules

Checked on save by `InvoiceLayoutVersion`, whatever the admin sends:

- every required block is placed exactly once;
- every block sits in a zone it allows;
- every block key is registered (a missing block can only be kept from an older version, never added);
- the settings pass the block's own fields;
- the house style's accent reaches 4.5:1 against white;
- the house style's logo is a PNG or JPEG of at most 500 KB.

## Migration

The one 0.8 migration:

1. creates the three new tables;
2. creates the layout *Standard* with version 1, whose definition renders exactly the 0.7 invoice: no logo, the 0.7
   colours and font (DejaVu Sans), the blocks in the 0.7 order;
3. sets `layout_version_id` of every existing invoice to that version;
4. moves every form's `invoice_mode` into `hive_form_invoice_settings` and drops the column from
   `hive_form_payment_settings`;
5. drops `hive_submission_payment.return_url`, unused since 0.7;
6. adds the payment columns to `hive_invoices`: existing invoices were all issued once paid, so their amount due is 0;
7. adds `hive_orders.payment_method`: `offline` for an order of a form paid outside the site that never started an
   online payment, `online` for every other order; and `hive_form_payment_settings.business_transfer_allowed`, off.

Every order records how it is paid, `OrderInterface::getPaymentMethod()`: always `OrderPaymentMethod::Offline` on a
form paid outside the site, and on an online form that allows business transfer when an identified business
(`CustomerTaxProfile::isIdentifiedBusiness()`: company name and a tax id not reported unknown) chose it; the server
rejects the choice for anyone else. An invoice is issued on placement only for an `Offline` order whose *Send an
invoice?* is `on_placement`; an order paid online is invoiced on payment, with nothing due. Paying the order
later issues no second invoice.

A host that overrode the 0.7 invoice template moves its changes into block templates or the layout; the UPGRADE step
says how.
