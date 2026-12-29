<?php

declare(strict_types=1);

namespace Yiggle\Hive\Ticket\Application\Door;

use Symfony\Component\DependencyInjection\Attribute\AutowireIterator;
use Yiggle\Hive\Shared\Application\Time\SiteClock;
use Yiggle\Hive\Ticket\Application\EventDay;
use Yiggle\Hive\Ticket\Domain\Model\Ticket;
use Yiggle\Hive\Ticket\Domain\Model\TicketEntry;
use Yiggle\Hive\Ticket\Domain\Model\TicketTerms;
use Yiggle\Hive\Ticket\Domain\Repository\TicketRepositoryInterface;

/**
 * Everything a door has to know, so it can go on when the connection does not.
 *
 * @internal
 */
final readonly class DoorList
{
    /**
     * @param iterable<DoorNotesInterface> $notes
     */
    public function __construct(
        private TicketRepositoryInterface $tickets,
        private EventDay $day,
        private SiteClock $clock,
        #[AutowireIterator(DoorNotesInterface::class)]
        private iterable $notes = [],
    ) {
    }

    /**
     * @param \DateTimeImmutable|null $since only the tickets that changed after it
     *
     * @return array<string, mixed>
     */
    public function of(TicketTerms $terms, string $locale, ?\DateTimeImmutable $since = null): array
    {
        $now = $this->clock->now();
        $form = $terms->getForm();

        return [
            'form' => $form->getUuid(),
            'title' => $form->getTitle(),
            'rule' => $terms->getRule()->value,
            'goal' => $terms->getGoal(),
            'from' => $terms->getValidFrom()?->format(\DATE_ATOM),
            'until' => $terms->getValidUntil()?->format(\DATE_ATOM),
            'day' => $this->day->of($now),
            'nextDay' => $this->day->nextAfter($now)->format(\DATE_ATOM),
            'now' => $now->format(\DATE_ATOM),
            'tickets' => $this->rows($this->tickets->ofForm($form->getUuid(), $since), $locale),
        ];
    }

    /**
     * @param list<Ticket> $tickets
     *
     * @return list<array<string, mixed>>
     */
    public function rows(array $tickets, string $locale): array
    {
        $submissions = array_values(array_unique(array_map(static fn (Ticket $ticket): string => $ticket->getSubmission()->getUuid(), $tickets)));
        $notes = [];
        foreach ($submissions === [] ? [] : $this->notes as $source) {
            foreach ($source->notes($submissions, $locale) as $submission => $note) {
                $notes[$submission][] = $note;
            }
        }

        return array_map(static fn (Ticket $ticket): array => [
            'id' => $ticket->getId(),
            'code' => $ticket->getCode(),
            'name' => $ticket->getHolder(),
            'kind' => $ticket->getKind(),
            'state' => $ticket->getState()->value,
            'reference' => $ticket->getSubmission()->getReference(),
            'notes' => $notes[$ticket->getSubmission()->getUuid()] ?? [],
            'entries' => array_map(static fn (TicketEntry $entry): array => [
                'slot' => $entry->getSlot(),
                'at' => $entry->getAt()->format(\DATE_ATOM),
            ], $ticket->getEntries()),
        ], $tickets);
    }
}
