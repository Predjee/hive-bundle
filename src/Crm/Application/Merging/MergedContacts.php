<?php

declare(strict_types=1);

namespace Yiggle\Hive\Crm\Application\Merging;

use Psr\Clock\ClockInterface;
use Yiggle\Hive\Crm\Application\People\PeopleInterface;
use Yiggle\Hive\Crm\Application\People\Person;
use Yiggle\Hive\Crm\Domain\Model\ContactMerge;
use Yiggle\Hive\Crm\Domain\Repository\ContactMergeRepositoryInterface;

/**
 * Which contacts are one person. A contact that was merged can take others with it, and gets them back when it is undone.
 *
 * @internal
 */
final readonly class MergedContacts
{
    public function __construct(
        private ContactMergeRepositoryInterface $merges,
        private PeopleInterface $people,
        private ClockInterface $clock,
    ) {
    }

    /**
     * The contact that stands for the person: itself, or the one it was merged into.
     */
    public function headOf(string $contactId): string
    {
        while (($merge = $this->merges->of($contactId)) !== null) {
            $contactId = $merge->getIntoId();
        }

        return $contactId;
    }

    /**
     * @param list<string> $contactIds
     *
     * @return array<string, string> the contact that stands for the person, by contact
     */
    public function headsOf(array $contactIds): array
    {
        $into = $this->merges->all();
        $heads = [];
        foreach ($contactIds as $id) {
            $head = $id;
            while (isset($into[$head])) {
                $head = $into[$head];
            }
            $heads[$id] = $head;
        }

        return $heads;
    }

    /**
     * @return non-empty-list<string> the contact first, then all that were merged into it
     */
    public function allOf(string $contactId): array
    {
        $all = [$contactId];
        $last = $all;
        while (($last = array_values(array_diff($this->merges->mergedInto($last), $all))) !== []) {
            $all = [...$all, ...$last];
        }

        return $all;
    }

    /**
     * @throws MergeNotPossible
     */
    public function merge(string $contactId, string $intoId): Person
    {
        $into = $this->headOf($intoId);
        $person = $this->people->find($into) ?? throw MergeNotPossible::unknown();
        $from = $this->headOf($contactId);
        if ($into === $from) {
            throw MergeNotPossible::sameContact();
        }
        $this->merges->add(new ContactMerge($from, $into, $this->clock->now()));

        return $person;
    }

    public function undo(string $contactId): void
    {
        $merge = $this->merges->of($contactId);
        $merge === null || $this->merges->remove($merge);
    }
}
