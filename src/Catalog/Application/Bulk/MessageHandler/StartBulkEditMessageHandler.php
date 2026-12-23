<?php

declare(strict_types=1);

namespace Yiggle\Hive\Catalog\Application\Bulk\MessageHandler;

use Psr\Clock\ClockInterface;
use Symfony\Component\Messenger\Attribute\AsMessageHandler;
use Symfony\Component\Messenger\MessageBusInterface;
use Yiggle\Hive\Catalog\Application\Admin\ProductFormData;
use Yiggle\Hive\Catalog\Application\Admin\ProductListSearch;
use Yiggle\Hive\Catalog\Application\Bulk\BulkOperations;
use Yiggle\Hive\Catalog\Application\Bulk\Message\RunCatalogJob;
use Yiggle\Hive\Catalog\Application\Bulk\Message\StartBulkEditMessage;
use Yiggle\Hive\Catalog\Domain\Model\CatalogJob;
use Yiggle\Hive\Catalog\Domain\Repository\CatalogJobRepositoryInterface;

/**
 * @internal
 */
#[AsMessageHandler(bus: 'sulu_message_bus')]
final readonly class StartBulkEditMessageHandler
{
    public function __construct(
        private BulkOperations $operations,
        private ProductListSearch $list,
        private CatalogJobRepositoryInterface $jobs,
        private MessageBusInterface $bus,
        private ClockInterface $clock,
    ) {
    }

    public function __invoke(StartBulkEditMessage $message): CatalogJob
    {
        $operation = $this->operations->get(\is_string($message->form[StartBulkEditMessage::OPERATION] ?? null) ? $message->form[StartBulkEditMessage::OPERATION] : '');
        $targets = $message->productIds !== [] ? $message->productIds : $this->list->ids($message->locale, $message->search, $message->filter);
        $job = CatalogJob::queue($operation::key(), $message->locale, ProductFormData::input($message->form), $targets, $this->clock->now());
        $this->jobs->add($job);
        if ($job->total() > 0) {
            $this->bus->dispatch(new RunCatalogJob($job->getId()));
        }

        return $job;
    }
}
