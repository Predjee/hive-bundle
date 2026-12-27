<?php

declare(strict_types=1);

namespace Yiggle\Hive\Shop\Infrastructure\Doctrine;

use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\DBAL\LockMode;
use Doctrine\Persistence\ManagerRegistry;
use Yiggle\Hive\Shop\Domain\Model\GiftCard;
use Yiggle\Hive\Shop\Domain\Model\GiftCardUse;
use Yiggle\Hive\Shop\Domain\Repository\GiftCardRepositoryInterface;

/**
 * @extends ServiceEntityRepository<GiftCard>
 *
 * @internal
 */
final class DoctrineGiftCardRepository extends ServiceEntityRepository implements GiftCardRepositoryInterface
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, GiftCard::class);
    }

    #[\Override]
    public function get(string $id): ?GiftCard
    {
        return $this->find($id);
    }

    #[\Override]
    public function ofCode(string $code): ?GiftCard
    {
        return $this->findOneBy([
            'code' => $code,
        ]);
    }

    #[\Override]
    public function all(): array
    {
        return array_values($this->findBy([], [
            'id' => 'DESC',
        ]));
    }

    #[\Override]
    public function exist(): bool
    {
        return $this->getEntityManager()->createQuery('SELECT card.id FROM ' . GiftCard::class . ' card')->setMaxResults(1)->getScalarResult() !== [];
    }

    #[\Override]
    public function soldWith(string $submissionUuid): array
    {
        return array_values($this->findBy([
            'soldWith' => $submissionUuid,
        ], [
            'id' => 'ASC',
        ]));
    }

    #[\Override]
    public function usedFor(string $submissionUuid): array
    {
        /** @var list<GiftCardUse> $uses */
        $uses = $this->getEntityManager()->getRepository(GiftCardUse::class)->findBy([
            'submissionUuid' => $submissionUuid,
        ]);
        $cards = [];
        foreach ($uses as $use) {
            $cards[$use->getCard()->getId()] = $use->getCard();
        }

        return array_values($cards);
    }

    #[\Override]
    public function ofEmails(array $emails): array
    {
        return $emails === [] ? [] : array_values($this->findBy([
            'email' => array_map(mb_strtolower(...), $emails),
        ]));
    }

    #[\Override]
    public function add(GiftCard $card): void
    {
        $this->getEntityManager()->persist($card);
    }

    #[\Override]
    public function save(GiftCard ...$cards): void
    {
        array_walk($cards, $this->add(...));
        $this->getEntityManager()->flush();
    }

    #[\Override]
    public function change(string $id, callable $change): mixed
    {
        $em = $this->getEntityManager();

        return $em->wrapInTransaction(function () use ($em, $id, $change): mixed {
            $known = $em->getUnitOfWork()->tryGetById($id, GiftCard::class);
            // Read again under the lock: another order may have used it since.
            $known === false || $em->detach($known);
            $card = $em->find(GiftCard::class, $id, LockMode::PESSIMISTIC_WRITE);

            return $card === null ? null : $change($card);
        });
    }
}
