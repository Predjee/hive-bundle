<?php

declare(strict_types=1);

namespace Yiggle\Hive\Shop\Domain\Repository;

use Yiggle\Hive\Shop\Domain\Model\Cart;

/**
 * Carts by the token in the visitor's cookie.
 *
 * @internal
 */
interface CartRepositoryInterface
{
    public function find(string $token): ?Cart;

    /**
     * Changes the token's cart, made when there is none, while no other request changes it.
     *
     * @template T
     *
     * @param callable(Cart): T $change
     *
     * @return T
     */
    public function change(string $token, callable $change): mixed;

    /**
     * Settles the cart an order was placed with, when there still is one.
     */
    public function settle(string $submissionUuid): void;

    /**
     * @return int how many carts were removed
     */
    public function removeUnusedSince(\DateTimeImmutable $moment): int;
}
