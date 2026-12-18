# ADR 050: Send e-invoices through channels, written from one EN 16931 document

## Status

Accepted (2026-12-18).

## Context

A business buyer increasingly expects a structured invoice instead of a PDF. Belgium requires Peppol for domestic B2B
invoices since 2026-01-01; Germany requires businesses to receive EN 16931 invoices since 2025 and to issue them from
2027 or 2028; the Netherlands advises Peppol. [ADR 045](045-invoices-and-customer-account-get-their-own-release.md)
puts e-invoicing in 0.8.

Facts that bind the decision:

- Hive is used worldwide. Peppol is the first network, not the only one: Italy (SdI), Poland (KSeF) and France
  (approved platforms) run their own. The Peppol network is the same worldwide, but its invoice specification is
  regional: Peppol BIS Billing 3.0 in Europe, a PINT specialisation elsewhere (A-NZ, SG, JP, MY, AE). A receiver is
  registered per document type, so a buyer registered only for PINT is not reached with BIS. All of them carry the
  EN 16931 semantic model or a superset of it.
- Peppol is reached only through a certified access point. On shared hosting that is an access point's REST API.
  Access points differ in price, API and countries.
- A Peppol participant is registered with one SMP for all its document types. Sending needs no registration. Many
  sellers already receive through their accounting package, which also receives the buyers' responses.
- The recipient is found by participant id (`0208` Belgian enterprise number, `0106` KvK, a VAT scheme, …): one
  registry entry per id, looked up over the network.
- The official rules are Schematron compiled to XSLT 2.0, which plain PHP does not run. Peppol BIS Billing releases
  twice a year.
- An issued invoice is final and keeps a snapshot of seller, buyer, lines and tax
  ([ADR 046](046-invoices-get-their-own-context.md)); pay-on-invoice terms are part of it
  ([ADR 047](047-pay-on-invoice.md)). dompdf, which renders the PDF, cannot write PDF/A-3.

## Decision

1. **One neutral document.** `EInvoiceDocument` (`@api`, `Invoicing/Domain`) holds the EN 16931 business terms Hive
   fills, plus the invoice PDF as an attachment marked as a copy. One factory builds it from `InvoiceInterface` only,
   never from the order or the shop, so the e-invoice says what the issued invoice says. The snapshot keeps the
   seller's tax number also when the seller charges no tax (an exempt line needs it); the PDF does not show it. Formats are written from
   this document, never from the snapshot.
2. **Channels.** `EInvoiceChannelInterface` (`@api`) tagged by `#[AsEInvoiceChannel(alias:, priority:)]`:
   `reach()` returns a route to a recipient or null, `send()` sends the document along it. The bundle ships one
   channel, Peppol; a host adds a national network as a channel. A channel is asked by priority; the first that
   reaches the buyer sends.
