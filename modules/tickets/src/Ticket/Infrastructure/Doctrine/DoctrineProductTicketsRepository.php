<?php

declare(strict_types=1);

namespace Yiggle\Hive\Ticket\Infrastructure\Doctrine;

use Doctrine\ORM\EntityManagerInterface;
use Yiggle\Hive\Ticket\Domain\Model\Kind;
use Yiggle\Hive\Ticket\Domain\Model\Occasion;
use Yiggle\Hive\Ticket\Domain\Model\ProductTickets;
use Yiggle\Hive\Ticket\Domain\Repository\ProductTicketsRepositoryInterface;

/**
 * @internal
 */
final readonly class DoctrineProductTicketsRepository implements ProductTicketsRepositoryInterface
{
    public function __construct(
        private EntityManagerInterface $em,
    ) {
    }

    #[\Override]
    public function kindsOf(array $itemIds): array
    {
        $kinds = [];
        foreach ($itemIds === [] ? [] : $this->em->getRepository(ProductTickets::class)->findBy([
            'itemId' => $itemIds,
        ]) as $sold) {
            $kinds[$sold->getItemId()] = $sold->getKind();
        }

        return $kinds;
    }

    #[\Override]
    public function ofOccasion(Occasion $occasion): array
    {
        return $this->em->getRepository(ProductTickets::class)->findBy([
            'kind' => $occasion->getKinds(),
        ], [
            'itemId' => 'ASC',
        ]);
    }

    #[\Override]
    public function sellAs(Kind $kind, array $itemIds): void
    {
        foreach ($this->em->getRepository(ProductTickets::class)->findBy([
            'kind' => $kind,
        ]) as $sold) {
            if (! \in_array($sold->getItemId(), $itemIds, true)) {
                $this->em->remove($sold);
            }
        }
        foreach ($itemIds as $itemId) {
            $sold = $this->em->find(ProductTickets::class, $itemId);
            if ($sold === null) {
                $this->em->persist(new ProductTickets($itemId, $kind));
            } else {
                $sold->give($kind);
            }
        }
    }
}
