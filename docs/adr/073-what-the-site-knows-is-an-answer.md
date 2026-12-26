# ADR 073: What the site knows is an answer

- Status: accepted
- Date: 2026-12-26

## Context

The checkout is a form an editor changes, but its rules could only look at answers. A shop with parts and shampoo either asked everybody for a
licence plate or nobody. The same goes for a question only resellers get.

Rules are read in many places: on the page, in the browser, when a step is sent, and again later for mails, exports, webhooks and the inbox. By
then the cart is empty and the customer may have left the group.

## Decision

1. **What the site knows is the answer to a field** (*What we already know*), stored with the submission. Every place that reads rules works
   without a change, and reads the same answer a year later.
2. **The server fills it in** and ignores what is posted, like a hidden value. It does so again on every step, for the steps sent earlier too,
   so a cart that changes on the way never leaves a question behind.
3. **It comes from an option source** with one more method, `known()`. Names, checks, exports and mails already know option sources.
4. **The customer does not see it**: a group can have a name you would not say aloud.
5. **Only on a page for one visitor.** A page in the cache is the same for everybody.

## Consequences

*Positive.* Nothing new to learn in a rule. A project adds its own knowledge with one class. Works in every form, not only in the checkout.

*Negative.* An editor adds a field that nobody fills in, before the rule can use it. On a cached page a rule only knows more once a step was sent.

## Alternatives considered

- **A second kind of source in the rule itself**, *the cart* beside *a field*. Rejected: every reader of rules would need the cart of then.
- **A checkout per kind of product or customer.** Rejected: the same twelve questions to keep up twice, and no answer for a mixed cart.
- **Properties on the product type that say what to ask.** Rejected: a second form builder in the catalogue.

## Affected contexts

Form, Submission, Shop, Account.

## Enforcement

`tests/Functional/Shop/CheckoutFunctionalTest.php`, `tests/Functional/Account/AccountFunctionalTest.php`, `tests/js/condition_sources.test.mjs`.
