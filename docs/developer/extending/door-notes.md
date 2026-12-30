# Something the door has to know

Whoever scans [tickets](../../user/tickets.md) sees a name and whether somebody may come in. What else they need to know in that second, such as *Wheelchair, use the side
entrance* or *Still to pay*, comes from services with `Yiggle\Hive\Ticket\Application\Door\DoorNotesInterface`. Autoconfiguration does the rest.

```php
namespace App\Door;

use Yiggle\Hive\Submission\Domain\Model\SubmissionInterface;
use Yiggle\Hive\Submission\Domain\Repository\SubmissionRepositoryInterface;
use Yiggle\Hive\Ticket\Application\Door\DoorNotesInterface;

/** For who ticked the question `wheelchair` in the form. */
final readonly class SideEntrance implements DoorNotesInterface
{
    public function __construct(private SubmissionRepositoryInterface $submissions)
    {
    }

    public function notes(array $submissionUuids, string $locale): array
    {
        $wheelchairs = array_filter(
            $this->submissions->findByUuids($submissionUuids),
            static fn (SubmissionInterface $one): bool => $one->getAnswer('wheelchair') === true,
        );

        // By submission; leave out those there is nothing to say about.
        return array_map(static fn (): string => 'Use the side entrance', $wheelchairs);
    }
}
```

A door asks for everybody at once when it opens and then only for what changed, so look them up in one query, as `findByUuids()` does. The name of a question is under *Advanced* in its settings. Keep it to a few words, and out of it what a volunteer has no need to
know, such as a diagnosis: the note is on the screen while others wait.

A note never stops anybody. To stop a ticket, block it at a door that may, or cancel the registration.

## See also

- [Around a form](around-a-form.md): `CountedEntriesInterface` gives everybody in a submission, to make something of your own for each.
- [Events](events.md): what happens to a registration.
