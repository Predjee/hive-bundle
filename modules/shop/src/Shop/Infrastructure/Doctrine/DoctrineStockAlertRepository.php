<?php

declare(strict_types=1);

namespace Yiggle\Hive\Shop\Infrastructure\Doctrine;

use Doctrine\DBAL\Exception\UniqueConstraintViolationException;
use Doctrine\DBAL\Types\Type;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\EntityManagerInterface;
use Yiggle\Hive\Shop\Domain\Model\StockAlert;
use Yiggle\Hive\Shop\Domain\Repository\StockAlertRepositoryInterface;

/**
 * @internal
 */
final readonly class DoctrineStockAlertRepository implements StockAlertRepositoryInterface
{
    public function __construct(
        private EntityManagerInterface $em,
    ) {
    }

    #[\Override]
    public function add(StockAlert $alert): void
    {
        $asked = [
            'itemId' => $alert->getItemId(),
            'email' => $alert->getEmail(),
        ];
        if ($this->em->getRepository(StockAlert::class)->count($asked) > 0) {
            return;
        }
        try {
            // Not through the entity manager, which a second click at the same moment would close.
            $this->em->getConnection()->insert('hive_shop_stock_alerts', [
                'id' => $alert->getId(),
                'product_id' => $alert->getProductId(),
                'item_id' => $alert->getItemId(),
                'email' => $alert->getEmail(),
                'locale' => $alert->getLocale(),
                'site' => $alert->getSite(),
                'asked_at' => $alert->getAskedAt(),
            ], [
                'asked_at' => Types::DATETIME_IMMUTABLE,
            ]);
        } catch (UniqueConstraintViolationException) {
            // The other click was first.
        }
    }

    #[\Override]
    public function has(string $itemId): bool
    {
        return $this->em->getRepository(StockAlert::class)->count([
            'itemId' => $itemId,
        ]) > 0;
    }

    #[\Override]
    public function awaited(): array
    {
        /** @var list<array{itemId: string, productId: string}> $rows */
        $rows = $this->em->createQuery('SELECT DISTINCT alert.itemId, alert.productId FROM ' . StockAlert::class . ' alert')->getArrayResult();

        return array_column($rows, 'productId', 'itemId');
    }

    #[\Override]
    public function wanted(): array
    {
        /** @var list<array{itemId: string, productId: string, people: int|string, since: string}> $rows */
        $rows = $this->em->createQuery('SELECT alert.itemId, alert.productId, COUNT(alert.id) AS people, MIN(alert.askedAt) AS since FROM ' . StockAlert::class . ' alert GROUP BY alert.itemId, alert.productId ORDER BY people DESC, since ASC')->getArrayResult();

        $moment = Type::getType(Types::DATETIME_IMMUTABLE);
        $platform = $this->em->getConnection()->getDatabasePlatform();

        return array_map(static fn (array $row): array => [
            ...$row,
            'people' => (int) $row['people'],
            'since' => $moment->convertToPHPValue($row['since'], $platform),
        ], $rows);
    }

    #[\Override]
    public function ofItem(string $itemId): array
    {
        return array_values($this->em->getRepository(StockAlert::class)->findBy([
            'itemId' => $itemId,
        ], [
            'id' => 'ASC',
        ]));
    }

    #[\Override]
    public function remove(StockAlert $alert): void
    {
        $this->em->remove($alert);
        $this->em->flush();
    }

    #[\Override]
    public function ofAddresses(array $emails): array
    {
        return $emails === [] ? [] : array_values($this->em->getRepository(StockAlert::class)->findBy([
            'email' => $emails,
        ], [
            'id' => 'ASC',
        ]));
    }

    #[\Override]
    public function removeAskedBefore(\DateTimeImmutable $moment): int
    {
        return (int) $this->em->createQuery('DELETE FROM ' . StockAlert::class . ' alert WHERE alert.askedAt < :moment')->setParameter('moment', $moment)->execute();
    }
}
