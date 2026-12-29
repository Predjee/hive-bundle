# Events

> **Who is this for:** developers who react to new submissions and payments, for example to push them to a CRM.
> **What you will know:** which events the bundle dispatches, what they carry and how to listen safely.

To send every submission to another system without code, editors can configure a webhook per form instead, see
[Webhooks](../../user/integrations.md).

The bundle dispatches these events with Symfony's event dispatcher. All are `@api`, live in `<Context>/Domain/Event`
and are dispatched synchronously, after the state they describe is saved ([ADR 002](../../adr/002-domain-events.md)).

```mermaid
flowchart LR
    Created["SubmissionCreatedEvent"] --> Pay{"To be paid<br/>online?"}
    Pay -->|No| Completed["SubmissionCompletedEvent"]
    Pay -->|Yes| Init["PaymentInitiatedEvent"]
    Init -->|"paid"| Completed
    Init -->|"tried again"| Init
    Created -.->|"has a price"| Placed["OrderPlacedEvent"]
    Init -->|"paid"| OPaid["OrderPaidEvent"]
    OPaid -.-> Refunded["OrderRefundedEvent"]
    Completed -.-> Cancelled["SubmissionCancelledEvent"]
```

Which listeners the bundle has itself is in [What happens when](../flows.md#who-listens-to-an-order).

| Event | Dispatched | Payload |
|-------|------------|---------|
| `Submission\Domain\Event\SubmissionCreatedEvent` | Once per submission, right after it is stored; before mails, webhooks and payment start | `form`, `submission` (status `completed` or `awaiting_payment`), `payload` (submitted data as entered) |
| `Submission\Domain\Event\SubmissionCompletedEvent` | Once per submission, when it reaches `completed`: right after it is stored when nothing holds it, or when its payment completes | `form`, `submission` |
| `Submission\Domain\Event\SubmissionCancelledEvent` | Once per submission, when an editor cancels it in the inbox; never refunds | `form`, `submission`, `placesReleased` |
| `Submission\Domain\Event\SubmissionAnswersCorrectedEvent` | Each time an editor corrected the details, after they are stored | `submission` |
| `Submission\Domain\Event\SubmissionAnonymizedEvent` | Once the answers are erased and the record stays, before it is stored | `submission` |
| `Payment\Domain\Event\PaymentInitiatedEvent` | Per payment attempt (also retries), just before the user is redirected to the provider | `form`, `submission`, `paymentUrl`, `payment` |
| `Payment\Domain\Event\PaymentFailedEvent` | When *starting* a payment attempt fails; the error is rethrown after the listeners ran | `form`, `submission`, `error`, `payment` (null when no attempt was created, e.g. no places left) |

A payment the provider later reports as failed or expired does not dispatch an event; the submission stays
`awaiting_payment` and the payment-failed status mail covers it.

```php
// src/EventListener/PushToCrm.php
namespace App\EventListener;

use App\Message\SyncSubmissionToCrm;
use Symfony\Component\EventDispatcher\Attribute\AsEventListener;
use Symfony\Component\Messenger\MessageBusInterface;
use Yiggle\Hive\Submission\Domain\Event\SubmissionCompletedEvent;

#[AsEventListener]
final readonly class PushToCrm
{
    public function __construct(private MessageBusInterface $bus)
    {
    }

    public function __invoke(SubmissionCompletedEvent $event): void
    {
        $this->bus->dispatch(new SyncSubmissionToCrm($event->submission->getUuid()));
    }
}
```

Listeners run inside the request (or the payment webhook): an exception breaks it. Dispatch a Messenger message for
anything slow or failure-prone, as above. Do not change and save the submission from a listener.

The events about money, `OrderPaidEvent`, `SubmissionCompletedEvent` after a payment, `OrderRefundedEvent` and `PaymentChargedBackEvent`, come after the change is stored, and all their
listeners share one transaction. When one throws, what they stored is undone and all of them are told again, by the next webhook or the worker. The payment itself stays.

The full list, with whether a listener can stop the flow, is in [Reference](../reference.md#events).
