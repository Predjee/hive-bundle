<?php

declare(strict_types=1);

namespace Yiggle\Hive\Catalog\Domain\Repository;

use Yiggle\Hive\Catalog\Domain\Model\Attribute;

/**
 * @internal
 */
interface AttributeRepositoryInterface
{
    public function get(string $id): ?Attribute;

    public function getByCode(string $code): ?Attribute;

    /**
     * @return list<Attribute> with their labels
     */
    public function all(): array;

    public function add(Attribute $entity): void;

    public function remove(Attribute $entity): void;
}
