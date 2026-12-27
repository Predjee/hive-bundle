<?php

declare(strict_types=1);

namespace Yiggle\Hive\Catalog\Infrastructure\Doctrine;

use Doctrine\ORM\EntityManagerInterface;
use Yiggle\Hive\Catalog\Domain\Model\HiddenOnChannel;
use Yiggle\Hive\Catalog\Domain\Repository\HiddenChannelRepositoryInterface;

/**
 * @internal
 */
final readonly class DoctrineHiddenChannelRepository implements HiddenChannelRepositoryInterface
{
    public function __construct(
        private EntityManagerInterface $entityManager,
    ) {
    }

    #[\Override]
    public function ofProduct(string $productId): array
    {
        return array_map(static fn (HiddenOnChannel $hidden): string => $hidden->getChannel(), $this->rows($productId));
    }

    #[\Override]
    public function productsHiddenOn(string $channel): array
    {
        /** @var list<string> $ids */
        $ids = $this->entityManager->createQuery('SELECT absent.productId FROM ' . HiddenOnChannel::class . ' absent WHERE absent.channel = :channel')->setParameter('channel', $channel)->getSingleColumnResult();

        return $ids;
    }

    #[\Override]
    public function hide(string $productId, array $channels): void
    {
        $was = [];
        foreach ($this->rows($productId) as $row) {
            $was[] = $row->getChannel();
            if (! \in_array($row->getChannel(), $channels, true)) {
                $this->entityManager->remove($row);
            }
        }
        foreach (array_diff($channels, $was) as $channel) {
            $this->entityManager->persist(new HiddenOnChannel($productId, $channel));
        }
        $this->entityManager->flush();
    }

    /**
     * @return list<HiddenOnChannel>
     */
    private function rows(string $productId): array
    {
        return array_values($this->entityManager->getRepository(HiddenOnChannel::class)->findBy([
            'productId' => $productId,
        ]));
    }
}
