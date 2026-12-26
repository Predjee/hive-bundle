<?php

declare(strict_types=1);

namespace Yiggle\Hive\Crm\Application\Notes;

use Yiggle\Hive\Crm\Application\Merging\MergedContacts;
use Yiggle\Hive\Crm\Application\People\PeopleInterface;
use Yiggle\Hive\Crm\Domain\Model\ContactNote;
use Yiggle\Hive\Crm\Domain\Repository\ContactNoteRepositoryInterface;
use Yiggle\Hive\Shared\Application\Admin\Security\EditorsInterface;
use Yiggle\Hive\Shared\Application\Time\SiteClock;

/**
 * What was written down about a person, whichever of their contacts it is with, and what is still to do.
 *
 * @internal
 */
final readonly class ContactNotes
{
    /**
     * Who has more to do than this needs another way of working.
     */
    private const int MOST = 200;

    public function __construct(
        private ContactNoteRepositoryInterface $notes,
        private MergedContacts $merged,
        private PeopleInterface $people,
        private EditorsInterface $editors,
        private SiteClock $clock,
    ) {
    }

    /**
     * @return list<array<string, mixed>>
     */
    public function of(string $contactId): array
    {
        $notes = $this->notes->ofContacts($this->merged->allOf($contactId));
        $names = $this->editors->namesOf(array_values(array_unique(array_filter(array_map(static fn (ContactNote $note): ?int => $note->getWrittenBy(), $notes), \is_int(...)))));

        return array_map(fn (ContactNote $note): array => $this->row($note, $names[$note->getWrittenBy() ?? 0] ?? null), $notes);
    }

    /**
     * @return list<array<string, mixed>> the most urgent first; a contact that is gone is left out
     */
    public function toFollowUp(): array
    {
        $rows = [];
        foreach ($this->notes->toFollowUp(self::MOST) as $note) {
            $person = $this->people->find($this->merged->headOf($note->getContactId()));
            if ($person !== null) {
                $rows[] = $this->row($note, null) + [
                    'label' => mb_strimwidth((string) preg_replace('/\s+/', ' ', $note->getText()), 0, 120, '…'),
                    'person' => $person->name,
                    'opens' => $person->id,
                ];
            }
        }

        return $rows;
    }

    /**
     * @return array<string, mixed>
     */
    private function row(ContactNote $note, ?string $author): array
    {
        $due = $note->getDueOn()?->format('Y-m-d');
        $today = $this->clock->today()->format('Y-m-d');

        return [
            'id' => $note->getId(),
            'text' => $note->getText(),
            'author' => $author,
            'writtenAt' => $note->getWrittenAt()->format(\DATE_ATOM),
            'dueOn' => $due,
            'done' => $note->getDoneAt() !== null,
            'when' => $due === null || $note->getDoneAt() !== null ? null : ['late', 'today', 'later'][($due <=> $today) + 1],
        ];
    }
}
