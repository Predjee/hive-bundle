# Invoices: blocks

> **Status:** definitions for 0.8, approved 2026-12-16 ([ADR 046](../../adr/046-invoices-get-their-own-context.md)).

A block shows one part of an invoice in a zone. The bundle ships the blocks a tax invoice needs; a host adds its own
with `#[AsInvoiceBlock]`.

## The contract

`InvoiceBlockInterface` (`@api`, `Invoicing\Application\Layout`):

| Method | Returns | Meaning |
|--------|---------|---------|
| `label()` | `string` | Translation key (domain `admin`) the editor picks the block by. |
| `allowedZones()` | `list<InvoiceZone>` | Where the editor may place it. |
| `isRequired()` | `bool` | Required blocks cannot be removed from a layout. |
| `unavailableReason()` | `?string` | Null while the block works; otherwise a translation key (domain `admin`) naming what the site lacks, such as a package. The editor no longer offers it, and `yiggle:hive:check` warns while a layout uses it. |
| `settings()` | `InvoiceBlockSettings` | The block's settings, built like a settings section's fields: text (one value or one per locale), a switch or a single choice. |
| `template()` | `string` | The Twig template that renders it. It receives `invoice`, `layout` (`footerText`, `logo` as a data URI or null), `zone` (the zone's key) and the values of `context()`. |
| `context(InvoiceView $invoice, array $settings)` | `array<string, mixed>` | The values its template receives besides those. |
| `estimatedHeight(InvoiceZone $zone, array $settings)` | `int` | About how many millimetres it takes in that zone for typical content. The editor warns when a zone's blocks pass `InvoiceZone::heightInMillimetres()` (header 25, address window and details 45, footer 30); it never refuses. |

Register a block with `#[AsInvoiceBlock(key: 'app.loyalty_points')]`; autoconfiguration tags it. The key is a unique
id prefixed by its owner (`hive.lines`, `app.loyalty_points`) and is stored in layout versions, so it never changes.
Two blocks with the same key fail the container build. A layout version that names a block no longer registered still renders, without that block, and the
editor sees which block is missing.

A block receives the formatted `InvoiceView`, never the entities: it cannot run a query, and every amount it
shows is already formatted for the invoice's currency and language. Every value it shows comes from customer input
or settings, so its template escapes everything and never renders HTML from a value.

`InvoiceView::$tax` (`InvoiceTaxView`) names the tax as the invoice's seller and buyer use it (`name`, `nameInSentence`,
`numberLabel`) and says whether the seller charges tax (`charged`), whether it is reverse-charged and whether a price is exempt
(`exempt`).

`InvoiceView::$payment` (`InvoicePaymentView`) holds what an invoice issued before payment asks for: amount due, due
date, payment terms, reference and the seller's account. It is `null` on an invoice issued on payment and on a credit
note, so a block that shows payment details checks it first.

## Shipped blocks

| Key | Block | Settings |
|-----|-------|----------|
| `hive.logo` | Logo | size (small, medium, large) |
| `hive.document_title` | Document title | — |
| `hive.seller` | Seller details | whether the bank account and the e-mail address show |
| `hive.buyer_address` | Buyer address | — |
| `hive.invoice_details` | Invoice details | — |
| `hive.lines` | Lines | — |
| `hive.totals` | Totals | — |
| `hive.tax_note` | Tax note | —; the reverse-charge note, that no tax is charged, or that a price is exempt (`InvoiceTaxView::$exempt`) |
| `hive.payment_instructions` | Payment instructions | —; required, in the notes. Amount due, due date, payment reference, the bank account and the payment terms of an invoice issued before payment; empty on any other document |
| `hive.payment_qr_code` | Payment QR code | —; in the notes. An EPC QR code a banking app scans, only on an invoice that asks for euro to an IBAN in a SEPA country and only with `bacon/bacon-qr-code` installed; empty otherwise |
| `hive.free_text` | Free text | the text, per language |
| `hive.payment_details` | Payment details | the text, per language; the bank account as it stood on the invoice, unless the payment instructions already name it |
| `hive.page_number` | Page number | — |

## What a required block always shows

The required blocks together hold what Dutch and Belgian law ask of a tax invoice, so no layout can produce an invoice
that lacks one of these:

- the seller's name, address, VAT number (when they charge VAT) and chamber of commerce or enterprise number;
- the buyer's name and address, and for a business its VAT number;
- the document title, number and date, and for a credit note the invoice it corrects;
- every line with description, quantity, unit price and VAT rate;
- the amount without VAT and the VAT per rate, and the total;
- *VAT reverse-charged* when the customer accounts for the VAT.

A required block has no setting that hides one of these values.

## Not in 0.8

- **Simplified invoices.** A full invoice is always valid, also below the simplified invoice threshold for consumers;
  a second format would only double the rules.
