# Your order flow

> **Who is this for:** administrators and editors of a site with a shop. No developer needed.
> **What you will know:** what happens between *Checkout* and *Thank you*, which part of it you can change yourself, and how to do that without a
> customer noticing anything half finished.

In most shops the checkout is fixed, and another question or another step is work for a developer. In Hive the checkout is a form, and you build it in the
same builder as any other form. You decide which steps there are, what is asked, when it is asked, what it costs, who gets a mail about it and what that mail says.

Setting up a shop for the first time? Start with [Selling products](shop.md) and come back here when you want to make the order flow yours.

## The whole way of an order

```mermaid
flowchart TD
    Cart([Cart]) --> Steps["Your steps and questions<br/>Steps & fields"]
    Steps --> More{"Another step to show?<br/>your rules decide"}
    More -->|Yes| Steps
    More -->|No| Button["Order and pay"]
    Button --> Check{"Still right?<br/>price, stock, delivery, code"}
    Check -->|No| Back["Says what changed"] --> Cart
    Check -->|Yes| Pay{"How is it paid?<br/>Payment"}
    Pay -->|Online| Provider["Page of the payment provider"]
    Pay -->|Later| Order
    Provider -->|Paid| Order["Order placed"]
    Provider -->|Not paid| Retry["Try again, nothing is lost"] --> Provider
    Order --> Thanks["Thank you<br/>Settings"]
    Order --> Mails["Mails to you and the customer<br/>Emails"]
    Order --> Work["Sales > Orders"]
```

The words under a block name the tab where you change it. All four tabs are on *Shop > Checkout*.

## What is yours, and what Hive guards

| You decide | Hive always does |
|------------|------------------|
| How many steps, in which order, with which titles | Checks prices, stock and discount codes again at the last button |
| Which questions, required or not, with their help text | Charges what the shop says, never what a browser sends |
| When a step, a question or a choice shows | Checks your rules on the server too, so hidden answers never slip in |
| Extras with a price, such as gift wrapping | Adds them to the order, the invoice and a refund, line by line |
| Ways to deliver, what they cost and where they go | Offers only what goes to the customer's address |
| Who gets which mail, with which text and files | Sends each mail once, also when something fails halfway |
| How customers pay, and up to which amount afterwards | Asks the payment provider whether it is really paid |

Three questions keep the shop working. Leave them in: the **email address** (the confirmation goes there), **Delivery** (without it goods go out for free) and
**I agree to the terms and conditions**. `bin/console yiggle:hive:check` says so when the delivery question is missing or the terms have no link.

## Where do I change…

