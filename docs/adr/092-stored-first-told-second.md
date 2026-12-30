# ADR 092: What happened is stored first, who has to know is told second

## Status

Accepted (2026-12-28).

## Context

A webhook claimed the new status of a payment in one statement and did everything else after it: the submission, the order, stock, invoice, mails. Whatever broke in between was never done, as the
next webhook found the status it already had. A refund had the same gap before its event, and two refunds settled at once each counted without the other. Goods on a shelf, the stock for sale and
the log were three separate writes.

## Decision

1. **One lock for the money of a submission.** `SubmissionPaymentStoreInterface::exclusively()` locks the submission, its payments and its order, in that order, and reads them again. A new status, a new
   attempt and a settled refund all go through it. The provider is asked before or after, never inside.
2. **Two transactions.** The first stores what is true: payment, submission, order, places and stock, and in `follow_up` what still has to be told. The second tells it: events, listeners and
   messages, and empties `follow_up`. What listeners store in the database and that they were told is one transaction, so a listener that fails undoes only the telling, and it is told again.
   `Refund` has `told_at` for the same.
3. **Three things finish it**: the request itself, the next webhook or return, and `FollowOpenPayments` every ten minutes. That task also asks the provider about payments and refunds that stay open, after
   twice as long each time, so a webhook that never came is no loss.
4. **One attempt per intention.** The same amount with the same provider within five minutes goes on with the open attempt. A second click waits for the checkout of the first; a request that stopped
   halfway is taken over; a checkout it may have left at the provider has an address nobody saw, so nobody pays there.
5. **A provider says what was paid.** `ProviderPayment::$paid` is compared with what was asked. Less, or another currency, completes nothing: it is logged and stays open.
6. **Shelf, stock and log are one transaction**, under the lock of the place.
7. **A transaction of several parts reads what is there now**: `OneTransaction` asks MySQL and MariaDB for `READ COMMITTED`, as a part that waited for a lock must see what the other stored.

```mermaid
flowchart LR
    News["Webhook, return or worker"] --> Ask["Ask the provider"]
    Ask --> One["1. Store what is true<br/>and what has to be told"]
    One --> Two["2. Tell it, and forget<br/>that it had to be told"]
    Two -. "a listener fails" .-> Later["The next webhook,<br/>or the worker"]
    Later --> Two
```

## Consequences

*Positive.* Money that came in is always known, whatever a listener does. Listeners that store in the same database do their work once.

*Negative.* A listener that calls another system itself can do so twice, when a later one fails: dispatch a message for that, as [ADR 002](002-domain-events.md) says. A listener that always fails holds up
what comes after it, until it is repaired; the failed message shows under *Processing*.

## Alternatives considered

- **Everything in one transaction.** Rejected: a broken listener of a project would then undo the payment itself.
- **An outbox table for every event.** Rejected for now: the few places where money moves have one change at a time, which one column holds. Events of the admin are dispatched while an editor is there to
  see an error.
- **A lock around the call to the provider.** Rejected: a provider that is slow would hold up everybody on the same form.

## Affected contexts

`Payment`, `Ordering`, `Submission`, `Shop`, `Returns`, `Warehouse`; `Shared` (`OneTransaction`).

## Enforcement

- `tests/Functional/Payment/PaymentInterruptionFunctionalTest.php`: what broke halfway is done later, once.
- `tests/Integration/Payment/Infrastructure/Doctrine/PaymentClaimMySqlTest.php`: a webhook, a return and a double click at the same moment.
- `tests/Integration/Ordering/Infrastructure/Doctrine/RefundReservationMySqlTest.php`: two refunds at once.
- `tests/Integration/Warehouse/WarehouseGoodsMySqlTest.php`: shelf, stock and log together.
