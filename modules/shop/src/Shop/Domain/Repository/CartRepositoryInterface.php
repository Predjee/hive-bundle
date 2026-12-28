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

    public function get(string $id): ?Cart;

    /**
     * Remembers who shops with it, without counting that as use.
     */
    public function recognise(string $token, string $buyerId, string $locale, string $site): void;

    /**
     * Carts of known buyers with something in them, last used in this time, not ordered and never reminded of. Only the one they
     * used last: who filled a cart on a phone may have ordered on a laptop since.
     *
     * @return list<Cart>
     */
    public function leftBehind(\DateTimeImmutable $from, \DateTimeImmutable $until): array;

    public function reminded(Cart $cart, \DateTimeImmutable $at): void;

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
