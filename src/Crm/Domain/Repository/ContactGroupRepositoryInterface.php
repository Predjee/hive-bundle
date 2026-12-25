<?php

declare(strict_types=1);

namespace Yiggle\Hive\Crm\Domain\Repository;

use Yiggle\Hive\Crm\Domain\Model\ContactGroup;

/**
 * @internal
 */
interface ContactGroupRepositoryInterface
{
    public function get(string $id): ?ContactGroup;

    /**
     * @return list<ContactGroup> by name
     */
    public function all(): array;

    public function add(ContactGroup $group): void;

    public function remove(ContactGroup $group): void;
}
