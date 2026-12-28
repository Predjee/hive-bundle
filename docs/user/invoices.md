# Invoices and credit notes

> **Who is this for:** organisers and editors of forms that cost money.
> **What you will know:** how to turn invoices on, when an invoice and a credit note are made and how they are
> numbered.

## Turning invoices on

On a form that costs money, the *Payment* tab asks **Send an invoice?**:

- **Off** (default): the customer gets the receipt in the confirmation mail, as before.
- **When the payment comes in**: the moment the payment is completed, the order gets an invoice. On a form paid in
  cash or by transfer that is when an editor marks the payment as received; see
  [Payments](payments.md#payments-in-cash-or-by-transfer).
- **When the order is placed, to be paid by transfer**: on a form paid in cash or by transfer, and for a business that
  chose to pay by transfer on an online form, the order gets its invoice the moment it is placed. The invoice asks the customer to pay: it shows the amount due, the due date and a
  payment reference to write in the transfer. The due date follows the payment term in the business settings, or the
  **Payment term in days** you set for this form. When you mark the payment as received later, no second invoice is
  made. An order paid online works as *When the payment comes in*: nobody gets an invoice for a payment that
  failed. When you cancel a submission whose invoice is not paid yet, a credit note for the whole invoice follows.
  When part of it was paid, the order stays open: refund or settle what came in first.

```mermaid
flowchart TD
    Placed([Order placed]) --> Mode{"Send an invoice?"}
    Mode -->|Off| Receipt["Receipt in the confirmation"]
    Mode -->|When the payment comes in| Paid{Paid?}
    Mode -->|When the order is placed| Way{"How is it paid?"}
    Way -->|Online| Paid
    Way -->|By transfer or by hand| Now["Invoice at once,<br/>with a due date"]
    Paid -->|Yes| Inv["Invoice, paid already"]
    Paid -->|Not yet| Wait["No invoice yet"]
    Now --> Late{"Paid in time?"}
    Late -->|No| Remind["Overdue, reminders"]
    Inv --> Back{"Refunded or cancelled?"}
    Now --> Back
    Back -->|Yes| Credit["Credit note"]
```

An invoice needs your business details. While the [business settings](shop-settings.md) still lack one of them, the choice
cannot be changed and the tab shows **Fill in business details**, which opens the business settings. A form that already
sends invoices keeps doing so. When a detail is missing at the moment a payment comes in, the payment is remembered as
owed an invoice: once you fill in the missing detail, the invoice is made, dated that day, followed by a credit note
for every refund made in the meantime. Until then *Paid orders without invoice* on the
[Processing overview](operating.md#monitoring) counts it.

## When an invoice is not paid in time

An invoice made when the order is placed is **overdue** from the day after its due date while money is still open.
The day counts in the time zone of the [business settings](shop-settings.md). A part payment keeps it overdue; once the
amounts received reach the amount due, or the rest is settled as a payment difference, it no longer is. A cancelled
order and a credit note are never overdue.

- The inbox view **Overdue** lists these submissions, also when they were marked as handled.
- The export of such a form has the columns **Due date**, **Payment reference** and **Amount open**.
- A form that sends [one summary a day](building-forms.md#emails) counts its overdue orders in it.

### Payment reminders

Under **Payment reminders** on the *Payment* tab, a form that invoices when the order is placed can remind the
customer up to three times, on the days after the due date you fill in (for example 7, 14 and 30). Leave a day empty
for fewer reminders; each day must be later than the one before. One subject and text serve every reminder: use
**Insert data** for the amount still open, the due date, the payment reference and which reminder this is. Without a
text the customer gets a standard one.

Reminders go out each morning at 06:30. A reminder is sent once; when the site was not running on its day, only
the latest reminder that is due goes out. Reminders stop as soon as the money is in or the order is cancelled, also
when that happens after the reminder was queued. Each reminder sent shows in the submission's history.

Hive never adds interest or collection costs to a reminder: the rules for them differ per country. Mention them in
your text when they apply.

## What an invoice holds

An invoice is made once and never changes afterwards, not even when you change a price, your business details or the
form, or when the submission is deleted. It keeps:

- its number and date;
- your business details at that moment;
- the customer's country, and for a business its company name and VAT number;
- every line of the order with its quantity, price and VAT;
- the VAT per rate, summed from the lines, and *VAT reverse-charged* when the customer accounts for the VAT.

## How the customer gets it

The confirmation mail has a **Download your invoice** button. For a payment in cash or by transfer the
confirmation went out before the money came in, so marking the payment as paid sends it again with the button. The link is personal: it opens this one invoice, works
for 30 days and is never shown to search engines. When `dompdf/dompdf` is installed the invoice is a PDF, otherwise a
page the customer can print or save.

## E-invoices for businesses

A business customer also gets the invoice as an e-invoice: a Peppol BIS file (UBL) their accounting package reads
without typing. It goes along with the mail that links the invoice, and a credit note's with the mail that links the
credit note. In *Sales > Invoices* the chosen invoice has **Download e-invoice**; when an invoice cannot be one, it
says what is missing, such as the customer's address or your Peppol ID.

To give a Dutch business customer's chamber of commerce number, add a text field to the form and set *Used for* to
**Chamber of commerce number (Dutch businesses)**. It is only asked of the customers you ask it of; without it the VAT
number is used.

### Over Peppol

With Peppol on, an invoice to a business on the Peppol network goes straight into their accounting package instead.
You need an account with a Peppol access point; the bundle works with [Recommand](https://recommand.eu) out of the box.

1. In Recommand, create a team, then your company in it with the same VAT and chamber of commerce or enterprise number
   as in *Hive settings > Business settings*. Create an API key and secret.
2. Add a webhook in Recommand to `https://your-site/_hive/e-invoice/webhook` with a signing secret.
3. Set the keys and turn Peppol on:

   ```yaml
   # config/packages/yiggle_hive.yaml
   yiggle_hive:
       commerce:
           invoices:
               enabled: true
               peppol:
                   enabled: true
                   recommand:
                       api_key: '%env(RECOMMAND_API_KEY)%'
                       api_secret: '%env(RECOMMAND_API_SECRET)%'
                       company_id: '%env(RECOMMAND_COMPANY_ID)%'
                       webhook_secret: '%env(RECOMMAND_WEBHOOK_SECRET)%'
   ```

4. Run `bin/console yiggle:hive:check`. It says whether Recommand can send for your company; a team that requires a
   verified company sends nothing until Recommand verified it.

Try it first with a Recommand playground team: its keys work the same and never send a real invoice.

When the invoice is issued, Hive looks up whether the customer is on Peppol before the mail that links the invoice
goes out. A customer on Peppol gets the e-invoice there and not also in that mail, so it is not booked twice. When the
lookup fails, the mail goes without it and the lookup is tried again. When the e-invoice then cannot go over Peppol
after all, or Peppol refuses it, the customer gets one more mail, *Your e-invoice*, with the e-invoice attached. It
goes out on its own, in the form's house style; a text set for it on the form wins over the standard one.

Each invoice shows its e-invoice status in *Sales > Invoices*:

| Status | Means |
|--------|-------|
| Waiting | Going out shortly; a passing failure is tried again. |
| Sent | Handed to the Peppol network; delivery not confirmed yet. |
| Delivered | The customer's provider took it. |
| By mail | The customer is not on Peppol, or the invoice lacks something; a mail carries the e-invoice. |
| Failed | Peppol refused it. The chosen invoice shows the reason; a mail carries the e-invoice. |

Hive only sends. Invoices you receive keep going to your accounting package. Each sent document counts towards your
access point's plan.

## How it looks

Colours, fonts and logo come from the house style (*Hive settings > House style*); the footer text and where each part of
the invoice goes are set in the [invoice layout](invoice-layout.md) under *Hive settings > Invoice layout*. An invoice keeps
the layout and house style it was issued with.

## In the inbox

In the *Submissions* tab, the person's **Documents** block lists their invoice and credit notes with number, date and
amount. **Download** saves the file; it needs permission to view the form's submissions.

## Finding an invoice

*Sales > Invoices* lists every invoice and credit note, newest first, with its number, customer, form, date, amount
and where it stands. Choose one to see it beside the list as it was issued, with what is still open, the due date and
its e-invoice status, and **Download**, **Download e-invoice** and **Open submission** above it. The arrow keys move
through the list; the chosen invoice stays in the address, so Back and a shared link open it again.

- **Show** chooses *All*, *Waiting for payment*, *Overdue*, *Paid*, *Credited* or *Credit notes*, each with how many
  there are.
- **Search** finds an invoice by number or customer.
- **Filter** narrows the list to one or more forms and to a date range; each filter shows as a token under the
  search, with a cross to remove it.

Seeing the list, and opening or downloading any invoice, also from a submission, needs the *Invoices* permission
(`yiggle.hive.invoices`); invoices of a form whose submissions you may not view are left out. An issued invoice never
changes, see [Correcting an invoice](#correcting-an-invoice).

You can also type an invoice or credit note number in Sulu's search: the result opens the person's submission in the form's inbox.
You see it when you may view the form's submissions.

In the export, forms that issued an invoice get the columns **Invoice number** and **Credit note number**.

## Correcting an invoice

*Can our company name be on the invoice?* Open the order and choose **Correct the invoice…** under its documents. Change the company, the name, the address, the VAT number or the
reference of the customer. The old invoice is credited in full and the customer gets a new one, by mail when you like. No money moves, the order stays paid or waiting for
its payment, and the date to pay by stays the same. The amounts, the VAT and the country do not change: for those, refund the order and enter it again.

It is there until something of the invoice was credited. It needs `EDIT` on submissions and the *Invoices* permission.

## Credit notes

Every refund gets a credit note with the number of the invoice it corrects. A refund of everything credits the
invoice line by line; a partial refund credits only the refunded items, at what the customer paid for them after the
discount. A full refund made in the payment provider's dashboard gets a credit note for whatever was not refunded yet.

## Numbers

Invoices and credit notes share one series in the format you set in the [business settings](shop-settings.md#invoices).
Numbers run on without gaps: two payments at the same moment never get the same number, and no number is skipped.
With the year in the number, the series starts at 1 again each year.

## Keeping invoices

The law asks you to keep invoices for years, so they outlive the answers:

- Retention never deletes a submission with an invoice younger than `commerce.invoices.keep_years` (7 by default, see
  [Configuration](configuration.md#payments)). It removes the answers, files and internal note and keeps the record
  that links the invoice to its order. After that period the submission is deleted as usual.
- The invoice itself is never deleted, also not when the submission is: it keeps the business details, the customer's
  country, company name and VAT number, and the lines.
- A personal data request (`yiggle:hive:personal-data`) lists a person's invoice and credit note numbers and
  exports each document under `invoices`. `--delete` keeps a submission with an invoice as a record without
  answers, files and internal note, like the retention purge, and never deletes the invoices you must keep.

## For integrations

The webhook payload carries `submission.invoiceNumber` and `submission.creditNoteNumber`, see
[Integrations](integrations.md). Code can listen to `InvoiceIssuedEvent` and `CreditNoteIssuedEvent`.