3. **Peppol and its access points.** The Peppol channel writes Peppol BIS Billing 3.0 UBL (invoice and credit note,
   constant `CustomizationID` and `ProfileID`) and hands it to an access point:
   `PeppolAccessPointInterface` (`@api`) tagged by `#[AsPeppolAccessPoint(alias:)]`, resolved by alias like payment
   providers. It looks a participant up for a document type, sends, reports status and verifies its own webhook. The
   bundle ships Recommand. Configuration lives under `yiggle_hive.commerce.invoicing.peppol` (`enabled`,
   `access_point` and the access point's keys from the environment); off by default.
4. **Routing at sending, through the access point.** Only a business buyer is routed. The candidate ids come from
   the snapshot: Belgium `0208` then `9925`, the Netherlands `0106` then `9944`, with the KvK number from an optional *chamber of
   commerce number* role for Dutch business buyers, other EU countries their
   VAT scheme. Found: send over Peppol. Not found: the invoice mail carries the PDF and the UBL. A failed lookup is
   retried; after the last retry the mail goes out with both files and the delivery is failed. The bundle implements
   no SML or SMP client.
5. **Hive only sends.** It never registers a seller to receive. A setup check in the shop settings looks the seller
   up and says whether they receive elsewhere, cannot receive, or miss data the document needs.
6. **Without Peppol.** A business buyer not reached by a channel gets the UBL attached to the invoice mail, and the
   invoice view offers it as a download. Consumers never get one. An incomplete document is not attached; the view
   says why.
7. **Delivery through Messenger.** Issuing an invoice or credit note for a business buyer dispatches a send message
   on the async transport. One delivery per invoice (`hive_einvoice_delivery`) records channel, recipient, message
   id, status (*queued*, *sent*, *delivered*, *not reached*, *failed*), attempts and the last technical error. A
   transient error is retried by Messenger; a permanent one fails the delivery at once. The access point's webhook
   and a scheduled reconciliation update the status. Sending is idempotent per invoice. The editor sees a plain
   status in Sales; the Processing dashboard shows the technical detail.
8. **Validation in CI.** Scenario documents validate against the UBL 2.1 XSD in PHPUnit, and against the official
   Peppol schematron in CI through the `phelger/phorm` validator container, at a pinned BIS version.
9. **Europe first.** 0.8 writes Peppol BIS Billing 3.0 only. A buyer outside Europe who receives only a PINT
   specialisation is not reached and gets the mail with PDF and UBL. A PINT format is written later from the same
   document, in the Peppol channel or a host channel.
10. **No hybrid PDF in 0.8.** Factur-X/ZUGFeRD needs PDF/A-3 and a CII writer; it can later be written from the same
   document, by the bundle or a host.

```mermaid
flowchart LR
    I[Issued invoice] --> D[EInvoiceDocument]
    D --> R{Channel reaches buyer?}
    R -->|Peppol| A[Access point] --> B[Buyer's provider]
    R -->|host channel| N[National network]
    R -->|none| M[Mail with PDF and UBL]
```

## Consequences

*Positive.* A national network or format is a host channel, not a fork. The shipped access point can be swapped by
configuration. Sellers keep their accounting package for receiving. One document keeps every format consistent with
the PDF. Belgian e-reporting (announced for 2028) stays with the access point.

*Negative.* `EInvoiceDocument` is an `@api` model that must stay stable from 1.0, and grows when a channel needs a
term Hive does not fill yet. Delivery status stops at the buyer's access point: a buyer's rejection reaches the
seller's receiving provider, not Hive. CI needs a Docker service and a validator bump twice a year. Each sent
document costs the seller an access point fee.

## Alternatives considered

- **Write UBL straight from the snapshot, no neutral document:** every further format would re-read the snapshot and
  repeat its rules (net unit prices, exemption reasons, payment means).
- **Our own Peppol access point (AS4):** needs OpenPeppol membership, PKI certificates and an always-on endpoint; not
  possible on shared hosting.
- **Our own SML/SMP lookup:** DNS NAPTR and SMP XML parsing in the bundle, duplicating what every access point API
  offers and must do anyway.
- **Register the seller to receive:** would take the registration away from the seller's accounting package; Hive
  does not process purchase invoices.
- **Validate with Schematron at runtime:** no XSLT 2.0 in plain PHP; the access point validates before it sends.
- **Factur-X in 0.8:** German buyers accept the UBL by mail; France needs an approved platform anyway.

## Affected contexts

`Invoicing` (all layers: the document in `Domain`, channels and delivery in `Application`, Peppol and the access
point in `Infrastructure`, the webhook in `UserInterface`), `Ordering` (shop settings and the setup check),
`Notification` (the invoice mail attachment), `Processing` (the dashboard).

## Enforcement

`PublicApiTest` keeps `EInvoiceDocument`, `EInvoiceChannelInterface` and `PeppolAccessPointInterface` free of
`@internal` types. The CI validation job fails on any schematron error in the scenario documents. deptrac keeps the
Peppol code in `Invoicing\Infrastructure`. A functional test covers routing and a rejected delivery.
