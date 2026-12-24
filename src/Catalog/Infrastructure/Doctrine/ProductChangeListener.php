<?php

declare(strict_types=1);

namespace Yiggle\Hive\Catalog\Infrastructure\Doctrine;

use Doctrine\Bundle\DoctrineBundle\Attribute\AsDoctrineListener;
use Doctrine\ORM\Event\OnFlushEventArgs;
use Doctrine\ORM\Events;
use Symfony\Component\Messenger\MessageBusInterface;
use Yiggle\Hive\Catalog\Application\Product\Message\ProductsChanged;
use Yiggle\Hive\Catalog\Domain\Model\Completeness;
use Yiggle\Hive\Catalog\Domain\Model\Product;
use Yiggle\Hive\Catalog\Domain\Model\ProductPlacement;
use Yiggle\Hive\Catalog\Domain\Model\Stock;
use Yiggle\Hive\Catalog\Domain\Model\ValueRow;
use Yiggle\Hive\Catalog\Domain\Model\Variant;

/**
 * Notes every product a flush wrote, removed or changed through its parts, and queues their indexing once the flush
 * is done, so the index reads what was saved.
 *
 * @internal
 */
#[AsDoctrineListener(event: Events::onFlush)]
#[AsDoctrineListener(event: Events::postFlush)]
final class ProductChangeListener
{
    /**
     * @var array<string, true>
     */
    private array $changed = [];

    public function __construct(
        private readonly MessageBusInterface $bus,
    ) {
    }

    public function onFlush(OnFlushEventArgs $args): void
    {
        $work = $args->getObjectManager()->getUnitOfWork();
        foreach ([...$work->getScheduledEntityInsertions(), ...$work->getScheduledEntityUpdates(), ...$work->getScheduledEntityDeletions()] as $entity) {
            $id = match (true) {
                $entity instanceof Product => $entity->getId(),
                $entity instanceof Variant, $entity instanceof ValueRow, $entity instanceof ProductPlacement, $entity instanceof Completeness, $entity instanceof Stock => $entity->getProduct()->getId(),
                default => null,
            };
            if ($id !== null) {
                $this->changed[$id] = true;
            }
        }
    }

    public function postFlush(): void
    {
        if ($this->changed === []) {
            return;
        }
        $ids = array_keys($this->changed);
        $this->changed = [];
        $this->bus->dispatch(new ProductsChanged(array_map(strval(...), $ids)));
    }
}
