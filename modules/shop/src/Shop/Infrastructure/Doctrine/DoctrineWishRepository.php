<?php

declare(strict_types=1);

namespace Yiggle\Hive\Shop\Infrastructure\Doctrine;

use Doctrine\DBAL\Exception\UniqueConstraintViolationException;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\EntityManagerInterface;
use Yiggle\Hive\Shop\Domain\Model\Wish;
use Yiggle\Hive\Shop\Domain\Repository\WishRepositoryInterface;

/**
 * @internal
 */
final readonly class DoctrineWishRepository implements WishRepositoryInterface
{
    public function __construct(
        private EntityManagerInterface $em,
    ) {
    }

    #[\Override]
    public function of(array $owners): array
    {
        return $owners === [] ? [] : array_values($this->em->getRepository(Wish::class)->findBy([
            'owner' => $owners,
        ], [
            'id' => 'DESC',
        ]));
    }

    #[\Override]
    public function add(Wish $wish): void
    {
        $listed = [
            'owner' => $wish->getOwner(),
            'productId' => $wish->getProductId(),
            'itemId' => $wish->getItemId(),
        ];
        if ($this->em->getRepository(Wish::class)->count($listed) > 0) {
            return;
        }
        try {
            // Not through the entity manager, which a second click at the same moment would close.
            $this->em->getConnection()->insert('hive_shop_wishes', [
                'id' => $wish->getId(),
                'owner' => $wish->getOwner(),
                'product_id' => $wish->getProductId(),
                'item_id' => $wish->getItemId(),
                'added_at' => $wish->getAddedAt(),
            ], [
                'added_at' => Types::DATETIME_IMMUTABLE,
            ]);
        } catch (UniqueConstraintViolationException) {
            // The other click was first.
        }
    }

    #[\Override]
    public function remove(array $owners, string $id): void
    {
        $this->em->createQuery('DELETE FROM ' . Wish::class . ' wish WHERE wish.id = :id AND wish.owner IN (:owners)')->setParameter('id', $id)->setParameter('owners', $owners)->execute();
    }

    #[\Override]
    public function move(string $from, string $to): void
    {
        $there = $this->of([$to]);
        foreach ($this->of([$from]) as $wish) {
            if (array_any($there, static fn (Wish $other): bool => $other->isSameAs($wish))) {
                $this->em->remove($wish);
            } else {
                $wish->belongsTo($to);
            }
        }
        $this->em->flush();
    }

    #[\Override]
    public function removeOf(array $owners): void
    {
        $this->em->createQuery('DELETE FROM ' . Wish::class . ' wish WHERE wish.owner IN (:owners)')->setParameter('owners', $owners)->execute();
    }

    #[\Override]
    public function removeForgottenBefore(\DateTimeImmutable $moment): int
    {
        return (int) $this->em->createQuery('DELETE FROM ' . Wish::class . ' wish WHERE wish.addedAt < :moment AND wish.owner LIKE :browsers')
            ->setParameter('moment', $moment)
            ->setParameter('browsers', 'browser:%')
            ->execute();
    }
}
