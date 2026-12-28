<?php

declare(strict_types=1);

namespace Yiggle\Hive\Shop\Infrastructure\Doctrine;

use Doctrine\DBAL\Exception\UniqueConstraintViolationException;
use Doctrine\DBAL\LockMode;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\EntityManagerInterface;
use Doctrine\ORM\Query;
use Psr\Clock\ClockInterface;
use Symfony\Component\Uid\Uuid;
use Yiggle\Hive\Shop\Domain\Model\Cart;
use Yiggle\Hive\Shop\Domain\Model\CartLine;
use Yiggle\Hive\Shop\Domain\Repository\CartRepositoryInterface;

/**
 * @internal
 */
final readonly class DoctrineCartRepository implements CartRepositoryInterface
{
    public function __construct(
        private EntityManagerInterface $em,
        private ClockInterface $clock,
    ) {
    }

    #[\Override]
    public function find(string $token): ?Cart
    {
        return $this->em->getRepository(Cart::class)->findOneBy([
            'tokenHash' => self::hash($token),
        ]);
    }

    #[\Override]
    public function get(string $id): ?Cart
    {
        return $this->em->find(Cart::class, $id);
    }

    #[\Override]
    public function recognise(string $token, string $buyerId, string $locale, string $site): void
    {
        if ($this->find($token)?->belongsTo($buyerId, $locale, $site) === true) {
            $this->em->flush();
        }
    }

    #[\Override]
    public function leftBehind(\DateTimeImmutable $from, \DateTimeImmutable $until): array
    {
        /** @var list<Cart> $carts */
        $carts = $this->em->createQuery('SELECT cart FROM ' . Cart::class . ' cart WHERE cart.usedAt >= :from AND cart.usedAt < :until AND cart.buyerId IS NOT NULL AND cart.remindedAt IS NULL AND cart.orderedWith IS NULL AND SIZE(cart.lines) > 0 AND NOT EXISTS (SELECT 1 FROM ' . Cart::class . ' later WHERE later.buyerId = cart.buyerId AND later.usedAt > cart.usedAt) ORDER BY cart.id')
            ->setParameter('from', $from)
            ->setParameter('until', $until)
            ->getResult();

        return $carts;
    }

    #[\Override]
    public function reminded(Cart $cart, \DateTimeImmutable $at): void
    {
        $cart->reminded($at);
        $this->em->flush();
    }

    #[\Override]
    public function change(string $token, callable $change): mixed
    {
        $this->start(self::hash($token));

        return $this->em->wrapInTransaction(function () use ($token, $change): mixed {
            $cart = $this->locked('tokenHash', self::hash($token)) ?? throw new \LogicException('The cart was removed while it was changed.');
            $cart->used($this->clock->now());

            return $change($cart);
        });
    }

    #[\Override]
    public function settle(string $submissionUuid): void
    {
        $this->em->wrapInTransaction(function () use ($submissionUuid): void {
            $this->locked('orderedWith', $submissionUuid)?->settle();
        });
    }

    #[\Override]
    public function removeUnusedSince(\DateTimeImmutable $moment): int
    {
        return $this->em->wrapInTransaction(function () use ($moment): int {
            $old = \sprintf('SELECT cart.id FROM %s cart WHERE cart.usedAt < :moment', Cart::class);
            $this->em->createQuery(\sprintf('DELETE FROM %s line WHERE line.cart IN (%s)', CartLine::class, $old))->setParameter('moment', $moment)->execute();

            return (int) $this->em->createQuery(\sprintf('DELETE FROM %s cart WHERE cart.usedAt < :moment', Cart::class))->setParameter('moment', $moment)->execute();
        });
    }

    /**
     * Outside the transaction that changes the cart, so two first clicks at once both find it.
     */
    private function start(string $tokenHash): void
    {
        $connection = $this->em->getConnection();
        if ($connection->fetchOne('SELECT 1 FROM hive_shop_carts WHERE token_hash = ?', [$tokenHash]) !== false) {
            return;
        }
        try {
            $connection->insert('hive_shop_carts', [
                'id' => Uuid::v7()->toRfc4122(),
                'token_hash' => $tokenHash,
                'used_at' => $this->clock->now(),
            ], [
                'used_at' => Types::DATETIME_IMMUTABLE,
            ]);
        } catch (UniqueConstraintViolationException) {
            // The other click was first.
        }
    }

    /**
     * @param 'tokenHash'|'orderedWith' $property
     *
     * The first read of the transaction, so the lines read after it include those of a request that just finished.
     */
    private function locked(string $property, string $value): ?Cart
    {
        /** @var Cart|null */
        return $this->em->createQueryBuilder()
            ->select('cart')
            ->from(Cart::class, 'cart')
            ->where(\sprintf('cart.%s = :value', $property))
            ->setParameter('value', $value)
            ->setMaxResults(1)
            ->getQuery()
            ->setHint(Query::HINT_REFRESH, true)
            ->setLockMode(LockMode::PESSIMISTIC_WRITE)
            ->getOneOrNullResult();
    }

    private static function hash(string $token): string
    {
        return hash('sha256', $token);
    }
}
