<?php

declare(strict_types=1);

namespace Yiggle\Hive\Account\Infrastructure\Doctrine;

use Doctrine\ORM\EntityManagerInterface;
use Yiggle\Hive\Account\Domain\Model\AccountKey;
use Yiggle\Hive\Account\Domain\Repository\AccountKeyRepositoryInterface;

/**
 * @internal
 */
final readonly class DoctrineAccountKeyRepository implements AccountKeyRepositoryInterface
{
    public function __construct(
        private EntityManagerInterface $em,
    ) {
    }

    #[\Override]
    public function find(string $hash): ?AccountKey
    {
        return $this->em->find(AccountKey::class, $hash);
    }

    #[\Override]
    public function add(AccountKey $key): void
    {
        $this->em->persist($key);
        $this->em->flush();
    }

    #[\Override]
    public function take(AccountKey $key): bool
    {
        $taken = $this->em->createQueryBuilder()
            ->delete(AccountKey::class, 'account_key')
            ->andWhere('account_key.hash = :hash')
            ->setParameter('hash', $key->getHash())
            ->getQuery()
            ->execute();
        $this->em->detach($key);

        return $taken === 1;
    }

    #[\Override]
    public function removeExpired(\DateTimeImmutable $now): int
    {
        $removed = $this->em->createQueryBuilder()
            ->delete(AccountKey::class, 'account_key')
            ->andWhere('account_key.expiresAt <= :now')
            ->setParameter('now', $now)
            ->getQuery()
            ->execute();

        return \is_int($removed) ? $removed : 0;
    }
}
