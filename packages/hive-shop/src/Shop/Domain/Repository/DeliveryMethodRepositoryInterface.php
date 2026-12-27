<?php

declare(strict_types=1);

namespace Yiggle\Hive\Shop\Domain\Repository;

use Yiggle\Hive\Shop\Domain\Model\DeliveryMethod;

/**
 * @internal
 */
interface DeliveryMethodRepositoryInterface
{
    public function get(string $id): ?DeliveryMethod;

    /**
     * @return list<DeliveryMethod> as they are offered, those that are off too
     */
    public function all(): array;

    public function add(DeliveryMethod $method): void;

    public function remove(DeliveryMethod $method): void;
}
