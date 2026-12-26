# Beside a submission

> **Who is this for:** developers whose own system knows something about a submission or an order.
> **What you will know:** how to show it in the admin with buttons, add to the history, and fill in answers for a visitor.

| `@api` type | Role |
|-------------|------|
| `Submission\Application\Admin\SubmissionSectionsInterface` | Sections in the pane of a submission (autoconfigured). |
| `Submission\Application\Admin\SubmissionDetailSection` | One section: `notice()`, `goods()`, `answers()`, `money()`, `documents()` or `history()`. |
| `Submission\Application\Admin\SectionAction` | A button beside a section. |
| `Submission\Application\Admin\SubmissionTimelineInterface` | Events in the history (autoconfigured). |
| `Submission\Application\Flow\SuggestedAnswersInterface` | Answers filled in for the visitor (autoconfigured). |

One class may implement several of these. An order is a submission too, so a section also shows under *Sales > Orders*.

## A section with a button

```php
// src/Hive/TicketSection.php
<?php

declare(strict_types=1);

namespace App\Hive;

use App\Repository\TicketRepository;
use Yiggle\Hive\Submission\Application\Admin\NoticeTone;
use Yiggle\Hive\Submission\Application\Admin\SectionAction;
use Yiggle\Hive\Submission\Application\Admin\SubmissionDetailSection;
use Yiggle\Hive\Submission\Application\Admin\SubmissionSectionsInterface;
use Yiggle\Hive\Submission\Application\Admin\SubmissionTimelineInterface;
use Yiggle\Hive\Submission\Application\Admin\TimelineEvent;
use Yiggle\Hive\Submission\Domain\Model\SubmissionInterface;

final readonly class TicketSection implements SubmissionSectionsInterface, SubmissionTimelineInterface
{
    public function __construct(
        private TicketRepository $tickets,
    ) {
    }

    public function sections(SubmissionInterface $submission, string $locale): array
    {
        $ticket = $this->tickets->ofSubmission($submission->getUuid());
        if ($ticket === null) {
            return [];
        }

        return [
            SubmissionDetailSection::notice(NoticeTone::Info, 'Ticket ' . $ticket->number)
                ->withLink('https://tickets.example.com/' . $ticket->number, 'Open the ticket')
                ->withActions(new SectionAction('close_ticket', 'Close the ticket', 'app_ticket_close', [
                    'id' => $ticket->id,
                ])),
        ];
    }

    public function events(SubmissionInterface $submission): array
    {
        $ticket = $this->tickets->ofSubmission($submission->getUuid());

        return $ticket === null ? [] : [new TimelineEvent('app.ticket_opened', $ticket->openedAt)];
    }
}
```

- Texts in a section are final, so translate them into `$locale`. The label of a `TimelineEvent` is a translation key in the
  domain `admin`.
- A section takes its place by its type, after the bundle's own sections of that type.
- A button sends a `POST` to its route. The address has to start with `/admin/`, and your controller checks who may do it.
  Answer 422 with `{"message": "…"}` to say why it cannot be done: the pane shows that beside the button. After a success the
  pane loads again.
- With a `dialog`, the button opens an admin dialog registered under that name instead of sending at once.

## Answers filled in already

`SuggestedAnswersInterface` gives answers a visitor finds filled in and can change, by step uuid and field name. The bundle
asks it only while a page is for one visitor and never caches the answer, so it may be personal. What a link fills in goes
first. The [customer account](account.md) uses it for the address of who is logged in.

## Work of your own on the queue

Let a message on the queue implement `Shared\Application\Queue\QueuedMessageInterface`. When it fails, *Settings > Processing*
says what it was in the words of its `label()`, a translation key in the domain `admin`, instead of naming the class. For work
on one submission, implement `Submission\Application\Message\AboutSubmissionInterface`: the list then shows its reference.
