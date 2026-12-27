<?php

declare(strict_types=1);

namespace Yiggle\Hive\Catalog\Application\Bulk\MessageHandler;

use Psr\Clock\ClockInterface;
use Symfony\Component\Messenger\Attribute\AsMessageHandler;
use Symfony\Component\Messenger\MessageBusInterface;
use Yiggle\Hive\Catalog\Application\Admin\ProductFormData;
use Yiggle\Hive\Catalog\Application\Admin\ProductListSearch;
use Yiggle\Hive\Catalog\Application\Bulk\BulkEditWorker;
use Yiggle\Hive\Catalog\Application\Bulk\BulkOperations;
use Yiggle\Hive\Catalog\Application\Bulk\Message\StartBulkEditMessage;
use Yiggle\Hive\Catalog\Application\Job\Message\RunCatalogJob;
use Yiggle\Hive\Catalog\Domain\Model\CatalogJob;
use Yiggle\Hive\Catalog\Domain\Model\CatalogRuleViolation;
use Yiggle\Hive\Catalog\Domain\Repository\CatalogJobRepositoryInterface;

/**
 * @internal
 */
#[AsMessageHandler(bus: 'sulu_message_bus')]
final readonly class StartBulkEditMessageHandler
{
    public const int MAX_PRODUCTS = 20000;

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
        $targets = array_values(array_unique($message->productIds !== [] ? $message->productIds : $this->list->ids($message->locale, $message->search, $message->filter)));
        if (\count($targets) > self::MAX_PRODUCTS) {
            throw CatalogRuleViolation::because('yiggle_hive.catalog.bulk.error.too_many_products', [
                '{max}' => self::MAX_PRODUCTS,
            ]);
        }
        $input = [
            BulkEditWorker::OPERATION => $operation::key(),
        ] + ProductFormData::input($message->form);
        $job = CatalogJob::queue(BulkEditWorker::KIND, $message->locale, $input, \count($targets), false, $this->clock->now());
        $this->jobs->add($job);
        foreach ($targets as $position => $productId) {
            $this->jobs->addItem($job->item($position, $productId));
        }
        $this->jobs->save();
        if ($targets !== []) {
            $this->bus->dispatch(new RunCatalogJob($job->getId()));
        }

        return $job;
    }
}
