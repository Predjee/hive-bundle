<?php

declare(strict_types=1);

namespace Yiggle\Hive\Shop\Domain\Repository;

use Yiggle\Hive\Shop\Domain\Model\Wish;

/**
 * @internal
 */
interface WishRepositoryInterface
{
    /**
     * @param list<string> $owners
     *
     * @return list<Wish> the latest first
     */
    public function of(array $owners): array;

    /**
     * Nothing happens when it is on the list already.
     */
    public function add(Wish $wish): void;

    /**
     * @param list<string> $owners
     */
    public function remove(array $owners, string $id): void;

    /**
     * What a browser kept becomes somebody's own.
     */
    public function move(string $from, string $to): void;

    /**
     * @param list<string> $owners
     */
    public function removeOf(array $owners): void;

    /**
     * Of browsers only.
     */
    public function removeForgottenBefore(\DateTimeImmutable $moment): int;
}
