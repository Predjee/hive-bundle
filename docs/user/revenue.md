# Revenue and VAT

> **Who is this for:** whoever does the books or the VAT return.
> **What you will know:** what you sold in a period, how much VAT is in it, and which orders are behind it.

*Sales > Revenue and VAT* adds up every order: those of the shop and those of any form that takes payments, in every language. It needs the
permission `yiggle.hive.sales_report`, and the one to see submissions; orders of a form whose submissions you may not see are left out, and the
page says so.

This page is no tax advice. It shows what the orders say; which figure goes in which box of your return is for you or your bookkeeper.

## Read a period

1. Choose a *Period*, or two days of your own. Days begin and end in the time zone of the [business settings](shop-settings.md).
2. Choose on which day an order counts:
   - **Paid**: the day the whole amount was in. An order you still wait for is not there yet.
   - **Placed**: the day it was ordered, also when it is still to be paid by transfer or by hand. An online payment that failed or was never made does
     not count. An order you cancel before it was paid is taken off on the day you cancel it, as its credit note is, so a month you already reported
     stays as it was.

You see the revenue without VAT, the VAT, and both together, per currency. Below it is a row per country and rate: your own country, a customer's
country whose VAT you charge, VAT reverse-charged, the zero rate, and what carries no VAT.

**What you paid back** is taken off in the period in which the refund was done, at the rate it was sold at. The page says how much it was.

**How it was paid** shows, for orders that count on the day they were paid, what came in online, by transfer or by hand, and with a gift card, each less
what went back that way. Put the online amount beside the statement of your payment provider, before its costs. Selling a gift card is a sale without VAT,
and what is ordered with it is a sale too: take the gift card line off to know what you really received.

**Money the bank took back** (a chargeback) is named apart and not taken off, as the rules for that differ.

```mermaid
flowchart LR
    Order["Every order"] --> Day{"Which day counts?"}
    Day -->|Paid| P["The day all money was in"]
    Day -->|Placed| Q["The day it was ordered"]
    P --> Period["Your period"]
    Q --> Period
    Refund["Refunds"] -->|"on the day of the refund"| Period
    Period --> Rows["Per country and rate"]
    Period --> File["Excel or CSV,<br/>a row per order and rate"]
```

## Every order behind it

*Orders as Excel* and *Orders as CSV* give a row per order and rate, and one per refund or cancelled order with a minus: date, order number, form, country, company
and VAT number of a business customer, rate, amounts and how it was paid. Names and addresses of customers are not in it.

## Keep what the tax office asks for

Forms delete their submissions after the time you set. An order that money came in for stays, with or without an invoice: its answers and files go, and the
products, amounts and address stay for `commerce.invoices.keep_years` (7 years by default, see [Configuration](configuration.md#payments)). How long you have to
keep them depends on your country. The page warns you when you look further back than that.
