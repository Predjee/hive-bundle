<?php

declare(strict_types=1);

namespace Yiggle\Hive\Crm\Application\Groups;

use Yiggle\Hive\Crm\Domain\Model\ContactGroup;
use Yiggle\Hive\Crm\Domain\Repository\ContactGroupRepositoryInterface;

/**
 * @internal
 */
final readonly class ContactGroups implements ContactGroupsInterface
{
    public function __construct(
        private ContactGroupRepositoryInterface $groups,
        private GroupMembers $members,
    ) {
    }

    #[\Override]
    public function names(): array
    {
        $groups = $this->groups->all();

        return array_combine(array_map(static fn (ContactGroup $group): string => $group->getId(), $groups), array_map(static fn (ContactGroup $group): string => $group->getName(), $groups));
    }

    #[\Override]
    public function has(string $groupId, string $contactId): bool
    {
        $group = $this->groups->get($groupId);

        return $group !== null && $this->members->has($group, $contactId);
    }
}
