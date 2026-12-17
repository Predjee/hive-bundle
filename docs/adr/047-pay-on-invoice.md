# ADR 047: Let an order be paid on invoice: invoice first, money after, followed until paid

## Status

Accepted (2026-12-17). Supersedes part of [ADR 042](042-money-received-by-hand-pays-the-order.md): §1 (one payment pays the order,
undo stops at the invoice) for orders invoiced on placement.

## Context

In trade between businesses the invoice comes first: the buyer's accounts payable department pays *against* it, by
bank transfer, within a payment term. Hive invoices only once the money is in (`InvoiceMode::OnPayment`); money
received by hand also pays first and invoices after (ADR 042). `Order::oweInvoice()` refuses an order that is not
paid. So a seller cannot send a request to pay, and an order cannot be open, partly paid or overdue.

Facts that bound the decision:

- Hive is open source and used worldwide. Payment references, bank accounts, late-payment law and invoice dates
  differ per country; the euro, SEPA and IBAN are common, not universal.
- An issued invoice is final ([ADR 045](045-invoices-and-customer-account-get-their-own-release.md) §2) and
  numbered without gaps (`InvoiceSequence`).
- `Invoicing` depends on `Ordering`, never the other way, and `Payment` knows no invoices
  ([ADR 046](046-invoices-get-their-own-context.md)).
- The shop already stores a payment term (`ShopSettings::$paymentTermDays`) and one IBAN (`Iban`).
- The e-invoice of 0.8 must say what is due, by when, how and with which reference (EN 16931 BT-9, BT-20, BT-81..86,
  BT-115). Without this decision every Peppol invoice says *nothing due*.
- Dates are taken from the server clock; a seller in another time zone than the server gets invoices dated the
  wrong day around midnight.

## Decision

1. **Paying later is a way to pay, chosen per order.** `Payment` keeps `PaymentMode` per form. An online form may
   also let *business buyers* pay by bank transfer (form setting, off by default). The order records how it is paid
   (`OrderPaymentMethod`: `Online`, `Offline`); an offline form's orders are always `Offline`. A buyer counts as a
   business when `CustomerTaxProfile::$business` is set with a company name and a tax id whose check is not
   `NotRegistered` (`Unavailable` and `FormatOnly` pass: a register that is down or absent must not stop trade).
   The rule is enforced server-side when the order is placed.
2. **A new `InvoiceMode::OnPlacement`.** An `Offline` order is invoiced when it is placed (`OrderPlacedEvent`); an
   `Online` order is still invoiced on payment, so a failed online payment never leaves an invoice behind.
   `OnPayment` keeps its meaning. `Order::oweInvoice()` allows a placed `Offline` order. The issue key makes
   `OrderPaidEvent` never issue a second invoice.
3. **The seller's calendar.** `ShopSettings` gets a time zone (IANA name, default: the application's). Issue date,
   due date, *paid on* and *overdue* are calendar days in that zone. Stored instants stay UTC; invoices already
   issued keep their date.
4. **Due date and terms.** Due date = issue date + payment term in calendar days. A form may override the shop's
   term. The payment terms text (BT-20) is generated in the invoice language from the term. An invoice states
   `amountDueMinor`: the total for `OnPlacement`, zero when issued on payment; a credit note states zero.
5. **Payment references are an extension point.** `PaymentReferenceSchemeInterface` (`@api`, attribute
   `#[AsPaymentReferenceScheme(alias: '...')]`) makes a reference from the invoice number and validates one. Shipped:
   `rf` (ISO 11649 creditor reference, the default), `be_structured` (Belgian structured communication) and
   `invoice_number`. The shop chooses one. The reference is part of the invoice snapshot.
6. **A bank account, not an IBAN.** `Iban` is replaced by `BankAccount` (`Ordering/Domain/Shop`): either an
   IBAN with an optional BIC, or a domestic account (account number, bank or routing code, bank name). The invoice
   snapshot holds it with its payment means code (UNCL 4461: 58 for an IBAN in the SEPA area, 30 otherwise).
   `OnPlacement` cannot be chosen without an account; the setup check reports it. Changing the account is an
   activity log entry and never changes an issued invoice.
7. **An order keeps the payments received by hand.** `Order::receivePayment()` takes an amount and a day and adds a
   `ReceivedPayment` to the order. The order's open amount is its total minus what was received. The order becomes
   `Paid` (and `OrderPaidEvent` fires) on the day the received amounts reach the total. Online payments keep their
   `SubmissionPayment`; an order is paid either online or by hand, never both.
