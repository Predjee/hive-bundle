<?php

declare(strict_types=1);

namespace Yiggle\Hive\Catalog\Domain\Repository;

use Yiggle\Hive\Catalog\Domain\Model\AttributeGroup;

/**
 * @internal
 */
interface AttributeGroupRepositoryInterface
{
    public function get(string $id): ?AttributeGroup;

    public function getByCode(string $code): ?AttributeGroup;

    /**
     * @return list<AttributeGroup> with their labels
     */
    public function all(): array;

    public function add(AttributeGroup $entity): void;

    public function remove(AttributeGroup $entity): void;
}
