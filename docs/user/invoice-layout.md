# Invoice layout

> **Who is this for:** organisers and editors who want invoices in their own look.
> **What you will know:** how to give invoices your logo, colour and texts, where each part of the invoice goes, and
> what happens to invoices you already sent.

The invoice layout is a shop setting: one look for every invoice and credit note. Open *Settings > Shop settings* and
the **Invoice layout** tab. Viewing the shop settings lets you look at it; editing them lets you change it. The tab
shows when invoices are on (`commerce.invoices.enabled`, see [Configuration](configuration.md#payments)).

<!-- Screenshot: the Invoice layout tab, the A4 page on the left and the Look panel on the right. -->

The left side is the A4 page with its areas: top left and top right, the address window, the invoice details, the
lines, the totals, the notes and the footer. The right side is the panel with three tabs: **Look**, **Blocks** and
**Selected**. Above the page, *Version 4, saved 17 Dec 2026* tells you which layout new invoices get.

## Give invoices your look

In **Look**:

1. **House style**: the colour, the fonts and the logo come from *Settings > House style*; **Open house style** takes
   you there. The colour is the house style's *Links and highlighted text*, as it colours headings and totals: one too
   light to read on paper cannot be saved. The logo shows where the *Logo* block is placed. Saving the layout keeps the
   house style as it is in the new version, so invoices already sent never change; when the house style changes
   later, the panel says so and saving again gives new invoices the new look.
2. **Lines shown as**: *Every line* shows each ticket or product on its own line; *Grouped* shows the same item once,
   with the number bought. The totals are the same either way.
3. **Footer text**: one text per language of your website, for example your terms of payment. An invoice shows the
   text in the language of the form; when that one is empty, the text in the site's default language.

## Place, move and remove blocks

Each part of an invoice is a block: the logo, your business details, the customer's address, the invoice details, the
lines, the totals, the tax note, the payment instructions, the payment QR code, the payment details, a free text, the document title and the page number.

<!-- Screenshot: the Blocks tab with the palette, and a selected block on the page with its buttons. -->

- **Place a block**: in **Blocks**, the blocks that are not on the page yet are listed. Drag one onto the page, or
  choose under *Place in…* where it goes. Only the areas that fit the block are offered; while you drag, the other
  areas fade.
- **Move a block**: select it on the page. **Move up** and **Move down** change its place in its area, **Move to…**
  takes it to another area that fits. With the keyboard: **Alt** with the up or down arrow.
- **Remove a block**: select it and choose **Remove**, or press **Delete**. Blocks marked **Required** cannot be
  removed: every invoice needs your business details, the customer's address, the invoice details, the lines, the
  totals, the tax note and the payment instructions. They can be moved.
- **An area too full**: the header, the address window, the details and the footer have a fixed height. When the
  blocks in one probably need more room, the area says so in orange. Saving still works; check the preview, and move
  a block or choose a smaller logo.

## Change what a block shows

Select a block on the page and open **Selected**. A block with settings shows them there, such as the size of the logo,
whether your business details show the bank account, or the text of *Free text* and *Payment details* in each
language. A required block only offers settings that never hide what the law asks of an invoice.

*Payment QR code* shows a code your customer scans with a banking app to pay without typing. It only appears on an
invoice that asks for euros to an IBAN of a bank in the SEPA area; on any other invoice the block stays empty.

## Check before you save

**Preview** in the toolbar opens the invoice as a PDF in a new tab, with what you see now, saved or not:

- **With a sample invoice**: a made-up invoice with a ticket bought twice, so you see what *Grouped* does.
- **With the latest invoice**: the invoice you issued last. Until you have issued one, this choice is off and says
  *no invoice issued yet*.

**Save** makes a new version. A layout that cannot be saved names every reason next to its place, such as a required
block that is not on the page.

## Invoices you already sent

An invoice keeps the version it was issued with: it looks the same when it is downloaded again, also after you change
the layout. Saving a layout without changes makes no new version. Invoices from before the layout editor keep the
*Standard* version, which looks like those invoices always did.

A block that a developer added and later removed shows as *Unavailable block*. New invoices leave it out; remove it
from the page.

## Look at an earlier version

Next to the version above the page, **Versions** lists every saved version, newest first: its number, when and by
whom it was saved, and how many invoices and credit notes use it. The version new invoices get is marked *In use*.

**Open version 3** shows that version on the page and in the panel, as it was saved. Nothing can be changed there:
a saved version is never edited or deleted, because invoices point to it. **Preview** shows the version with the
sample or the latest invoice. A block that is no longer installed shows as *Unavailable block*.
**Back to the current layout** returns to the layout you were editing, unsaved changes included.

<!-- Screenshot: Versions list with one version in use and the invoice counts. -->