8. **Differences are settled, not invented.** A remainder after a short payment (bank charges, rounding) is closed
   by the editor as a *payment difference* with a reason: the order becomes paid, the difference is recorded on the
   order and shown in the export. It is no credit note: VAT stays as invoiced, and how a payment difference is booked
   is for the seller's bookkeeping. An overpayment is shown as *to pay back*; the editor records the amount paid
   back as a negative received payment.
9. **Undo and cancel.** A received payment can be undone while the order has no refund; an `OnPlacement` invoice
   stays, because it never depended on the payment. `OnPayment` keeps ADR 042: undo stops once the invoice exists.
   An invoiced order with nothing received can be cancelled: it becomes `Cancelled` and gets a credit note for the
   full invoice. An issued invoice is never changed or deleted. Writing off a bad debt is not done in Hive: VAT relief
   on bad debts is national law and belongs to the bookkeeping.
10. **Overdue is derived, reminders are scheduled.** An order is overdue when its due date has passed in the shop's
    time zone and its open amount is above zero; nothing stores it. A daily Scheduler task sends up to three
    reminder mails, at days after the due date set per form, with texts the editor writes (EN, NL), and stops once
    the order is paid or cancelled. Each reminder sent is an activity log entry and is never sent twice. Hive never
    calculates late-payment interest or collection costs; the editor's text may mention them.
11. **New lifecycle facts.** `OrderPaymentReceivedEvent` per received payment, `InvoiceOverdueEvent` once per invoice
    when it becomes overdue; both are offered as webhooks. `OrderPaidEvent` keeps its meaning: fully paid.

```mermaid
stateDiagram-v2
    [*] --> Placed: offline order placed, invoice issued (OnPlacement)
    Placed --> Placed: payment received, amount still open
    Placed --> Paid: received amounts reach the total, or difference settled
    Placed --> Cancelled: cancelled with nothing received, full credit note
    Paid --> Placed: received payment undone
    Paid --> PartiallyRefunded
    Paid --> Refunded
```

*Overdue* is not a state: it is a placed `OnPlacement` order past its due date.

## Consequences

*Positive.* B2B sellers send a request to pay and follow it to the end in Hive. The e-invoice carries real payment
terms. Sellers outside the euro area and outside the IBAN world can invoice. The shop's time zone also corrects the
date of invoices issued on payment.

*Negative.* `Order` gains received payments and an open amount, and `receivePayment()` changes its signature.
The admin field `iban` of the shop settings becomes `bankAccount`; a stored IBAN stays where it is and the 0.8
migration only adds the columns of a domestic account. Online forms with pay on invoice give credit to businesses; the
seller carries that risk. Approving an order before its invoice is issued waits for CRM (0.11), where a customer
can be trusted for credit.

## Alternatives considered

- **Keep invoicing on payment only.** The most common B2B flow stays impossible and the e-invoice never carries a
  due amount.
- **An editor issues every invoice by hand.** Fits a few orders a month, not a form with hundreds of registrations;
  it can come with CRM credit approval.
- **Pay on invoice for everyone on online forms.** Turns every consumer into credit risk and invites fake orders;
  offline forms already serve sellers who accept that.
- **Settle short payments with a credit note.** Lowers turnover and VAT for what is a bank charge; some countries
  do not allow it.
- **Only Belgian structured communication or only the invoice number as reference.** One country's habit; ISO 11649
  works with any bank that supports it and other schemes plug in.
- **Calculate statutory interest and collection costs.** Rules and rates differ per country and change; a wrong
  amount on a reminder is a legal risk for the seller.
- **Import bank statements (CAMT.053) to match payments.** Useful, but a matching feature of its own; the received
  payments of §7 are what it would write into.

## Affected contexts

`Ordering` (`Order` payments and open amount, `OrderPaymentMethod`, `ShopSettings` time zone, `BankAccount`, payment
reference schemes), `Invoicing` (`InvoiceMode::OnPlacement`, issuing on placement, due date, reference and amount due
in the snapshot, cancel with credit note, overdue, reminders, events), `Payment` (business buyers may pay by transfer
on an online form), `Notification` (reminder mails, webhooks), `Submission` (inbox *Overdue* view through
`StillToDoInterface`).

## Enforcement

- `OrderTest`: received amounts, open amount, paid on the day the total is reached, payment difference, undo, cancel
  only with nothing received.
- Unit tests per shipped payment reference scheme (check digits generated and validated) and for `BankAccount`
  (IBAN mod 97, domestic accounts).
- A unit test of the due date across time zones and month ends.
- A functional test: place an order on invoice, record a partial and a final payment, a reminder after the due date
  and none after payment (`MockClock`), cancel with exactly one credit note, no second invoice on `OrderPaidEvent`.
- `PublicApiTest` for the new `@api` types; `MySqlMigrationTest` for the bank account columns.
- deptrac: `Payment` and `Ordering` still never use `Invoicing`.
