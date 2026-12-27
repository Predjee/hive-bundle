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
        $names = $this->namesIn($notes);

        return array_map(fn (ContactNote $note): array => $this->row($note, $names), $notes);
    }

    /**
     * Who can come back to a note; the one asking is marked.
     *
     * @return list<array{id: int, name: string, me: bool}>
     */
    public function editors(): array
    {
        $me = $this->editors->current();
        $all = $this->editors->all();

        return array_map(static fn (int $id, string $name): array => [
            'id' => $id,
            'name' => $name,
            'me' => $id === $me,
        ], array_keys($all), $all);
    }

    /**
     * @return list<array<string, mixed>> first what is for the one asking or for anybody, the most urgent on top; a contact that is gone is left out
     */
    public function toFollowUp(): array
    {
        $me = $this->editors->current();
        $notes = $this->notes->toFollowUp(self::MOST);
        $names = $this->namesIn($notes);
        usort($notes, static fn (ContactNote $one, ContactNote $other): int => \in_array($other->getAssignedTo(), [null, $me], true) <=> \in_array($one->getAssignedTo(), [null, $me], true));
        $rows = [];
        foreach ($notes as $note) {
            $person = $this->people->find($this->merged->headOf($note->getContactId()));
            if ($person !== null) {
                $rows[] = $this->row($note, $names) + [
                    'label' => mb_strimwidth((string) preg_replace('/\s+/', ' ', $note->getText()), 0, 120, '…'),
                    'person' => $person->name,
                    'opens' => $person->id,
                ];
            }
        }

        return $rows;
    }

    /**
     * @param list<ContactNote> $notes
     *
     * @return array<int, string>
     */
    private function namesIn(array $notes): array
    {
        $ids = array_merge(...array_map(static fn (ContactNote $note): array => [$note->getWrittenBy(), $note->getAssignedTo()], $notes));

        return $this->editors->namesOf(array_values(array_unique(array_filter($ids, \is_int(...)))));
    }

    /**
     * @param array<int, string> $names
     *
     * @return array<string, mixed>
     */
    private function row(ContactNote $note, array $names): array
    {
        $due = $note->getDueOn()?->format('Y-m-d');
        $today = $this->clock->today()->format('Y-m-d');

        return [
            'id' => $note->getId(),
            'text' => $note->getText(),
            'author' => $names[$note->getWrittenBy() ?? 0] ?? null,
            'assignedTo' => $note->getAssignedTo(),
            'assignee' => $names[$note->getAssignedTo() ?? 0] ?? null,
            'writtenAt' => $note->getWrittenAt()->format(\DATE_ATOM),
            'dueOn' => $due,
            'done' => $note->getDoneAt() !== null,
            'when' => $due === null || $note->getDoneAt() !== null ? null : ['late', 'today', 'later'][($due <=> $today) + 1],
        ];
    }
}
