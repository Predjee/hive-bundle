<?php

declare(strict_types=1);

namespace Yiggle\Hive\Shop\Infrastructure\Doctrine;

use Doctrine\DBAL\LockMode;
use Doctrine\ORM\EntityManagerInterface;
use Doctrine\ORM\Query;
use Psr\Clock\ClockInterface;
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
    public function change(string $token, callable $change): mixed
    {
        return $this->em->wrapInTransaction(function () use ($token, $change): mixed {
            $cart = $this->locked('tokenHash', self::hash($token));
            if ($cart === null) {
                $cart = new Cart(self::hash($token), $this->clock->now());
                $this->em->persist($cart);
            }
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
