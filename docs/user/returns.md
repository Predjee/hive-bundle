# Returns

A customer sends something back: they announce it, you take it in, and the money goes back. It comes with the shop; switch it off with `shop.returns`
([Configuration](configuration.md)).

```mermaid
flowchart TD
    Have([The customer has the goods]) --> How{"How do they say so?"}
    How -->|"On the site: account, mail or order number"| Announced
    How -->|"With the withdrawal form"| Announced
    How -->|"By phone or at the counter: Register a return"| Announced
    Announced["On its way<br/>mail with number, address or label"] --> Came{"Does it arrive?"}
    Came -->|"It arrived"| Received["To refund<br/>what is fine is back in the stock"]
    Came -->|"It does not come, or they keep it"| Off["Called off"]
    Received --> Money{"Refund it here?"}
    Money -->|"Refund…"| Done["Done"]
    Money -->|"Done without a refund here"| Done
```

## Set it up

1. Look at *Shop > Return settings*:

   | Setting | What it does |
   |---------|--------------|
   | *Days to announce a return* | 14 to start with. It counts from the day the carrier says the last parcel was delivered. Without that news it counts from a week after sending; what a customer picked up counts from that day. |
   | *Customers announce a return on the site* | Off, there is no page and no link. You register returns yourself. |
   | *Who pays for sending it back* | The customer, or you: with a label of your shipping service they get it at once, in the mail and on the page. |
   | *Returns go to another address* | Off, they go to the address in the [Business settings](shop-settings.md). |
   | *What else they should know* | A text of yours below the steps, per language. |

2. Ask your developer to put `{{ hive_return_link() }}` in the footer of the site. The link is on the order in the [account](account.md) and in the mail that the order was
   sent without that.
3. What cannot come back, such as what is made to order, gets *Withdrawal: not possible* on the product. Customers cannot choose it; you still can.

## What a customer does

They open the order in their account or from the mail, or type the order number and the email address they ordered with. They choose what comes back and how many, and may say
why. Nobody has to give a reason. Then they read how to send it, with a return number such as *7K3M-Q2XA-R1* to put in the parcel, and get the same by mail. Until you have it
they can still choose *I keep it after all*.

## What you do

*Sales > Returns* lists them, what waits for a refund first. A row opens the order, where you do everything:

1. **It arrived.** Say how many came, and how many of those can be sold again. These go back into the stock, and in the [warehouse](warehouse.md) to the place they came from.
   What is broken goes nowhere, and nothing is for sale again by itself when the customer said it is damaged. The customer gets a mail that you have it.
2. **Refund…** counts the money of what came. When nothing of the order stays with the customer, what they paid for the delivery is in it too; you see it and can leave it out.
   The refund goes as any other ([Refunds](refunds.md)), with a credit note when you send invoices. Did you refund it from the payment already? Then the return is done by itself.
3. **Done without a refund here** is for money you gave back some other way, such as by bank or in cash.

*It does not come* calls a return off. *Register a return* starts one for a customer who called, also after the days are over.

Refunding less than the price, because something was used, you do at your payment provider; close the return with *Done without a refund here*.

## Withdrawing and returning

Withdrawing is a right in the law of many countries, returning is what follows. Who [withdraws with the form](shop.md#let-customers-withdraw-online) after the order went out gets a
return for everything by itself, with a mail how to send it. Before it went out there is nothing to return: cancel and refund the order.

In the EU a consumer can withdraw within 14 days of getting the goods, without a reason. You then pay back within 14 days, with the standard delivery cost, and may wait until you have
the goods or proof that they were sent. Who pays for the way back has to be said before the sale. Look at what holds where you sell, and in your own terms; this is no legal advice.

## When it is not as you expect

| You see | Why | Do this |
|---------|-----|---------|
| The customer finds no form, only *not with you yet* | The order is not marked as sent | Mark it as sent |
| A product cannot be chosen | *Withdrawal: not possible* on the product, or it came back already | Register the return yourself |
| No *Refund…* | The order was not paid yet, its payment provider cannot refund, everything was refunded, or you may not refund | Pay back yourself when there is something to pay back, then *Done without a refund here* |
| No label, and *Make the label* | The carrier did not answer | Click it; the customer finds the label on the page of the return |
| *Who pays* offers only the customer | No shipping service makes return labels | See [Shipping services](../developer/extending/shipping-services.md) |
