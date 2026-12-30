# ADR 003: Send admin writes as messages over `sulu_message_bus`

## Status

Accepted (2026-11-27)

## Context

Sulu 3's own admin packages (snippets, pages, articles, custom URLs) never write from the controller. The controller
builds a `Create<X>Message`, `Modify<X>Message` or `Remove<X>Message`, wraps it in an `Envelope` with
`EnableFlushStamp` and dispatches it on `sulu_message_bus`. That bus, registered by `sulu/messenger`, has three
middlewares: `UnpackExceptionMiddleware` rethrows the handler's own exception instead of `HandlerFailedException`,
`LockMiddleware` and `DoctrineFlushMiddleware`, which flushes the unit of work once after the root message was
handled, and only when the envelope carries `EnableFlushStamp`.

Until 0.5.0 the bundle's admin controllers wrote themselves: `FormAdminController` called
`FormAggregateUpdater` and `FormRepositoryInterface::save()`, `DiscountCodeAdminController` validated the
request and called `DiscountCodeRepositoryInterface::save()`. Every repository write flushed on its own. That has
three costs:

- the write logic (including discount code validation) sat in the UserInterface layer;
- there is no single place to hook into a write: Sulu's trash and activity log and reference tracking both need one;
- a write that touches several repositories (a form plus the payment settings other contexts attach to it) could be
  flushed halfway.

The website side already dispatches `Submission\Application\Message\CompleteSubmission` on the bus.

## Decision

1. **Messages.** Every admin write is a message with one synchronous handler, in every context with admin screens. These were the first:

   | Message | Handler returns |
   |---------|-----------------|
   | `Form\Application\Admin\Message\CreateFormMessage` | the new `FormInterface` |
   | `Form\Application\Admin\Message\ModifyFormMessage` | the changed `FormInterface` |
   | `Form\Application\Admin\Message\RemoveFormMessage` | nothing; an unknown form is a no-op |
   | `Discount\Application\Admin\Message\CreateDiscountCodeMessage` | the new `DiscountCode` |
   | `Discount\Application\Admin\Message\ModifyDiscountCodeMessage` | the changed `DiscountCode` |
   | `Discount\Application\Admin\Message\RemoveDiscountCodeMessage` | nothing |
   | `Submission\Application\Admin\Message\ModifySubmissionMessage` | the changed `SubmissionInterface` |
   | `Submission\Application\Admin\Message\RemoveSubmissionMessage` | nothing; the uploaded files are deleted after the flush |

   Messages carry identifiers and the admin input, never entities. Form messages carry no locale: a form has one
   language ([ADR 001](001-one-language-per-form.md)).
2. **Handlers** live in `<Context>/Application/Admin/MessageHandler`, are bound with
   `#[AsMessageHandler(bus: 'sulu_message_bus')]` and are only registered when `enable_sulu` is on, because the bus
   only exists with Sulu. They never flush. Missing targets throw `FormNotFound` / `DiscountCodeNotFound` /
   `SubmissionNotFound`;
   invalid input throws `InvalidFormDefinition` / `InvalidDiscountCode` (the message is an `admin` translation key).
3. **Controllers** only build the message and send it with `AdminCommands` of `Shared\UserInterface\Admin`, which puts it in an `Envelope` with `EnableFlushStamp` on
   `sulu_message_bus`, so a host with another default bus keeps the flush. A `RefusedChangeInterface` or `MissingRecordInterface` a handler throws is answered by the admin
   itself: no controller catches it ([ADR 070](070-one-way-for-every-admin-controller.md)).

4. **Repositories** do not flush in the write paths the handlers use: `FormRepositoryInterface::add()` and
   `remove()`, `DiscountCodeRepositoryInterface::add()` and `remove()` and `SubmissionRepositoryInterface::remove()`
   only register the change.
   `FormRepositoryInterface::save()` keeps flushing for host scripts and console commands, as in 0.4.2.

```mermaid
sequenceDiagram
    participant C as Admin controller
    participant B as sulu_message_bus
    participant H as Handler
    participant R as Repository
    C->>B: Envelope(Modify…Message, EnableFlushStamp)
    B->>H: __invoke(message)
    H->>R: find / add / remove (no flush)
    H-->>B: entity or nothing
    B->>B: DoctrineFlushMiddleware flushes once
    B-->>C: HandledStamp result
```

## Consequences

*Positive*

- One write path per resource; trash, activity and reference tracking hook into the handlers or a
  middleware instead of every controller.
- A whole admin save is flushed once, after every context's section has run, or not at all.
- Validation and write rules are in the Application layer and testable without HTTP.

*Negative*

- Admin writes need `sulu/messenger`. That is already a dependency of `sulu/sulu`, and the admin only exists with Sulu.
- Code calling `FormRepositoryInterface::remove()` outside the bus must flush itself. The method is new in
  0.5.0, so no released caller relies on the old behaviour.
- The messages are `@internal`; hosts change forms through the repositories and models
  ([ADR 005](005-public-api-boundary.md)).

## Alternatives considered

- **Keep the application services (`FormAggregateUpdater`) called from the controllers.** That leaves no hook
  for Sulu's trash and activity integration and keeps flushes scattered over the repositories.
- **Dispatch on the default bus and flush in the handlers.** That diverges from Sulu and nests flushes when one
  handler dispatches another message. A host with a different default bus would also skip Sulu's middleware.
- **Send the messages asynchronously.** The admin needs the saved entity in the response, so the handlers must run
  synchronously.

## Affected contexts

`Form`, `Pricing`, `Discount`, `Tax`, `Payment`, `Ordering` and `Submission`: the Application layer (`Admin/Message`, `Admin/MessageHandler`), the admin controllers in
UserInterface and the Doctrine repositories in Infrastructure.

## Enforcement

`tests/Functional/Shared/AdminWriteMessagesFunctionalTest` creates, modifies and removes a form and a discount code,
and modifies and removes a submission, over the admin API and reads them back after clearing the entity manager, so a controller without `EnableFlushStamp`
or a handler on the wrong bus fails. That a controller does not call a repository write itself is checked in code
review: deptrac cannot tell a read from a write on the same repository interface.