| You want to | Go to |
|-------------|-------|
| Add, move, rename or remove a step or question | *Shop > Checkout > Steps & fields* |
| Ask something only sometimes | The question or step: *When to show?* > *Only show if…* |
| Sell an extra | *Add field* > *Checkbox (with price)*, *Quantity (with price)* or *Choice field (with price)* |
| Look at what is in the cart | *Add field* > *What we already know*, see [below](#let-the-cart-decide) |
| Take payments, or let customers pay afterwards | *Payment*, see [Let customers pay afterwards](shop.md#let-customers-pay-afterwards) |
| Take discount codes | *Payment* > *Discount codes* |
| Send an invoice | *Payment* > *Invoices* |
| Tell a colleague about some orders only | *Emails* > *Mail to your organisation* > *Send a mail to* |
| Add a text or a file to the confirmation, for some customers only | *Emails* > *Confirmation…* > *Extra texts* |
| Change the words of *sent* and *ready for pick-up* | *Emails* > *Mails about the order* |
| Change what customers read after ordering | *Settings* > *After sending* |
| Change ways to deliver and their prices | *Shop > Delivery* |
| Change colours, fonts and the logo | *Hive settings > House style* |

## An example: gift wrapping in December

You want to offer gift wrapping for € 3.50, with a card, and the packing table has to know about it.

### 1. A step of its own

On *Shop > Checkout > Steps & fields*, choose *Add step* and call it *Is it a gift?*. Drag it between *Your details* and *Your order*. Then *Add field*, and choose
*Checkbox (with price)*.

![The list of fields you can add, in a new step](../images/order-flow-fields.jpg)

Call it *Wrap it as a gift*, fill in `3.50` at *Price*, and look at its *Tax rate*: a new price starts at the standard rate.

### 2. A question that follows the answer

Add a *Text field (multiple lines)*, *Your message on the card*. Under *When to show this field?* choose *Only show if…* and make the sentence *Wrap it as a gift · is checked*. The
question now shows the rule in words below its name.

![The rule of a question, written as a sentence](../images/order-flow-rule.jpg)

### 3. A mail to the packing table

On *Emails*, under *Mail to your organisation*, choose *Add recipient*. Fill in the address of the packing table and give it the same rule under *When to send to this
receiver?*. They now get a mail for orders with wrapping, and for nothing else.

![A second receiver who gets the mail only for orders that are wrapped](../images/order-flow-mail.jpg)

### 4. Look at it first, then publish

*Save, not live yet* keeps it to yourself, and *Preview* shows it as customers will see it. Happy? *Save and publish*.

![The new step in the shop, with the extra on the overview at once](../images/order-flow-checkout.jpg)

This is what you made:

```mermaid
flowchart LR
    Details["Your details"] --> Gift["Is it a gift?"]
    Gift --> Wrap{"Wrap it?"}
    Wrap -->|Yes, € 3.50| Card["Your message on the card"] --> Order["Your order"]
    Wrap -->|No| Order
    Order --> Mail["Confirmation"]
    Wrap -.->|Yes| Table["Mail to the packing table"]
```

### 5. In January

Open *Versions* in the toolbar and choose *Put back* at the version from before. Look at it, and publish. The orders of December keep their answers, their price and their
invoice.

![Every version that was live, with who published it](../images/order-flow-versions.jpg)

## How rules work

A rule is a sentence: *Show if [something] [is] [value]*. It can look at every answer given before it, and at what the shop knows already. With more than one rule you
choose whether all of them or any of them has to be true.

```mermaid
flowchart LR
    subgraph Look["What a rule can look at"]
        Answers["Answers given before"]
        CartHas["What is in the cart"]
        Group["The group of the customer"]
    end
    subgraph Decide["What it can decide"]
        Step["A step"]
        Question["A question"]
        Choice["One choice of a question"]
        Receiver["Who gets the mail"]
        Text["A text or file in the confirmation"]
    end
    Answers --> Rule{Rule}
    CartHas --> Rule
    Group --> Rule
    Rule --> Step
    Rule --> Question
    Rule --> Choice
    Rule --> Receiver
    Rule --> Text
```

- What is hidden is not asked, not stored, not charged and not mailed.
- When a customer goes back and changes an answer, everything that depends on it follows.
- The bar above the steps warns you about a rule that can never be true, or that looks at something you removed.

### Let the cart decide

The shop knows what somebody buys, so do not ask. Add the field *What we already know* above your question, choose *The cart* at *What to look at*, and use it in a rule.
Customers never see this field; you find it with the order.

## Ideas to copy

| You want | How |
|----------|-----|
| A licence plate, only with car parts | *What we already know* with *The cart*, then a required *Text field* with the rule *The cart · includes · products in Parts* |
| A date for a delivery by lorry | The same, with a *Date* and the category of the large goods |
| An order number of the customer's own, for resellers | *What we already know* with *The groups of the customer*, then a *Text field*, *Used for* *Reference for the invoice* |
| Other terms per country | A *Text / image* per country, each with the rule *Country · is · …*, and the PDF under *Extra texts* with the same rule |
| A step only for businesses | A choice *I order for: myself / my company* first, then a step with a rule on it |
| Insurance for expensive orders | A *Checkbox (with price)*, and a line in *Help text* about when it makes sense |
| A phone call before delivering | A *Checkbox*, and a receiver at *Mail to your organisation* with a rule on it |
| How did you find us? | A *Choice field (with price)* without prices, not required. The answer is with each order |

## Change it while customers are ordering

You can work on the checkout during opening hours. What you save without publishing stays with you.

```mermaid
stateDiagram-v2
    Live: Live, what customers get
    Waiting: Saved, not live yet
    Kept: Kept under Versions
    [*] --> Live: first time online
    Live --> Waiting: Save, not live yet
    Waiting --> Waiting: Preview, change more
    Waiting --> Live: Save and publish
    Live --> Kept: a newer version goes live
    Kept --> Waiting: Put back
```

- This holds for *Steps & fields*. What you change on *Payment*, *Emails* and *Settings* counts as soon as you save it.
- Somebody who is halfway goes on with the new questions, with the answers that still fit.
- When a colleague saved in the meantime, you are told, so nobody overwrites anybody.
- An order keeps the questions, the prices and the tax of the moment it was placed.

## Try it before your customers do

1. *Preview* walks through every step, with your rules and prices. It stores no order and mails nobody.
2. *Send test mail to me* on *Emails* mails both mails to you, with example answers. *Who gets what?* tells which receiver gets which mail.
3. For a real order without real money, let your developer switch on *Test payment* on a test site
   ([how](configuration.md#testing-payments-locally)): you then choose *Paid*, *Cancelled* or *Failed* yourself.

## When something does not go as you meant

| You see | Why | Do this |
|---------|-----|---------|
| No *Checkout* button on the cart | No checkout is online | Set the status to *Online* on *Settings* |
| Your question does not show | Its rule is not true, or the change is not live | Look at it in *Preview*; choose *Save and publish* |
| An extra has no VAT on the receipt | Its *Tax rate* says *No tax on the receipt* | Choose one in the settings of the question |
| No way to deliver to choose | None goes to that country, or the parcel is too heavy | *Shop > Delivery*, see [Choose how goods are delivered](shop.md#choose-how-goods-are-delivered) |
| Customers go back to the cart at the last button | A price rose or something sold out meanwhile | Nothing; the cart says what changed |
| The checkout is in the wrong language | There is none in that language | Make one checkout per language |
| A mail says nobody receives it | No receiver, or no question with the email address chosen | *Emails*, at the mail marked *Needs attention* |

## Read on

- [Building forms](building-forms.md): every field, rule and setting of the builder.
- [Selling products](shop.md): prices, promotions, delivery, orders and returns.
- [How it all fits together](how-it-works.md): what happens after the order, up to the front door.
- For developers: [fields](../developer/extending/field-types.md), [choices from another system](../developer/extending/option-sources.md) and
  [checks that refuse an order](../developer/extending/market-rules.md#refuse-or-change-an-order) of your own.
