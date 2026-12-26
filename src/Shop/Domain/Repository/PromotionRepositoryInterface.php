<?php

declare(strict_types=1);

namespace Yiggle\Hive\Shop\Domain\Repository;

use Yiggle\Hive\Shop\Domain\Model\Promotion;

/**
 * @internal
 */
interface PromotionRepositoryInterface
{
    public function get(string $id): ?Promotion;

    /**
     * @return list<Promotion> newest first
     */
    public function all(): array;

    /**
     * @return list<Promotion>
     */
    public function on(\DateTimeImmutable $at): array;

    public function add(Promotion $promotion): void;

    public function remove(Promotion $promotion): void;

    /**
     * Stores at once that cached pages know of them.
     *
     * @param list<Promotion> $promotions
     */
    public function show(array $promotions, \DateTimeImmutable $at): void;
}
