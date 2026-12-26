# Figures and messages on *Processing*

> **Who is this for:** developers whose own code queues work or sends something out.
> **What you will know:** how to add a figure, a row and the name of a failed message to *Settings > Processing*.

*Settings > Processing* shows whether the background queue runs. It knows the queue only: forms, payments and invoices
add their own figures the way you do. Every interface on this page is autoconfigured, so a service that implements it is
all you write.

## A figure with a status

```php
use Yiggle\Hive\Processing\Application\Monitoring\ProcessingSignalProviderInterface;
use Yiggle\Hive\Processing\Application\Monitoring\Signal;
use Yiggle\Hive\Processing\Application\Monitoring\SignalStatus;

final readonly class ParcelSignals implements ProcessingSignalProviderInterface
{
    public function __construct(private Parcels $parcels)
    {
    }

    public function signals(\DateTimeImmutable $now): array
    {
        return [Signal::counting('parcels_late', $this->parcels->late($now->modify('-1 day')), SignalStatus::Warning, ['hours' => 24])];
    }
}
```

`Signal::counting()` is for something that should not be there: well at zero, your status above it. The texts are
translations in the `admin` domain:

```yaml
yiggle_hive:
  processing:
    signal:
      parcels_late:
        label: 'Parcels not picked up'
        hint: 'Waiting for more than {hours} hours.'
```

The worst status of all figures decides the banner at the top.

## A row in the table

Implement `ThroughputInterface` and return counts by key; the screen asks for the last day and the last week. Name the row
with `yiggle_hive.processing.throughput.<key>`.

## What a failed message was about

Without help the list of failed messages shows only the kind of message. Implement `MessageSubjectsInterface` to name the
record: you get the whole list at once, so one query is enough.

```php
public function subjects(array $messages, string $locale): array
{
    $subjects = [];
    foreach ($messages as $key => $message) {
        if ($message instanceof BookParcel) {
            $subjects[$key] = new MessageSubject('Parcel', $message->orderNumber);
        }
    }

    return $subjects;
}
```

A message that implements `QueuedMessageInterface` says its own name; see [the reference](../reference.md).
