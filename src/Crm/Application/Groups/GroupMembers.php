<?php

declare(strict_types=1);

namespace Yiggle\Hive\Crm\Application\Groups;

use Symfony\Component\DependencyInjection\Attribute\AutowireIterator;
use Yiggle\Hive\Crm\Application\Merging\MergedContacts;
use Yiggle\Hive\Crm\Domain\Model\ContactGroup;

/**
 * Who is in a group now: everybody who meets all that was asked.
 *
 * @internal
 */
final readonly class GroupMembers
{
    /**
     * @param iterable<GroupConditionInterface> $conditions
     */
    public function __construct(
        private MergedContacts $merged,
        private ContactFactsInterface $facts,
        #[AutowireIterator(GroupConditionInterface::class)]
        private iterable $conditions,
    ) {
    }

    /**
     * @return list<GroupConditionInterface> in the order of the form
     */
    public function conditions(): array
    {
        $available = array_values(array_filter([...$this->conditions], static fn (GroupConditionInterface $condition): bool => $condition->isAvailable()));
        usort($available, static fn (GroupConditionInterface $a, GroupConditionInterface $b): int => $a->position() <=> $b->position());

        return $available;
    }

    /**
     * @return list<string> one contact per person
     */
    public function of(ContactGroup $group): array
    {
        return $this->meeting($group->getConditions(), null);
    }

    public function has(ContactGroup $group, string $contactId): bool
    {
        $head = $this->merged->headOf($contactId);

        return \in_array($head, $this->meeting($group->getConditions(), $this->merged->allOf($head)), true);
    }

    /**
     * @param array<string, mixed> $values
     * @param list<string>|null $among
     *
     * @return list<string>
     */
    private function meeting(array $values, ?array $among): array
    {
        $people = null;
        foreach ($this->conditions() as $condition) {
            $met = $condition->contactsThatMeet(array_intersect_key($values, array_flip($condition::payloadKeys())), $among);
            if ($met !== null) {
                $heads = array_values(array_unique($this->merged->headsOf($met)));
                $people = $people === null ? $heads : array_values(array_intersect($people, $heads));
            }
        }

        return $people ?? array_values(array_unique($this->merged->headsOf($this->facts->everybody($among))));
    }
}
