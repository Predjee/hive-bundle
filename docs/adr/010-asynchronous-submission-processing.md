# ADR 010: Store the submission in the request and send mails and webhooks through Messenger afterwards

## Status

Accepted (2026-11-27)

## Context

Finishing a wizard triggers slow and unreliable work: an organisation mail, a confirmation mail, one HTTP call
per webhook, and with Commerce a payment and later status mails. Doing that inside the web request makes the
visitor wait for SMTP and remote servers, and a mail server that is down would either lose the submission or
show the visitor an error after their answers were already accepted.

The same work also runs again: a payment provider calls its webhook more than once, a worker retries a failed
message, an editor resends a confirmation. Mails must still go out at most once per submission and type.

Hosts run on conventional PHP hosting (shared hosting, cron), so the bundle can rely on Symfony Messenger with a
Doctrine transport and `messenger:consume` from cron, not on a persistent worker or a broker.

## Decision

1. **The request stores, a worker processes.** `CompletionService::complete()` dispatches
   `CompleteSubmission`, which `CompleteSubmissionHandler` handles synchronously (the caller needs its
   `CompletionResult`, see `HandlesSynchronously`). The handler stores the submission through
   `SubmissionCreatorInterface`, which dispatches `SubmissionCreatedEvent`. Then either:
   - the submission is not held: dispatch `SubmissionCompletedEvent` and the message `ProcessSubmission`;
   - it is held by `CompletionGateInterface` (Commerce, [ADR 009](009-forms-core-commerce-optional.md)):
     return the gate's redirect. `PaymentStatusProcessor` dispatches the same event and message once the
     payment completes.

2. **What takes long leaves the request.** `ProcessSubmission` (handled by `SendConfirmationMailsHandler`),
   `SendStatusMail` (`SendStatusMailHandler`, delayed for reminders) and `SendWebhook` (`SendWebhookHandler`,
   one per webhook and event, dispatched by `WebhookTrigger` on the created and completed events). They, and every
   message a slice handles later, implement `QueuedMessageInterface` and are routed to `yiggle_hive.processing.queue_transport` (default `async`); the installer writes the routes.
   The admin commands of [ADR 003](003-admin-writes-via-sulu-message-bus.md) stay synchronous. The class names are `@api` for that routing.

3. **Handlers load by id and are idempotent.** Messages carry the submission UUID, never an entity, and a handler
   whose submission, webhook or mail type is gone returns without error. Mails claim a row in the sent-mail log
   (`SentMailLogInterface::claim()`, a unique key on submission and type) before sending, mark it sent after and
   release it when sending fails, so a retry sends again and a duplicate does not. A claim a crashed worker left
   unsent can be claimed again after 15 minutes. The organisation mail and the customer confirmation have
   a claim each, so a retry only sends what is missing. `SendStatusMailHandler` checks settings and
   status when it runs, so a payment made or a mail switched off in the meantime wins.

4. **Failures go to Messenger's retry and failure transport.** A handler that fails throws; the transport's retry
   strategy retries it and then moves it to `yiggle_hive.processing.failure_transport`. A webhook answer
   outside 2xx throws so it is retried with the same `X-Hive-Delivery` id; a URL that the policy refuses
   throws `UnrecoverableMessageHandlingException` and is not retried. Every webhook attempt is recorded through
   `WebhookAttemptRepositoryInterface`. The `Processing` context shows queue, failed messages and worker
   heartbeat in the admin, where an editor can retry a failed message.

5. **The setup check enforces the routing.** `MessengerRoutingCheck` (run by `yiggle:hive:check`) fails when the
   transports do not exist, when a message for later is not routed to the queue transport, or when the
   consumer has been silent while messages wait.

```mermaid
sequenceDiagram
    participant Visitor
    participant CompletionService
    participant CompleteSubmissionHandler
    participant Queue as queue transport
    participant Worker as messenger:consume
    Visitor->>CompletionService: finish last step
    CompletionService->>CompleteSubmissionHandler: CompleteSubmission (sync)
    CompleteSubmissionHandler->>CompleteSubmissionHandler: store, SubmissionCreatedEvent
    alt not held
        CompleteSubmissionHandler->>Queue: ProcessSubmission, SendWebhook
    else held by CompletionGateInterface
        CompleteSubmissionHandler-->>Visitor: redirect to payment
        Note over Queue: PaymentStatusProcessor dispatches ProcessSubmission on payment
    end
    CompleteSubmissionHandler-->>Visitor: success page
    Worker->>Queue: fetch
    Worker->>Worker: SendConfirmationMailsHandler / SendWebhookHandler
    Worker-->>Queue: throw = retry, then failure transport
```

## Consequences

*Positive.* The visitor's request ends once the submission is stored; a mail or webhook outage delays delivery
instead of losing a submission. Retries and duplicate deliveries from providers are safe. Operators see failed
work in the admin instead of in log files.

*Negative.* A host must run a consumer; without one nothing is sent, which is why the setup check and the
processing dashboard report it. On cron, mails go out at the next run, not instantly. Handlers must stay
idempotent and must not trust state captured at dispatch time, which rules out passing entities or rendered
content in messages.

## Alternatives considered

- **Send synchronously in the request.** Rejected: slow requests, and an SMTP or webhook failure becomes a
  visitor-facing error or a lost mail with no retry.
- **Route every bundle message async (`Yiggle\Hive\*`).** Rejected: `CompleteSubmission` and the admin
  commands return results the caller needs; `HandlesSynchronously` turns that mistake into a clear
  `Misconfiguration` error.
- **Kernel terminate listener (`kernel.terminate`).** Rejected: no retry, no failure transport, no visibility,
  and on PHP-FPM without `fastcgi_finish_request` the visitor still waits.

## Affected contexts

`Submission` (completion and the `ProcessSubmission` message), `Notification`, `Processing`, `Pricing`, `Discount`, `Tax`, `Payment`, `Ordering`
(payment completion and status mails).

## Enforcement

- `tests/Unit/Submission/Application/MessageHandler/CompleteSubmissionHandlerTest.php`: held and not-held paths.
- `tests/Unit/Notification/Application/Mail/MessageHandler/SendConfirmationMailsHandlerTest.php`: once-only sending and
  release on failure.
- `tests/Functional/Notification/WebhookDeliveryFunctionalTest.php`: signed delivery, failure throws for retry.
- `tests/Functional/Processing/ProcessingAdminFunctionalTest.php`: processing signals and
  throughput in the admin.
- In a host, `bin/console yiggle:hive:check` (`MessengerRoutingCheck`) fails on wrong routing; that is the only
  place the host's `framework.messenger.routing` can be checked.
